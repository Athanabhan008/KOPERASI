<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('investor_loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('investor_id')->constrained('investors')->cascadeOnDelete();
            $table->decimal('amount', 15, 2);
            $table->decimal('interest_percent', 5, 2)->default(5);
            $table->text('notes')->nullable();
            $table->enum('status', ['PENDING', 'APPROVED', 'REJECTED', 'PAID_OFF'])->default('PENDING');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('investor_loans');
    }
};
