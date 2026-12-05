<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Consenso facoltativo a newsletter e comunicazioni sulle future manifestazioni, separato
 * dall'accettazione del regolamento come chiede il GDPR (Federico, 4/12/2026).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->boolean('marketing_consent')->default(false)->after('celiac');
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropColumn('marketing_consent');
        });
    }
};
