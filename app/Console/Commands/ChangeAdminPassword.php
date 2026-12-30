<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;

class ChangeAdminPassword extends Command
{
    private const MIN_LENGTH = 8;

    protected $signature = 'admin:password';

    protected $description = 'Меняет пароль суперадмина и завершает все открытые входы';

    public function handle(): int
    {
        $user = User::where('role', UserRole::SuperAdmin)->firstOrFail();
        $password = (string) $this->secret("Новый пароль для «{$user->login}»");

        if (mb_strlen($password) < self::MIN_LENGTH) {
            $this->error('Пароль должен быть не короче '.self::MIN_LENGTH.' символов');

            return self::FAILURE;
        }

        if ($password !== $this->secret('Повторите пароль')) {
            $this->error('Пароли не совпали');

            return self::FAILURE;
        }

        $user->changePassword($password);
        $user->save();

        $this->info('Пароль изменён');

        return self::SUCCESS;
    }
}
