<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->onDelete('restrict'); // Cannot delete order if paid, but standard FK is best. Restricted by business logic in code too.
            $table->string('transaction_id')->unique();
            $table->string('payment_method'); // credit_card, paypal
            $table->decimal('amount', 10, 2);
            $table->enum('status', ['pending', 'successful', 'failed']);
            $table->json('details')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
