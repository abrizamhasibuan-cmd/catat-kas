
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaksi', function (Blueprint $table) {
            $table->increments('id');
            $table->date('tanggal');
            $table->string('keterangan', 255);
            $table->enum('jenis', ['masuk', 'keluar']);
            $table->integer('nominal');
            $table->index(['tanggal', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi');
    }
};
