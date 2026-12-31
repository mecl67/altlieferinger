<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class CreateAdmin extends Command
{
    protected $signature = 'cms:admin {email} {name}';

    protected $description = 'Legt ein Administratorkonto an oder setzt dessen Passwort neu';

    public function handle(): int
    {
        $password = (string) $this->secret('Passwort (mindestens 12 Zeichen)');
        if (mb_strlen($password) < 12) {
            $this->error('Das Passwort ist zu kurz.');

            return self::FAILURE;
        }
        User::updateOrCreate(['email' => $this->argument('email')], [
            'name' => $this->argument('name'), 'password' => $password, 'is_admin' => true, 'is_active' => true,
        ]);
        $this->info('Konto gespeichert. Anmeldung unter /admin');

        return self::SUCCESS;
    }
}
