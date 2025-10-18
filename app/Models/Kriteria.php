<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kriteria extends Model
{
    protected $fillable = ['perhitungan_id', 'nama', 'bobot', 'passing_grade'];

    public function perhitungan()
    {
        return $this->belongsTo(Perhitungan::class);
    }

    public function perhitungans()
{
    return $this->belongsToMany(Perhitungan::class, 'kriteria_perhitungan');
}

}
