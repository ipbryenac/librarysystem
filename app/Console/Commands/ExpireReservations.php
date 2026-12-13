<?php

namespace App\Console\Commands;

use App\Models\Reservation;
use Illuminate\Console\Command;

class ExpireReservations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reservations:expire
                            {--dry-run : Show what would be expired without making changes}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Mark pending reservations as expired when their pickup window has passed';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $dryRun = $this->option('dry-run');

        $expired = Reservation::where('status', 'pending')
            ->where('expires_at', '<', now())
            ->get();

        if ($expired->isEmpty()) {
            $this->info('No pending reservations to expire.');

            return Command::SUCCESS;
        }

        $this->table(
            ['ID', 'Res No', 'Student', 'Book', 'Expires At'],
            $expired->map(function ($r) {
                return [
                    $r->id,
                    $r->res_no,
                    $r->student?->firstname.' '.$r->student?->lastname ?? 'N/A',
                    $r->book->name ?? 'Archived',
                    $r->expires_at?->format('Y-m-d H:i') ?? '—',
                ];
            })->toArray()
        );

        if ($dryRun) {
            $this->warn('Dry run — no changes made.');

            return Command::SUCCESS;
        }

        $count = Reservation::where('status', 'pending')
            ->where('expires_at', '<', now())
            ->update(['status' => 'expired']);

        $this->info("Marked {$count} reservation(s) as expired.");

        return Command::SUCCESS;
    }
}
