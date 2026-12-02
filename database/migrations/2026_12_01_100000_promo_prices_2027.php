<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Migrations\Migration;

/**
 * Quote definitive di Federico Ricci (mail del 1/12/2026): la promo passa a 28 € per
 * Frugale, Saporito e Goloso e a 75 € per il Luculliano. Gli altri scaglioni non cambiano.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('price_tiers')->where('starts_on', '2026-12-10')->update([
            'prices' => json_encode(['frugale' => 28, 'saporito' => 28, 'goloso' => 28, 'luculliano' => 75]),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('price_tiers')->where('starts_on', '2026-12-10')->update([
            'prices' => json_encode(['frugale' => 25, 'saporito' => 25, 'goloso' => 25, 'luculliano' => 70]),
            'updated_at' => now(),
        ]);
    }
};
