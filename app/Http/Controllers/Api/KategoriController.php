<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KategoriController extends Controller
{
    // Semua kategori beserta jumlah barangnya (barang_count)
    public function index()
    {
        $kategori = Kategori::withCount('barang')
            ->orderBy('nama')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $kategori,
        ]);
    }

    public function show($id)
    {
        $kategori = Kategori::withCount('barang')->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $kategori,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:50|unique:kategoris,nama',
        ]);

        $kategori = Kategori::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Kategori berhasil ditambahkan',
            'data' => $kategori,
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $kategori = Kategori::findOrFail($id);

        $validated = $request->validate([
            'nama' => [
                'required',
                'string',
                'max:50',
                Rule::unique('kategoris', 'nama')->ignore($kategori->id),
            ],
        ]);

        $kategori->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Kategori berhasil diperbarui',
            'data' => $kategori,
        ]);
    }

    // Barang di kategori ini tidak ikut terhapus,
    // kategori_id-nya otomatis menjadi NULL (lihat migration).
    public function destroy($id)
    {
        $kategori = Kategori::findOrFail($id);
        $kategori->delete();

        return response()->json([
            'success' => true,
            'message' => 'Kategori berhasil dihapus',
        ]);
    }
}
