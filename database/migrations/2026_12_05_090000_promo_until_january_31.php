<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * La promo dura fino al 31 gennaio 2027 (Federico, 4/12/2026): prima finiva il 30/01 e il
 * secondo scaglione parte l'1/02, quindi il 31/01 le iscrizioni online risultavano chiuse.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('price_tiers')->where('starts_on', '2026-12-10')->whereDate('ends_on', '2027-01-30')
            ->update(['ends_on' => '2027-01-31', 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('price_tiers')->where('starts_on', '2026-12-10')->whereDate('ends_on', '2027-01-31')
            ->update(['ends_on' => '2027-01-30', 'updated_at' => now()]);
    }
};
