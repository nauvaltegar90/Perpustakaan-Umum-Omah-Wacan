<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_item_id')->constrained('loan_items')->cascadeOnDelete();
            $table->enum('type', ['late', 'damaged', 'lost']);
            $table->unsignedInteger('late_days')->nullable();
            $table->unsignedInteger('amount');
            $table->enum('payment_status', ['unpaid', 'paid', 'waived'])->default('unpaid')->index();
            $table->dateTime('paid_at')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['loan_item_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fines');
    }
};
