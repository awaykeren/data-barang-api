<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\Kategori;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BarangController extends Controller
{
    // Kolom yang boleh dipakai untuk mengurutkan.
    // Nilai dari URL tidak langsung dipakai, supaya tidak bisa
    // mengurutkan berdasarkan kolom sembarangan.
    // "kategori" diurutkan berdasarkan nama kategorinya.
    private const KOLOM_URUT = ['kode', 'nama', 'kategori', 'harga', 'stok', 'created_at'];

    // 1. Menampilkan daftar barang per halaman
    //    ?search=mouse  -> cari berdasarkan kode atau nama barang
    //    ?page=2        -> halaman ke-2
    //    ?per_page=10   -> jumlah barang per halaman (1-100, bawaan 10)
    //    ?sort=harga    -> urutkan berdasarkan kode, nama, kategori, harga, stok, created_at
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
            ->when($sort === 'kategori', function ($query) use ($dir) {
                // Barang tanpa kategori selalu di bawah
                $query->orderByRaw('kategori_id IS NULL')
                    // Urutkan dengan nama kategori yang diambil lewat subquery
                    ->orderBy(
                        Kategori::select('nama')->whereColumn('kategoris.id', 'barangs.kategori_id'),
                        $dir
                    )
                    // Dalam satu kategori, urutkan nama barang A-Z
                    ->orderBy('nama');
            }, fn ($query) => $query->orderBy($sort, $dir))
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
    //    Dikirim sebagai multipart/form-data kalau ada foto
    public function store(Request $request)
    {
        $validated = $request->validate([
            'kategori_id' => 'nullable|integer|exists:kategoris,id',
            'kode' => 'required|string|max:20|unique:barangs,kode',
            'nama' => 'required|string|max:100',
            'harga' => 'required|numeric|min:0',
            'stok' => 'required|integer|min:0',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        // Simpan file ke storage/app/public/barang dengan nama acak
        if ($request->hasFile('foto')) {
            $validated['foto'] = $request->file('foto')->store('barang', 'public');
        }

        //jika validasi berhasil, simpan data ke tabel
        $barang = Barang::create($validated)->load('kategori');
        return response()->json([
            'success' => true,
            'message' => 'Barang berhasil ditambahkan',
            'data' => $barang
        ], 201);
    }

    // 4. Mengubah barang
    //    Upload file tidak bisa lewat PUT di PHP, jadi dari frontend dikirim
    //    sebagai POST dengan field _method=PUT (method spoofing Laravel).
    //    hapus_foto=1 -> hapus foto lama tanpa mengganti
    //    Stok TIDAK bisa diubah di sini. Stok hanya berubah lewat transaksi
    //    barang masuk/keluar, supaya setiap perubahan tercatat riwayatnya.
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
            'foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'hapus_foto' => 'nullable|boolean',
        ]);
        unset($validated['hapus_foto']);

        // Ada foto baru, atau diminta hapus: buang foto lama
        if ($request->hasFile('foto') || $request->boolean('hapus_foto')) {
            $barang->hapusFileFoto();
            $validated['foto'] = $request->hasFile('foto')
                ? $request->file('foto')->store('barang', 'public')
                : null;
        }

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

        // Riwayat transaksi harus tetap utuh
        if ($barang->transaksi()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Barang tidak bisa dihapus karena sudah punya riwayat transaksi',
            ], 422);
        }

        //hapus jika ditemukan, termasuk file fotonya
        $barang->hapusFileFoto();
        $barang->delete();
        return response()->json([
            'success' => true,
            'message' => 'Barang berhasil dihapus'
        ]);
    }
}
