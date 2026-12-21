<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Registry chỉ đánh dấu các tài khoản DEMO do lệnh seed quản lý.
        // Không dựa vào email prefix để tự nhận một user thật là user của seeder.
        Schema::create('training_students', function (Blueprint $t) {
            $t->id();
            $t->string('module', 32);
            $t->unsignedSmallInteger('seat');
            $t->string('email', 200)->unique('tr_student_email_uq');
            $t->foreignId('user_id')->nullable()->unique('tr_student_user_uq')
                ->constrained('users')->nullOnDelete();
            $t->foreignId('role_id')->nullable()->constrained('roles')->nullOnDelete();
            // Chỉ escrow mật khẩu DEMO bằng APP_KEY để xuất lại bản bàn giao local.
            // Users.password vẫn hash. Không dùng pattern escrow này cho user thật.
            $t->text('login_secret')->nullable();
            $t->timestamps();
            $t->unique(['module', 'seat'], 'tr_student_module_seat_uq');
        });
    }

    public function down(): void { Schema::dropIfExists('training_students'); }
};
