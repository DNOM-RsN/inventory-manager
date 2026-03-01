<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\GpsDevice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SeedMassiveGps extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'gps:seed-massive {count=100000}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Seed massive amount of GPS devices to test memory limits';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $count = (int) $this->argument('count');
        $this->info("Seeding {$count} GPS Devices...");

        DB::disableQueryLog();
        $chunkSize = 1000;
        $totalChunks = ceil($count / $chunkSize);

        $bar = $this->output->createProgressBar($totalChunks);
        $bar->start();

        $now = now();

        for ($i = 0; $i < $totalChunks; $i++) {
            $data = [];
            $recordsToGenerate = min($chunkSize, $count - ($i * $chunkSize));

            for ($j = 0; $j < $recordsToGenerate; $j++) {
                $data[] = [
                    'imei' => mt_rand(100000000000000, 999999999999999),
                    'model' => 'FMB920',
                    'brand' => 'Teltonika',
                    'status' => 'stock', // We want them in stock to trigger the dropdowns memory error
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            // Ignoring duplicates for speed, using insertOrIgnore if supported, or just insert
            GpsDevice::insert($data);
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info('Done seeding!');
    }
}
