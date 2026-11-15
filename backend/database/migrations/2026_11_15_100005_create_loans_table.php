<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->restrictOnDelete();
            $table->foreignId('handed_over_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('reserved_at');
            $table->dateTime('pickup_deadline')->index();
            $table->date('borrowed_at')->nullable();
            $table->date('due_date')->nullable()->index();
            $table->date('completed_at')->nullable();
            $table->enum('status', ['reserved', 'borrowed', 'returned', 'expired', 'cancelled'])
                ->default('reserved')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};
