<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaksi extends Model
{
    public const MASUK = 'masuk';
    public const KELUAR = 'keluar';

    protected $fillable = [
        'barang_id',
        'user_id',
        'jenis',
        'jumlah',
        'stok_sesudah',
        'tanggal',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date:Y-m-d',
            'jumlah' => 'integer',
            'stok_sesudah' => 'integer',
        ];
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class);
    }

    // Pengguna yang mencatat transaksi
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
