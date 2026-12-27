<?php

namespace Modules\Knowledge\Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Spatie\Permission\Models\Permission;

// Chỉ chạy theo yêu cầu để trình diễn cục bộ. Không sửa tài khoản sinh viên.
final class KnowledgeDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->provision();
    }

    public function provision(?string $testPassword = null): void
    {
        if (!app()->environment(['local','testing'])) {
            throw new RuntimeException('Chỉ chạy trong môi trường local hoặc testing.');
        }
        if ($testPassword !== null && !str_starts_with(DB::connection()->getDatabaseName(), 'knw_test_')) {
            throw new RuntimeException('Chỉ dùng mật khẩu kiểm thử trên DB thử riêng.');
        }

        (new KnowledgePermissionSeeder)->run();
        Permission::firstOrCreate(['name'=>'access Knowledge', 'guard_name'=>'web']);
        $author = ['access Knowledge', 'knowledge.topics.create', 'knowledge.articles.create'];
        $accounts = ['tacgia@erp.test'=>$author, 'nguoidoc@erp.test'=>['access Knowledge']];
        DB::transaction(function () use ($accounts, $testPassword) {
            foreach ($accounts as $email=>$permissions) {
                if (User::where('email', $email)->exists()) {
                    $this->command?->info("Giữ nguyên tài khoản hiện có $email.");
                    continue;
                }
                $password = $testPassword ?? $this->command?->secret("Đặt mật khẩu cho $email (từ 12 ký tự)");
                if (!is_string($password) || mb_strlen($password) < 12) {
                    throw new RuntimeException('Mật khẩu quá ngắn. Hãy chạy lại seeder.');
                }
                $user = User::create(['name'=>$email, 'email'=>$email, 'password'=>$password]);
                $user->syncPermissions($permissions);
            }
        });
    }
}
