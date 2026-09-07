<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CheckSimAudits extends Command
{
    protected $signature = 'check:sim-audits';

    protected $description = 'Check recent SIM card audit items';

    public function handle()
    {
        $iccids = ['8944474400005030689', '8944474400005030507'];

        foreach ($iccids as $iccid) {
            $sim = DB::table('sim_cards')->where('iccid', $iccid)->first();
            if (! $sim) {
                $this->info("ICCID {$iccid} not found in DB.");

                continue;
            }
            $this->info("SIM found: {$iccid} | Status: {$sim->sim_status} | Warehouse ID: {$sim->warehouse_id}");

            // Check audit history
            $audits = DB::table('inventory_audit_items')
                ->where('device_type', 'App\Models\SimCard')
                ->where('device_id', $sim->id)
                ->get();

            if ($audits->isEmpty()) {
                $this->info('  -> No audit history for this SIM.');
            } else {
                foreach ($audits as $audit) {
                    $auditMaster = DB::table('inventory_audits')->find($audit->inventory_audit_id);
                    $this->info("  -> In Audit #{$auditMaster->id} (Status: {$auditMaster->status}): Item status was '{$audit->status}'");
                }
            }
        }
    }
}
