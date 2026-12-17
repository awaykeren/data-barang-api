<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaksis', function (Blueprint $table) {
            $table->id();
            // Barang yang punya riwayat transaksi tidak boleh dihapus
            $table->foreignId('barang_id')->constrained('barangs')->restrictOnDelete();
            // Pengguna yang mencatat
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('jenis', 10); // masuk / keluar
            $table->unsignedInteger('jumlah');
            $table->unsignedInteger('stok_sesudah'); // stok barang setelah transaksi ini
            $table->date('tanggal');
            $table->string('keterangan')->nullable();
            $table->timestamps();

            $table->index(['tanggal', 'jenis']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksis');
    }
};
