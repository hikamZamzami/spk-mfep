<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddKuotaToPerhitungansTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    // Di dalam file migrasi add_kuota_to_perhitungans_table.php
public function up()
{
    Schema::table('perhitungans', function (Blueprint $table) {
        $table->integer('kuota')->after('deskripsi')->default(0);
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
            //
        });
    }
}
