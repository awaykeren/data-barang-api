<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaksi;
use App\Services\StokService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TransaksiController extends Controller
{
    // Riwayat transaksi, terbaru di atas
    //    ?jenis=masuk     -> hanya barang masuk (atau keluar)
    //    ?barang_id=3     -> hanya untuk satu barang
    //    ?page=2&per_page=10
    public function index(Request $request)
    {
        $perPage = min(max((int) $request->query('per_page', 10), 1), 100);
        $jenis = $request->query('jenis');
        $barangId = $request->query('barang_id');

        $transaksi = Transaksi::query()
            ->with(['barang:id,kode,nama', 'user:id,name'])
            ->when(in_array($jenis, [Transaksi::MASUK, Transaksi::KELUAR], true),
                fn ($query) => $query->where('jenis', $jenis))
            ->when($barangId, fn ($query) => $query->where('barang_id', $barangId))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'data' => $transaksi->items(),
            'meta' => [
                'current_page' => $transaksi->currentPage(),
                'last_page' => $transaksi->lastPage(),
                'per_page' => $transaksi->perPage(),
                'total' => $transaksi->total(),
                'from' => $transaksi->firstItem(),
                'to' => $transaksi->lastItem(),
            ],
        ]);
    }

    // Mencatat barang masuk atau keluar (admin dan staf)
    // Transaksi tidak bisa diubah atau dihapus. Kalau salah catat,
    // buat transaksi kebalikannya dengan keterangan "koreksi".
    public function store(Request $request, StokService $stok)
    {
        $validated = $request->validate([
            'barang_id' => 'required|integer|exists:barangs,id',
            'jenis' => ['required', Rule::in([Transaksi::MASUK, Transaksi::KELUAR])],
            'jumlah' => 'required|integer|min:1|max:100000',
            'tanggal' => 'nullable|date|before_or_equal:today',
            'keterangan' => 'nullable|string|max:255',
        ]);

        $transaksi = $stok->catat(
            barangId: $validated['barang_id'],
            jenis: $validated['jenis'],
            jumlah: $validated['jumlah'],
            user: $request->user('api'),
            tanggal: $validated['tanggal'] ?? now()->toDateString(),
            keterangan: $validated['keterangan'] ?? null,
        );

        $label = $transaksi->jenis === Transaksi::MASUK ? 'masuk' : 'keluar';

        return response()->json([
            'success' => true,
            'message' => "Barang {$label} berhasil dicatat",
            'data' => $transaksi->load(['barang:id,kode,nama,stok', 'user:id,name']),
        ], 201);
    }
}
