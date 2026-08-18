<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class MigrateUserNames extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:migrate-user-names';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        //
        $users = User::all();
        $this->withProgressBar($users, function ($user) {
            $parts = explode(' ', $user->name);
            
            if (count($parts) == 2) {
                $user->firstname = $parts[0];
                $user->lastname = $parts[1];
            } elseif (count($parts) >= 3) {
                $user->firstname = $parts[0];
                // Take all middle parts as one string if complexity arises
                $user->middlename = implode(' ', array_slice($parts, 1, -1)); 
                $user->lastname = end($parts);
            }
            
            $user->save();
        });

        $this->info("\nUser names migrated successfully!");
    }
}
