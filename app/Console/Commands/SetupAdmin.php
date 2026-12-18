<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Spatie\Permission\Models\Role;

class SetupAdmin extends Command
{
    protected $signature = 'school:setup-admin {email? : Email address of the existing account}';

    protected $description = 'Promote an existing user to Admin after verifying their email';

    public function handle(): int
    {
        $email = $this->argument('email') ?: $this->ask('Existing account email');
        $user = User::query()->where('email', $email)->first();

        if (! $user) {
            $this->error('No account was found for that email. Register or create the account first.');

            return self::FAILURE;
        }

        $role = Role::findByName('Admin', 'web');
        $this->warn("This grants administrative access to {$user->email}.");

        if (! $this->confirm('Continue?', false)) {
            return self::FAILURE;
        }

        $user->forceFill(['is_active' => true])->save();
        $user->syncRoles([$role]);

        $this->info("{$user->email} is now an active Admin.");

        return self::SUCCESS;
    }
}
