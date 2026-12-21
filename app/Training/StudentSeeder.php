<?php

namespace App\Training;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;
use Ramsey\Uuid\Uuid;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Provision lớp học: role theo module, user có provenance, dữ liệu idempotent.
 * Chỉ chạy explicit trên local/testing; KHÔNG gắn vào DatabaseSeeder mặc định.
 * Toàn bộ thay đổi DB là một transaction; dispatch của Drafts đợi outer commit.
 */
final class StudentSeeder
{
    public function __construct(private Registry $registry, private Drafts $drafts) {}

    public static function email(string $module, int $seat): string
    {
        return sprintf('sv.%s.%02d@erp.test', strtolower($module), $seat);
    }

    public static function roleName(string $module): string { return 'demo.student.'.$module; }

    public static function key(string $module, int $seat, string $scenario): string
    {
        // UUID v5 ổn định cho cùng bài mẫu. Không dùng UUID ngẫu nhiên mỗi lần seed.
        return Uuid::uuid5(Uuid::NAMESPACE_URL,
            "erp.core/training-students/v1/{$module}/{$seat}/{$scenario}")->toString();
    }

    public function seed(int $perModule = 2, bool $rotatePasswords = false): array
    {
        if (!app()->environment(['local', 'testing'])) {
            throw new LogicException('Chỉ provision tài khoản thực hành ở APP_ENV=local/testing.');
        }
        if ($perModule < 1 || $perModule > 20) throw new LogicException('Số SV/module phải từ 1 đến 20.');
        // Cache database dùng chung giữa các container để hai CLI không cùng provision.
        return Cache::lock('training:seed-students:v1', 1200)->block(5, function () use ($perModule, $rotatePasswords) {
            $plans = $this->plans($perModule);
            $this->preflight($plans); // Phát hiện collision TRƯỚC khi sửa role/user nào.
            return DB::transaction(function () use ($plans, $rotatePasswords) {
                $counts = ['created_users' => 0, 'reused_users' => 0, 'rotated_passwords' => 0,
                    'created_records' => 0, 'preserved_records' => 0, 'queued_checks' => 0,
                    'disabled_modules' => []];
                $roles = [];
                foreach ($plans as $plan) {
                    $code = $plan['module'];
                    if (!isset($roles[$code])) {
                        $permission = Permission::firstOrCreate(['name' => 'access '.$code, 'guard_name' => 'web']);
                        $role = Role::firstOrCreate(['name' => self::roleName($code), 'guard_name' => 'web']);
                        // Chỉ sửa role thuộc registry demo đã preflight; không sửa role doanh nghiệp.
                        $role->syncPermissions([$permission]);
                        $roles[$code] = $role;
                    }
                    $student = StudentAccount::where('module', $code)->where('seat', $plan['seat'])->first()
                        ?? new StudentAccount(['module' => $code, 'seat' => $plan['seat'], 'email' => $plan['email']]);
                    $user = $student->user_id ? User::find($student->user_id) : null;
                    if (!$user) {
                        $secret = Str::random(24); // Mỗi tài khoản có password riêng, không hard-code.
                        $user = User::create(['name' => 'SV '.$plan['label'].' '.sprintf('%02d', $plan['seat']),
                            'email' => $plan['email'], 'password' => $secret, 'is_super_admin' => false]);
                        $student->login_secret = $secret; // Encrypted cast, không plaintext trong DB.
                        $counts['created_users']++;
                    } else {
                        $counts['reused_users']++;
                        if ($rotatePasswords) {
                            $secret = Str::random(24);
                            $user->password = $secret;
                            $user->remember_token = null;
                            $student->login_secret = $secret;
                            DB::table('sessions')->where('user_id', $user->id)->delete();
                            $counts['rotated_passwords']++;
                        }
                    }
                    // Managed demo user luôn đúng một role, không direct permission, không super admin.
                    // Không reset password/name của SV khi seed lại bình thường.
                    $user->is_super_admin = false;
                    $user->save();
                    $user->syncRoles([$roles[$code]]);
                    $user->syncPermissions([]);
                    $student->user_id = $user->id;
                    $student->role_id = $roles[$code]->id;
                    $student->save();
                    $user = $user->fresh(); // Không tái dùng relation permission cache trước sync.
                    if (!$this->registry->mayRun($code, $user)) {
                        $counts['disabled_modules'][] = $code;
                        continue; // Không tự bật module đã được quản trị tắt.
                    }
                    $this->seedExamples($student, $user, $plan['fixtures'], $counts);
                }
                $counts['managed_users'] = StudentAccount::whereNotNull('user_id')->count();
                $counts['disabled_modules'] = array_values(array_unique($counts['disabled_modules']));
                return $counts;
            });
        });
    }

