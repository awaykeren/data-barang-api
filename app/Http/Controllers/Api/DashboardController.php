<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\Kategori;
use App\Models\Transaksi;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    // Barang dengan stok sebanyak ini atau kurang dianggap menipis
    public const BATAS_STOK_MENIPIS = 5;

    // Semua angka untuk halaman dashboard dalam satu request
    public function index()
    {
        return response()->json([
            'success' => true,
            'data' => [
                'ringkasan' => $this->ringkasan(),
                'stok_menipis' => $this->stokMenipis(),
                'barang_per_kategori' => $this->barangPerKategori(),
                'transaksi_7_hari' => $this->transaksiTujuhHari(),
                'transaksi_terbaru' => Transaksi::with(['barang:id,kode,nama', 'user:id,name'])
                    ->orderByDesc('tanggal')
                    ->orderByDesc('id')
                    ->limit(5)
                    ->get(),
            ],
        ]);
    }

    private function ringkasan(): array
    {
        return [
            'total_barang' => Barang::count(),
            'total_kategori' => Kategori::count(),
            'total_stok' => (int) Barang::sum('stok'),
            // Nilai persediaan = jumlah dari (harga x stok) semua barang
            'nilai_stok' => (float) Barang::sum(DB::raw('harga * stok')),
            'jumlah_stok_menipis' => Barang::where('stok', '<=', self::BATAS_STOK_MENIPIS)->count(),
            'batas_stok_menipis' => self::BATAS_STOK_MENIPIS,
        ];
    }

    private function stokMenipis()
    {
        return Barang::select('id', 'kode', 'nama', 'stok')
            ->where('stok', '<=', self::BATAS_STOK_MENIPIS)
            ->orderBy('stok')
            ->orderBy('nama')
            ->limit(10)
            ->get()
            ->makeHidden('foto_url');
    }

    private function barangPerKategori(): array
    {
        $data = Kategori::withCount('barang')
            ->orderByDesc('barang_count')
            ->get()
            ->map(fn ($k) => ['nama' => $k->nama, 'jumlah' => $k->barang_count])
            ->all();

        $tanpaKategori = Barang::whereNull('kategori_id')->count();

        if ($tanpaKategori > 0) {
            $data[] = ['nama' => 'Tanpa kategori', 'jumlah' => $tanpaKategori];
        }

        return $data;
    }

    // Jumlah barang masuk dan keluar per hari selama 7 hari terakhir.
    // Hari tanpa transaksi tetap muncul dengan nilai 0.
    private function transaksiTujuhHari(): array
    {
        $mulai = now()->subDays(6)->startOfDay();

        $rekap = Transaksi::query()
            ->selectRaw('tanggal, jenis, SUM(jumlah) as total')
            ->where('tanggal', '>=', $mulai->toDateString())
            ->groupBy('tanggal', 'jenis')
            ->get();

        $hasil = [];

        for ($i = 0; $i < 7; $i++) {
            $tanggal = $mulai->copy()->addDays($i)->toDateString();
            $hariIni = $rekap->filter(fn ($r) => $r->tanggal->toDateString() === $tanggal);

            $hasil[] = [
                'tanggal' => $tanggal,
                'masuk' => (int) $hariIni->firstWhere('jenis', Transaksi::MASUK)?->total,
                'keluar' => (int) $hariIni->firstWhere('jenis', Transaksi::KELUAR)?->total,
            ];
        }

        return $hasil;
    }
}
