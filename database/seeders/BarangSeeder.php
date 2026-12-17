<?php

namespace Database\Seeders;

use App\Models\Barang;
use Illuminate\Database\Seeder;

class BarangSeeder extends Seeder
{
    public function run(): void
    {
        // [kode, nama, harga, stok]
        $daftar = [
            ['BRG001', 'Mouse Wireless', 125000, 15],
            ['BRG002', 'Keyboard Mechanical', 450000, 8],
            ['BRG003', 'Monitor 24 Inch', 1850000, 5],
            ['BRG004', 'Flashdisk 64 GB', 95000, 30],
            ['BRG005', 'Harddisk Eksternal 1 TB', 850000, 6],
            ['BRG006', 'Webcam Full HD', 375000, 10],
            ['BRG007', 'Headset Gaming', 299000, 12],
            ['BRG008', 'Speaker Bluetooth', 225000, 9],
            ['BRG009', 'Kabel HDMI 2 Meter', 45000, 40],
            ['BRG010', 'Printer Inkjet', 1450000, 3],
            ['BRG011', 'Tinta Printer Hitam', 85000, 25],
            ['BRG012', 'Kertas HVS A4 (1 rim)', 52000, 50],
            ['BRG013', 'Pulpen Gel (1 lusin)', 36000, 20],
            ['BRG014', 'Buku Tulis (1 pak)', 42000, 18],
            ['BRG015', 'Map Plastik', 3000, 100],
            ['BRG016', 'Stapler', 28000, 14],
            ['BRG017', 'Spidol Whiteboard', 9500, 2],
            ['BRG018', 'Kursi Kantor', 750000, 4],
            ['BRG019', 'Meja Lipat', 320000, 7],
            ['BRG020', 'Lemari Arsip', 1250000, 2],
            ['BRG021', 'Router WiFi', 399000, 11],
            ['BRG022', 'Switch Hub 8 Port', 210000, 5],
            ['BRG023', 'Kabel LAN (1 roll)', 680000, 3],
            ['BRG024', 'UPS 650 VA', 720000, 4],
            ['BRG025', 'Stop Kontak 4 Lubang', 55000, 22],
        ];

        foreach ($daftar as [$kode, $nama, $harga, $stok]) {
            Barang::updateOrCreate(
                ['kode' => $kode],
                ['nama' => $nama, 'harga' => $harga, 'stok' => $stok]
            );
        }
    }
}
