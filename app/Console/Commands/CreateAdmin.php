<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create';

    protected $description = 'Создаёт суперадмина, если его ещё нет';

    public function handle(): int
    {
        if (User::where('role', UserRole::SuperAdmin)->exists()) {
            return self::SUCCESS;
        }

        $login = config('auth.admin.login');
        $password = config('auth.admin.password');

        if (blank($login) || blank($password)) {
            $this->error('Укажите ADMIN_LOGIN и ADMIN_PASSWORD в файле .env');

            return self::FAILURE;
        }

        User::create([
            'login' => $login,
            'password' => $password,
            'role' => UserRole::SuperAdmin,
        ]);

        $this->info("Суперадмин «{$login}» создан");

        return self::SUCCESS;
    }
}
