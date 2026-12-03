<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cambi di percorso a pagamento: chi passa a un percorso con una quota più alta paga la differenza online.
 * Il cambio si applica al biglietto solo quando il pagamento è confermato.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('route_changes', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->string('from_route');
            $table->string('to_route');
            $table->decimal('amount', 8, 2);
            $table->string('payment_method');
            $table->string('status')->default('pending'); // pending, paid, cancelled
            $table->string('stripe_payment_intent_id')->nullable();
            $table->string('paypal_order_id')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('route_changes');
    }
};
