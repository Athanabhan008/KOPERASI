<?php

namespace Database\Seeders;

use App\Models\SavingsType;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed default data aplikasi.
     * Akun Super Admin pertama TIDAK di-seed di sini,
     * melainkan dibuat melalui Wizard Setup (halaman /setup) saat database masih kosong.
     */
    public function run(): void
    {
        $defaultSavingsTypes = [
            [
                'code' => 'SIMP_POKOK',
                'name' => 'Simpanan Pokok',
                'is_withdrawable' => false,
                'min_balance' => 100000,
                'description' => 'Wajib saat registrasi awal anggota',
            ],
            [
                'code' => 'SIMP_WAJIB',
                'name' => 'Simpanan Wajib',
                'is_withdrawable' => false,
                'min_balance' => 20000,
                'description' => 'Setoran bulanan anggota',
            ],
            [
                'code' => 'SIMP_REGULER',
                'name' => 'Simpanan Reguler / Sukarela',
                'is_withdrawable' => true,
                'min_balance' => 10000,
                'description' => 'Bisa ditarik dan ditransfer kapan saja',
            ],
        ];

        foreach ($defaultSavingsTypes as $type) {
            SavingsType::firstOrCreate(['code' => $type['code']], $type);
        }

        $defaultCategories = ['Operasional', 'Investasi', 'Bagi Hasil', 'Sewa', 'Pencairan Merchant', 'Lain-lain'];
        foreach ($defaultCategories as $name) {
            \App\Models\Category::firstOrCreate(['name' => $name]);
        }
    }
}
