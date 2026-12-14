<?php

namespace App\Console\Commands;

use App\Models\Plot;
use App\Models\PlotReservation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireReservationsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reservations:expire';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically expire and cancel overdue plot reservations exceeding their deadlines.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Scanning for expired reservations...');

        // Find all active/pending reservations that passed their expiry time
        $expired = PlotReservation::whereIn('status', ['pending', 'active'])
            ->where('expires_at', '<', now())
            ->get();

        if ($expired->isEmpty()) {
            $this->info('No expired reservations found today.');
            return 0;
        }

        $count = 0;
        foreach ($expired as $res) {
            try {
                DB::transaction(function () use ($res) {
                    // 1. Set reservation as cancelled due to timeout
                    $res->update([
                        'status' => 'cancelled',
                        'notes' => $res->notes . "\n[نظام تلقائي] تم الإلغاء لتجاوز المهلة 48 ساعة دون سداد أو تعميد."
                    ]);

                    // 2. Return plot back to availability pools
                    if ($res->plot) {
                        $res->plot->update(['status' => Plot::STATUS_AVAILABLE]);
                    }
                });
                $count++;
            } catch (\Exception $e) {
                $this->error("Failed to expire reservation #{$res->id}: " . $e->getMessage());
            }
        }

        $this->info("Cleaned up and restored {$count} plots to available status successfully!");

        return 0;
    }
}
