<?php

namespace Database\Seeders;

use App\Models\Barang;
use App\Models\Transaksi;
use App\Models\User;
use App\Services\StokService;
use Illuminate\Database\Seeder;

// Contoh riwayat transaksi 14 hari terakhir, supaya dashboard ada isinya.
// Stok barang ikut berubah lewat StokService, sama seperti transaksi sungguhan.
class TransaksiSeeder extends Seeder
{
    public function run(StokService $stok): void
    {
        // Jangan dobel kalau seeder dijalankan ulang
        if (Transaksi::exists()) {
            return;
        }

        $staf = User::where('email', 'staf@example.com')->first();
        $barangIds = Barang::pluck('id')->all();

        mt_srand(2026); // hasil acak yang sama setiap kali dijalankan

        for ($hari = 13; $hari >= 0; $hari--) {
            $tanggal = now()->subDays($hari)->toDateString();

            for ($i = 0; $i < mt_rand(1, 4); $i++) {
                $barang = Barang::find($barangIds[mt_rand(0, count($barangIds) - 1)]);
                $keluar = mt_rand(1, 100) <= 60 && $barang->stok > 0;

                $stok->catat(
                    barangId: $barang->id,
                    jenis: $keluar ? Transaksi::KELUAR : Transaksi::MASUK,
                    jumlah: $keluar ? mt_rand(1, max(1, min(5, $barang->stok))) : mt_rand(5, 20),
                    user: $staf,
                    tanggal: $tanggal,
                    keterangan: $keluar ? 'Pemakaian kantor' : 'Pembelian dari pemasok',
                );
            }
        }
    }
}
