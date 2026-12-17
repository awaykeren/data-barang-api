<?php

/*
| Pesan validasi dalam bahasa Indonesia.
| Aturan yang tidak ada di sini memakai pesan bahasa Inggris bawaan Laravel.
*/

return [
    'required' => ':attribute wajib diisi.',
    'string' => ':attribute harus berupa teks.',
    'numeric' => ':attribute harus berupa angka.',
    'integer' => ':attribute harus berupa bilangan bulat.',
    'email' => ':attribute harus berupa alamat email yang valid.',
    'unique' => ':attribute sudah dipakai.',
    'exists' => ':attribute yang dipilih tidak ditemukan.',
    'in' => ':attribute yang dipilih tidak valid.',
    'date' => ':attribute harus berupa tanggal yang valid.',
    'image' => ':attribute harus berupa gambar.',
    'mimes' => ':attribute harus berupa file bertipe: :values.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'boolean' => ':attribute harus bernilai benar atau salah.',
    'before_or_equal' => ':attribute tidak boleh melewati :date.',

    'min' => [
        'numeric' => ':attribute minimal :min.',
        'string' => ':attribute minimal :min karakter.',
        'file' => ':attribute minimal :min KB.',
    ],

    'max' => [
        'numeric' => ':attribute maksimal :max.',
        'string' => ':attribute maksimal :max karakter.',
        'file' => ':attribute maksimal :max KB.',
    ],

    // Pesan khusus untuk kolom tertentu
    'custom' => [
        'tanggal' => [
            'before_or_equal' => 'Tanggal tidak boleh di masa depan.',
        ],
    ],

    // Nama kolom yang ditampilkan di pesan error
    'attributes' => [
        'kategori_id' => 'Kategori',
        'kode' => 'Kode barang',
        'nama' => 'Nama',
        'harga' => 'Harga',
        'stok' => 'Stok',
        'foto' => 'Foto',
        'barang_id' => 'Barang',
        'jenis' => 'Jenis transaksi',
        'jumlah' => 'Jumlah',
        'tanggal' => 'Tanggal',
        'keterangan' => 'Keterangan',
        'email' => 'Email',
        'password' => 'Password',
    ],
];
