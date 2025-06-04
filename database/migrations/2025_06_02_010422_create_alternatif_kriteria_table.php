<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('alternatif_kriteria', function (Blueprint $table) {
            $table->id();
            
            // Kolom untuk foreign key ke tabel 'alternatifs'
            $table->foreignId('alternatif_id')->constrained()->onDelete('cascade');
            
            // Kolom untuk foreign key ke tabel 'kriterias'
            $table->foreignId('kriteria_id')->constrained()->onDelete('cascade');
            
            // Kolom untuk menyimpan nilai dari setiap kriteria
            $table->double('nilai');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('alternatif_kriteria');
    }
};