<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Satu-satunya tempat stok barang diubah setelah barang dibuat.
// Dipakai oleh TransaksiController dan TransaksiSeeder.
class StokService
{
    public function catat(
        int $barangId,
        string $jenis,
        int $jumlah,
        ?User $user,
        string $tanggal,
        ?string $keterangan = null,
    ): Transaksi {
        // DB::transaction: kalau ada yang gagal di tengah jalan,
        // perubahan stok dan catatan transaksi sama-sama dibatalkan.
        return DB::transaction(function () use ($barangId, $jenis, $jumlah, $user, $tanggal, $keterangan) {

            // lockForUpdate: baris barang dikunci sampai transaksi selesai,
            // supaya dua transaksi keluar yang bersamaan tidak membuat stok minus.
            $barang = Barang::lockForUpdate()->findOrFail($barangId);

            if ($jenis === Transaksi::KELUAR && $jumlah > $barang->stok) {
                throw ValidationException::withMessages([
                    'jumlah' => "Stok tidak cukup. Stok {$barang->nama} sekarang {$barang->stok}.",
                ]);
            }

            $barang->stok += $jenis === Transaksi::MASUK ? $jumlah : -$jumlah;
            $barang->save();

            return Transaksi::create([
                'barang_id' => $barang->id,
                'user_id' => $user?->id,
                'jenis' => $jenis,
                'jumlah' => $jumlah,
                'stok_sesudah' => $barang->stok,
                'tanggal' => $tanggal,
                'keterangan' => $keterangan,
            ]);
        });
    }
}
