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

    // Nama kolom yang ditampilkan di pesan error
    'attributes' => [
        'kategori_id' => 'Kategori',
        'kode' => 'Kode barang',
        'nama' => 'Nama',
        'harga' => 'Harga',
        'stok' => 'Stok',
        'foto' => 'Foto',
        'email' => 'Email',
        'password' => 'Password',
    ],
];
