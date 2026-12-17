<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Barang extends Model
{
    protected $fillable = [
        'kategori_id',
        'foto',
        'kode',
        'nama',
        'harga',
        'stok'
    ];

    // foto_url ikut dikirim di setiap respons JSON
    protected $appends = ['foto_url'];

    // Alamat lengkap foto, contoh: http://localhost:8000/storage/barang/abc.jpg
    protected function fotoUrl(): Attribute
    {
        return Attribute::get(
            fn () => $this->foto ? Storage::disk('public')->url($this->foto) : null
        );
    }

    // Riwayat barang masuk dan keluar
    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaksi::class);
    }

    // Hapus file foto dari disk
    public function hapusFileFoto(): void
    {
        if ($this->foto) {
            Storage::disk('public')->delete($this->foto);
        }
    }

    // Setiap barang termasuk dalam satu kategori (boleh kosong)
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class);
    }
}
