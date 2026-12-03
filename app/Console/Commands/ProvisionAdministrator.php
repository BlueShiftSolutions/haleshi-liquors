<?php

namespace App\Console\Commands;

use App\Models\Administrator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ProvisionAdministrator extends Command
{
    protected $signature = 'admin:provision {email} {--reset-password : Replace the password of an existing administrator}';

    protected $description = 'Provision a storefront administrator from a trusted terminal';

    public function handle(): int
    {
        $email = Str::lower(trim($this->argument('email')));

        if (Validator::make(['email' => $email], ['email' => 'required|email|max:254'])->fails()) {
            $this->error('Enter a valid administrator email.');

            return self::FAILURE;
        }

        $administrator = Administrator::query()->where('email', $email)->first();

        if (($administrator !== null) !== (bool) $this->option('reset-password')) {
            $this->error($administrator === null ? 'Administrator does not exist.' : 'Administrator already exists. Pass --reset-password to rotate the password.');

            return self::FAILURE;
        }

        $password = $this->secret('New password');
        $confirmation = $this->secret('Confirm password');

        if (! is_string($password) || strlen($password) > 72 || str_contains($password, "\0") || mb_strlen($password) < 14 || $password !== $confirmation) {
            $this->error('Passwords must match and contain at least 14 characters and at most 72 bytes.');

            return self::FAILURE;
        }

        if ($administrator && Hash::check($password, $administrator->password)) {
            $this->error('Choose a different password from the current password.');

            return self::FAILURE;
        }

        $administrator ??= new Administrator(['email' => $email]);
        $administrator->password = Hash::make($password);
        $administrator->production_provisioned = app()->isProduction();
        $administrator->save();

        $this->info('Administrator saved.');

        return self::SUCCESS;
    }
}
