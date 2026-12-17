<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Services\IpLocationService;

class BackfillVisitorLocations extends Command
{
    protected $signature   = 'visitors:backfill-locations {--limit=200}';
    protected $description = 'Fill country/city/region for visitor_logs rows where geo data is missing';

    public function handle(): void
    {
        $limit   = (int) $this->option('limit');
        $service = new IpLocationService();

        $rows = DB::table('visitor_logs')
            ->whereNull('country')
            ->whereNotNull('ip_address')
            ->select('id', 'ip_address')
            ->limit($limit)
            ->get();

        if ($rows->isEmpty()) {
            $this->info('No rows to backfill.');
            return;
        }

        $this->info("Backfilling {$rows->count()} rows...");
        $bar = $this->output->createProgressBar($rows->count());
        $bar->start();

        $done = 0;
        foreach ($rows as $row) {
            $geo = $service->fetch($row->ip_address);
            if ($geo) {
                DB::table('visitor_logs')->where('id', $row->id)->update([
                    'country'   => $geo['country']  ?? null,
                    'region'    => $geo['region']   ?? null,
                    'city'      => $geo['city']     ?? null,
                    'isp'       => $geo['isp']      ?? null,
                    'latitude'  => $geo['lat']      ?? null,
                    'longitude' => $geo['lng']      ?? null,
                ]);
                $done++;
            }
            $bar->advance();
            usleep(300000); // 0.3s delay — ip-api free limit: 45 req/min
        }

        $bar->finish();
        $this->newLine();
        $this->info("Done. {$done}/{$rows->count()} rows updated.");
    }
}
