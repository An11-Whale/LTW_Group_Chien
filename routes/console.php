<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

Artisan::command('modules:list', function (): void {
    foreach (app(App\Services\ModuleRegistry::class)->all() as $module) {
        $this->line(sprintf('%-18s %-10s %s', $module['code'], $module['enabled'] ? 'enabled' : 'disabled', $module['label']));
    }
})->purpose('List discovered ERP modules');

Artisan::command('erp:make-super-admin {email}', function (string $email): void {
    $name = $this->ask('Tên quản trị viên');
    $password = $this->secret('Mật khẩu');
    if (! $password || strlen($password) < 12) { $this->error('Mật khẩu cần ít nhất 12 ký tự.'); return; }
    User::updateOrCreate(['email' => $email], ['name' => $name, 'password' => Hash::make($password), 'is_super_admin' => true]);
    $this->info("Đã tạo Super Admin: {$email}");
})->purpose('Create or promote a Super Admin account');

// Reconciliation giới hạn trong vùng thực hành. Không đụng job AI/chứng từ thật.
// queued quá lâu có thể là crash giữa commit và dispatch; running quá lease có thể
// là worker bị kill. Mẫu chuyển failed rõ ràng để người dùng yêu cầu lại với key mới.
Artisan::command('examples:recover', function (): void {
    $count = \App\Training\Run::where(function ($q) {
        $q->where(function ($q) {
            $q->where('status', 'running')->where('updated_at', '<=', now()->subMinutes(3));
        })->orWhere(function ($q) {
            $q->where('status', 'queued')->where('updated_at', '<=', now()->subMinutes(30));
        });
    })->update(['status' => 'failed', 'error_code' => 'stale_delivery']);
    $this->info('Đã đánh dấu tác vụ thực hành quá hạn: '.$count);
})->purpose('Recover abandoned training checks without replaying business side effects');

\Illuminate\Support\Facades\Schedule::command('examples:recover')->everyMinute()->withoutOverlapping();

// Chỉ Leader/quản trị có shell trên môi trường đích được chạy. Không expose qua HTTP.
// Quyền access mở cả module (kể cả phần nghiệp vụ hiện hữu), không chỉ trang mẫu.
Artisan::command('examples:grant {email} {module}', function (string $email, string $module): int {
    app(\App\Training\Registry::class)->workflow($module); // Validate tên từ metadata/class allowlist.
    $user = User::where('email', $email)->first();
    if (!$user) { $this->error('Tài khoản chưa tồn tại; lệnh này không tự tạo user.'); return 1; }
    \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'access '.$module, 'guard_name' => 'web']);
    $user->givePermissionTo('access '.$module);
    $this->info('Đã cấp quyền module '.$module.'; không thay đổi cờ Super Admin.');
    return 0;
})->purpose('Grant an existing user access to a module without promoting to super admin');

Artisan::command('examples:seed-students {--per-module=2} {--rotate-passwords}', function (): int {
    $raw = (string)$this->option('per-module');
    if (!ctype_digit($raw) || (int)$raw < 1 || (int)$raw > 20) {
        $this->error('--per-module phải là số nguyên từ 1 đến 20.'); return 1;
    }
    $summary = app(\App\Training\StudentSeeder::class)->seed((int)$raw, (bool)$this->option('rotate-passwords'));
    $handoff = app(\App\Training\StudentHandoff::class)->export();
    // Chỉ in counts và path. Không đẩy 48 password ra log terminal/CI.
    $this->info(json_encode($summary, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    $this->line('Bảng bàn giao riêng tư: '.$handoff['markdown']);
    $this->line('CSV riêng tư: '.$handoff['csv']);
    return 0;
})->purpose('Provision local student accounts and owned sample records per module');
