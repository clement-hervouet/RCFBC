<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Services\Ffbb\ClubSync;
use Illuminate\Console\Command;
use Throwable;

class FfbbSync extends Command
{
    protected $signature = 'ffbb:sync {--club= : Club id to sync instead of the configured one}';

    protected $description = 'Fetch the club\'s teams and matches from the FFBB API and store them';

    public function handle(ClubSync $sync): int
    {
        $clubId = $this->option('club') ?: Setting::clubId();

        if (! $clubId) {
            $this->info('No club configured yet: nothing to sync.');

            return self::SUCCESS;
        }

        try {
            $result = $sync->run((string) $clubId);
        } catch (Throwable $e) {
            Setting::put('sync.last_error', ['at' => now()->toIso8601String(), 'message' => $e->getMessage()]);
            $this->error('Sync failed: '.$e->getMessage());
            report($e);

            return self::FAILURE;
        }

        $this->info("Synced {$result['teams']} teams and {$result['games']} matches.");

        return self::SUCCESS;
    }
}
