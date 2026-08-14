<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            // Dipakai untuk transaksi yang berasal dari Portal Merchant (setor/tarik/transfer saldo merchant).
            // Nullable karena transaksi dari Teller (simpanan anggota) tidak punya merchant_id.
            $table->foreignId('merchant_id')->nullable()->after('user_id')
                ->constrained('merchants')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('merchant_id');
        });
    }
};
