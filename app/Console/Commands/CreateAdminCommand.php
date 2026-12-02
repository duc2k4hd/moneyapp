<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdminCommand extends Command
{
    protected $signature = 'moneyapp:create-admin
                            {--name= : Tên hiển thị của Admin}
                            {--email= : Địa chỉ email đăng nhập}
                            {--password= : Mật khẩu mạnh (tối thiểu 12 ký tự)}';

    protected $description = 'Khởi tạo tài khoản Admin duy nhất cho Money App (không dùng đăng ký công khai)';

    public function handle(): int
    {
        if (User::query()->exists()) {
            $this->error('Hệ thống đã có tài khoản Admin. Không thể tạo thêm tài khoản công khai.');

            return self::FAILURE;
        }

        $name = (string) ($this->option('name') ?: $this->ask('Tên hiển thị Admin', 'Quản Trị Viên'));
        $email = (string) ($this->option('email') ?: $this->ask('Email đăng nhập'));
        $password = (string) ($this->option('password') ?: $this->secret('Mật khẩu (tối thiểu 12 ký tự, gồm chữ hoa, thường và số)'));

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password],
            [
                'name' => ['required', 'string', 'max:120'],
                'email' => ['required', 'email', 'max:191', 'unique:users,email'],
                'password' => ['required', Password::min(12)->mixedCase()->numbers()],
            ]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'email_verified_at' => now(),
            'is_admin' => true,
        ]);

        $user->getOrCreateSettings();

        AuditLogger::recordForModel($user->id, $user, 'admin.created', null, [
            'email' => $user->email,
            'name' => $user->name,
        ]);

        $this->info("Đã khởi tạo thành công tài khoản Admin ({$user->email}).");

        return self::SUCCESS;
    }
}
