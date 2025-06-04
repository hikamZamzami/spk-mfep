<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddFilledByUserIdToPerhitungansTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    // Di dalam file migrasi add_filled_by_user_id_to_perhitungans_table.php
public function up()
{
    Schema::table('perhitungans', function (Blueprint $table) {
        // Tambahkan kolom setelah is_completed, bisa null, terhubung ke tabel users
        // onDelete('set null') berarti jika user dihapus, field ini jadi null
        $table->foreignId('filled_by_user_id')->nullable()->after('is_completed')->constrained('users')->onDelete('set null');
    });
}


    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('perhitungans', function (Blueprint $table) {
            // Hati-hati saat menghapus foreign key constraint
            // Nama constraint bisa berbeda, cek dengan `show create table perhitungans` di SQL
            // $table->dropForeign(['filled_by_user_id']); // Atau nama constraint-nya
            $table->dropColumn('filled_by_user_id');
        });
    }
    
}
