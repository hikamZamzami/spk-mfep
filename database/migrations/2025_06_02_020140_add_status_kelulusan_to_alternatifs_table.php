<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddStatusKelulusanToAlternatifsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
// Di dalam file migrasi add_status_kelulusan_to_alternatifs_table.php
public function up()
{
    Schema::table('alternatifs', function (Blueprint $table) {
        // Kolom ini bisa string atau enum, atau bahkan boolean jika hanya Lolos/Tidak
        // Menggunakan string lebih fleksibel jika ada status lain di masa depan
        $table->string('status_kelulusan')->nullable()->after('nama'); 
    });
}

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('alternatifs', function (Blueprint $table) {
            //
        });
    }
}