    private function plans(int $perModule): array
    {
        $plans = [];
        $paths = glob(base_path('Modules/*/Examples/Workflow.php'));
        sort($paths);
        foreach ($paths as $path) {
            $code = basename(dirname($path, 2));
            $workflow = $this->registry->workflow($code);
            $fixtures = json_decode(file_get_contents(base_path("Modules/{$code}/Examples/fixtures.json")),
                true, 20, JSON_THROW_ON_ERROR);
            foreach (['valid', 'needs_attention'] as $case) $fixtures[$case] = $workflow->validate($fixtures[$case]);
            for ($seat = 1; $seat <= $perModule; $seat++) $plans[] = [
                'module' => $code, 'seat' => $seat, 'email' => self::email($code, $seat),
                'label' => $this->registry->metadata($code)['label'], 'fixtures' => $fixtures,
            ];
        }
        if (!$plans) throw new LogicException('Chưa có workflow mẫu để provision.');
        return $plans;
    }

    private function preflight(array $plans): void
    {
        foreach ($plans as $plan) {
            $student = StudentAccount::where('module', $plan['module'])->where('seat', $plan['seat'])->first();
            $userByEmail = User::where('email', $plan['email'])->first();
            if ($userByEmail && (!$student || $student->user_id !== $userByEmail->id)) {
                throw new LogicException('Email demo đã thuộc một user không do registry quản lý: '.$plan['email']);
            }
            if ($student) {
                $user = $student->user_id ? User::find($student->user_id) : null;
                if ($student->email !== $plan['email'] || ($user && $user->email !== $plan['email'])) {
                    throw new LogicException('Identity tài khoản demo đã đổi; cần đối soát trước khi seed.');
                }
            }
        }
        foreach (array_unique(array_column($plans, 'module')) as $code) {
            $registered = StudentAccount::where('module', $code)->get();
            $ids = $registered->pluck('role_id')->filter()->unique()->values();
            if ($ids->count() > 1) throw new LogicException('Registry có nhiều role cho cùng module '.$code);
            $role = Role::where('name', self::roleName($code))->where('guard_name', 'web')->first();
            if ($role && !$ids->contains($role->id)) {
                throw new LogicException('Role demo đã tồn tại ngoài registry: '.self::roleName($code));
            }
            if ($ids->isNotEmpty()) {
                $ownedRole = Role::find($ids[0]);
                if ($ownedRole && (!$role || $ownedRole->id !== $role->id)) {
                    throw new LogicException('Role registry không khớp tên/guard của module '.$code);
                }
            }
            if ($role && $role->users()->whereNotIn('users.id', $registered->pluck('user_id')->filter())->exists()) {
                throw new LogicException('Role demo đang cấp cho user ngoài registry; không tự sửa quyền người khác.');
            }
        }
    }

    private function seedExamples(StudentAccount $student, User $user, array $fixtures, array &$counts): void
    {
        $scenarios = [
            'valid' => ['title' => '[MẪU 01] Dữ liệu hợp lệ', 'payload' => $fixtures['valid']],
            'attention' => ['title' => '[MẪU 02] Dữ liệu cần xem lại', 'payload' => $fixtures['needs_attention']],
            'revision' => ['title' => '[MẪU 03] Lịch sử chỉnh sửa', 'payload' => $fixtures['needs_attention']],
        ];
        foreach ($scenarios as $scenario => $sample) {
            $key = self::key($student->module, $student->seat, $scenario);
            $existing = Record::where('module', $student->module)->where('owner_id', $user->id)
                ->where('idempotency_key', $key)->exists();
            if ($existing) {
                $counts['preserved_records']++;
                continue; // SV có thể đã sửa: không gọi create lại để overwrite hoặc ép về fixture.
            }
            $record = $this->drafts->create($user, $student->module, $sample['title'], $sample['payload'], $key);
            $counts['created_records']++;
            $this->drafts->enqueue($user, $student->module, $record->id, 1,
                self::key($student->module, $student->seat, $scenario.'/check/1'));
            $counts['queued_checks']++;
            if ($scenario === 'revision') {
                // Outer transaction còn mở: job v1 chưa dispatch, update khiến nó expired.
                $record = $this->drafts->update($user, $student->module, $record->id, 1,
                    $sample['title'], $fixtures['valid']);
                $this->drafts->enqueue($user, $student->module, $record->id, $record->revision,
                    self::key($student->module, $student->seat, $scenario.'/check/2'));
                $counts['queued_checks']++;
            }
        }
    }
}
