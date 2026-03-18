<?php
$p = \App\Models\TicketProtocol::where('ticket_id', 3)->first();
if ($p) {
    if ($p->step_current === 'replacement' && !\App\Models\TicketDeviceReplacement::where('ticket_id', 3)->exists()) {
        $p->step_current = 'diagnostic';
        $p->save();
        echo "Ticket reset to diagnostic successfully.\n";
    } else {
        echo "No reset needed.\n";
    }
}
