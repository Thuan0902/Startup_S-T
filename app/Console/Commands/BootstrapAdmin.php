<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BootstrapAdmin extends Command
{
    protected $signature = 'admin:bootstrap {email : Email address of the existing account to promote}';

    protected $description = 'Promote an existing account to the initial administrator when no admin exists';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));

        $promotedUserId = DB::transaction(function () use ($email): ?int {
            if (User::where('role', 'admin')->lockForUpdate()->exists()) {
                return null;
            }

            $user = User::whereRaw('LOWER(email) = ?', [$email])->lockForUpdate()->first();
            if (! $user) {
                return null;
            }

            $user->update(['role' => 'admin']);

            return (int) $user->id;
        });

        if ($promotedUserId === null) {
            $this->error('Could not bootstrap admin. Verify the account exists and no administrator is already configured.');

            return self::FAILURE;
        }

        Log::notice('Initial administrator provisioned from the CLI.', [
            'target_user_id' => $promotedUserId,
        ]);
        $this->info('The existing account was promoted to administrator.');

        return self::SUCCESS;
    }
}
