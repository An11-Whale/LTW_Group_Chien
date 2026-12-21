<?php

namespace App\Training;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Hash;
use LogicException;
use RuntimeException;

/** Bàn giao credential cho lớp DEMO local, không log password hoặc tạo HTTP download. */
final class StudentHandoff
{
    public function export(?string $directory = null): array
    {
        if (!app()->environment(['local', 'testing'])) throw new LogicException('Chỉ xuất tài khoản demo local/testing.');
        $private = storage_path('app/private');
        $directory ??= $private.'/training-students';
        if (!str_starts_with($directory, $private.'/')) throw new LogicException('Credential phải lưu trong storage/app/private.');
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new RuntimeException('Không tạo được thư mục bàn giao riêng tư.');
        }
        if (!str_starts_with(realpath($directory).'/', realpath($private).'/')) {
            throw new LogicException('Không xuất credential qua symlink ra ngoài thư mục private.');
        }
        chmod($directory, 0700);
        $base = rtrim(config('app.url'), '/');
        $lines = [
            '# Tài khoản sinh viên ERP.Core — chỉ dùng chạy thử local',
            '',
            'Đăng nhập: '.$base.'/login',
            '',
            'Mật khẩu riêng cho từng tài khoản. File này nằm trong storage/app/private, không commit hoặc công khai.',
            'Mỗi SV chỉ có một module; bản nháp của hai SV cùng module cũng không đọc chéo được.',
            '',
            '| Module | SV | Email đăng nhập | Mật khẩu | Vai trò | Trang thực hành |',
            '| --- | --- | --- | --- | --- | --- |',
        ];
        $csv = fopen('php://temp', 'r+');
        fwrite($csv, "\xEF\xBB\xBF");
        fputcsv($csv, ['module', 'seat', 'email', 'password', 'role', 'permission', 'samples_url', 'password_status'], ',', '"', '');
        $exported = $changed = 0;
        foreach (StudentAccount::with('user')->whereNotNull('user_id')->orderBy('module')->orderBy('seat')->get() as $student) {
            if (!$student->user) continue;
            try { $password = $student->login_secret; }
            catch (DecryptException $e) {
                throw new RuntimeException('Không giải mã được credential demo. Kiểm tra APP_KEY hoặc chủ động dùng --rotate-passwords.');
            }
            // SV đổi password thì không ghi đè và không đưa password cũ vào file bàn giao.
            $ready = is_string($password) && Hash::check($password, $student->user->getAuthPassword());
            if (!$ready) $changed++;
            $url = $base.'/modules/'.strtolower($student->module).'/examples';
            $role = StudentSeeder::roleName($student->module);
            $value = $ready ? $password : '(SV đã đổi mật khẩu)';
            $lines[] = '| '.$student->module.' | '.sprintf('%02d', $student->seat).' | '.$student->email.' | '.
                $value.' | '.$role.' | [Mở mẫu]('.$url.') |';
            fputcsv($csv, [$student->module, $student->seat, $student->email, $ready ? $password : '', $role,
                'access '.$student->module, $url, $ready ? 'ready' : 'changed_by_student'], ',', '"', '');
            $exported++;
        }
        $lines = [...$lines, '', '## Chạy thử', '',
            '1. Đăng nhập một tài khoản và mở đúng trang thực hành trong bảng.',
            '2. Mẫu 01 có kết quả hợp lệ; mẫu 02 cần xem lại; mẫu 03 có hai snapshot và run cũ hết hiệu lực.',
            '3. Sửa nháp và đưa revision mới vào queue để chạy lại.',
            '4. Dùng SV 02 của cùng module để kiểm tra không đọc được URL record/snapshot của SV 01.',
            '', 'Đây là dữ liệu minh họa, không phải dataset huấn luyện model AI.',
            'Seed lại bình thường giữ mật khẩu và bài đã sửa. --rotate-passwords đổi mật khẩu các tài khoản demo được xử lý và hủy session cũ.',
        ];
        rewind($csv);
        $csvText = stream_get_contents($csv);
        fclose($csv);
        $markdown = $directory.'/student_accounts.md';
        $csvPath = $directory.'/student_accounts.csv';
        $this->write($markdown, implode("\n", $lines)."\n");
        $this->write($csvPath, $csvText);
        return ['accounts' => $exported, 'passwords_changed_by_students' => $changed,
            'markdown' => $markdown, 'csv' => $csvPath];
    }

    private function write(string $path, string $content): void
    {
        $temporary = tempnam(dirname($path), '.handoff-');
        if ($temporary === false) throw new RuntimeException('Không tạo được file bàn giao tạm.');
        try {
            chmod($temporary, 0600);
            if (file_put_contents($temporary, $content, LOCK_EX) !== strlen($content) || !rename($temporary, $path)) {
                throw new RuntimeException('Không lưu được file bàn giao. Có thể chạy lại export mà không đổi mật khẩu.');
            }
            chmod($path, 0600);
        } finally { if (is_file($temporary)) unlink($temporary); }
    }
}
