<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barangs', function (Blueprint $table) {
            // Boleh kosong. Kalau kategorinya dihapus, barang tetap ada
            // dan kategori_id-nya menjadi NULL.
            $table->foreignId('kategori_id')
                ->nullable()
                ->after('id')
                ->constrained('kategoris')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('barangs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('kategori_id');
        });
    }
};
