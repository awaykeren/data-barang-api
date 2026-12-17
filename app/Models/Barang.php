<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Barang extends Model
{
    protected $fillable = [
        'kategori_id',
        'kode',
        'nama',
        'harga',
        'stok'
    ];

    // Setiap barang termasuk dalam satu kategori (boleh kosong)
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class);
    }
}
