<?php

namespace Database\Seeders;

use App\Models\Barang;
use App\Models\Kategori;
use Illuminate\Database\Seeder;

class BarangSeeder extends Seeder
{
    public function run(): void
    {
        // Butuh KategoriSeeder dijalankan lebih dulu
        $kategori = Kategori::pluck('id', 'nama');

        // [kode, kategori, nama, harga, stok]
        $daftar = [
            ['BRG001', 'Elektronik', 'Mouse Wireless', 125000, 15],
            ['BRG002', 'Elektronik', 'Keyboard Mechanical', 450000, 8],
            ['BRG003', 'Elektronik', 'Monitor 24 Inch', 1850000, 5],
            ['BRG004', 'Elektronik', 'Flashdisk 64 GB', 95000, 30],
            ['BRG005', 'Elektronik', 'Harddisk Eksternal 1 TB', 850000, 6],
            ['BRG006', 'Elektronik', 'Webcam Full HD', 375000, 10],
            ['BRG007', 'Elektronik', 'Headset Gaming', 299000, 12],
            ['BRG008', 'Elektronik', 'Speaker Bluetooth', 225000, 9],
            ['BRG009', 'Jaringan', 'Kabel HDMI 2 Meter', 45000, 40],
            ['BRG010', 'Elektronik', 'Printer Inkjet', 1450000, 3],
            ['BRG011', 'Alat Tulis Kantor', 'Tinta Printer Hitam', 85000, 25],
            ['BRG012', 'Alat Tulis Kantor', 'Kertas HVS A4 (1 rim)', 52000, 50],
            ['BRG013', 'Alat Tulis Kantor', 'Pulpen Gel (1 lusin)', 36000, 20],
            ['BRG014', 'Alat Tulis Kantor', 'Buku Tulis (1 pak)', 42000, 18],
            ['BRG015', 'Alat Tulis Kantor', 'Map Plastik', 3000, 100],
            ['BRG016', 'Alat Tulis Kantor', 'Stapler', 28000, 14],
            ['BRG017', 'Alat Tulis Kantor', 'Spidol Whiteboard', 9500, 2],
            ['BRG018', 'Furnitur', 'Kursi Kantor', 750000, 4],
            ['BRG019', 'Furnitur', 'Meja Lipat', 320000, 7],
            ['BRG020', 'Furnitur', 'Lemari Arsip', 1250000, 2],
            ['BRG021', 'Jaringan', 'Router WiFi', 399000, 11],
            ['BRG022', 'Jaringan', 'Switch Hub 8 Port', 210000, 5],
            ['BRG023', 'Jaringan', 'Kabel LAN (1 roll)', 680000, 3],
            ['BRG024', 'Elektronik', 'UPS 650 VA', 720000, 4],
            ['BRG025', 'Elektronik', 'Stop Kontak 4 Lubang', 55000, 22],
        ];

        foreach ($daftar as [$kode, $namaKategori, $nama, $harga, $stok]) {
            // firstOrCreate: barang yang sudah ada tidak diubah,
            // supaya stok hasil transaksi tidak tertimpa saat seeder dijalankan ulang
            Barang::firstOrCreate(
                ['kode' => $kode],
                [
                    'kategori_id' => $kategori[$namaKategori] ?? null,
                    'nama' => $nama,
                    'harga' => $harga,
                    'stok' => $stok,
                ]
            );
        }
    }
}
