<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BarangController extends Controller
{
    // Kolom yang boleh dipakai untuk mengurutkan.
    // Nilai dari URL tidak langsung dipakai, supaya tidak bisa
    // mengurutkan berdasarkan kolom sembarangan.
    private const KOLOM_URUT = ['kode', 'nama', 'harga', 'stok', 'created_at'];

    // 1. Menampilkan daftar barang per halaman
    //    ?search=mouse  -> cari berdasarkan kode atau nama barang
    //    ?page=2        -> halaman ke-2
    //    ?per_page=10   -> jumlah barang per halaman (1-100, bawaan 10)
    //    ?sort=harga    -> urutkan berdasarkan kode, nama, harga, stok, created_at
    //    ?dir=asc       -> arah urutan: asc (kecil ke besar) atau desc
    //    ?kategori_id=2 -> hanya barang di kategori tertentu
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $perPage = min(max((int) $request->query('per_page', 10), 1), 100);

        $sort = $request->query('sort');
        $sort = in_array($sort, self::KOLOM_URUT, true) ? $sort : 'created_at';
        $dir = $request->query('dir') === 'asc' ? 'asc' : 'desc';
        $kategoriId = $request->query('kategori_id');

        $barang = Barang::query()
            ->with('kategori') // ambil data kategori sekaligus (eager loading)
            ->when($kategoriId, fn ($query) => $query->where('kategori_id', $kategoriId))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('kode', 'like', "%{$search}%")
                        ->orWhere('nama', 'like', "%{$search}%");
                });
            })
            ->orderBy($sort, $dir)
            ->orderBy('id', $dir) // urutan cadangan kalau nilainya sama
            ->paginate($perPage)
            ->withQueryString();

        //mengembalikan dalam bentuk JSON
        return response()->json([
            'success' => true,
            'message' => 'Data barang berhasil diambil',
            'data' => $barang->items(),
            'meta' => [
                'current_page' => $barang->currentPage(),
                'last_page' => $barang->lastPage(),
                'per_page' => $barang->perPage(),
                'total' => $barang->total(),
                'from' => $barang->firstItem(),
                'to' => $barang->lastItem(),
            ],
        ]);
    }

    // 2. Menampilkan detail barang
    public function show($id)
    {
        //mengambil barang dengan id $id
        $barang = Barang::with('kategori')->findOrFail($id);
        return response()->json([
            'success' => true,
            'data' => $barang
        ]);
    }

    // 3. Menambahkan barang
    public function store(Request $request)
    {
        $validated = $request->validate([
            'kategori_id' => 'nullable|integer|exists:kategoris,id',
            'kode' => 'required|string|max:20|unique:barangs,kode',
            'nama' => 'required|string|max:100',
            'harga' => 'required|numeric|min:0',
            'stok' => 'required|integer|min:0'
        ]);
        //jika validasi berhasil, simpan data ke tabel
        $barang = Barang::create($validated)->load('kategori');
        return response()->json([
            'success' => true,
            'message' => 'Barang berhasil ditambahkan',
            'data' => $barang
        ], 201);
    }

    // 4. Mengubah barang
    public function update(Request $request, $id)
    {
        //cari data barang yang mau diupdate
        $barang = Barang::findOrFail($id);
        //validasi data
        $validated = $request->validate([
            'kategori_id' => 'nullable|integer|exists:kategoris,id',
            'kode' => [
                'required',
                'string',
                'max:20',
                Rule::unique('barangs', 'kode')->ignore($barang->id)
            ],
            'nama' => 'required|string|max:100',
            'harga' => 'required|numeric|min:0',
            'stok' => 'required|integer|min:0'
        ]);
        //jika validasi berhasil, update data
        $barang->update($validated);
        $barang->load('kategori');
        return response()->json([
            'success' => true,
            'message' => 'Barang berhasil diperbarui',
            'data' => $barang
        ]);
    }

    // 5. Menghapus barang
    public function destroy($id)
    {
        //cari barang dengan id $id yang akan dihapus
        $barang = Barang::findOrFail($id);
        //hapus jika ditemukan
        $barang->delete();
        return response()->json([
            'success' => true,
            'message' => 'Barang berhasil dihapus'
        ]);
    }
}
