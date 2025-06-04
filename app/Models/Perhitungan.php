<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Perhitungan extends Model
{
    protected $fillable = ['nama', 'deskripsi', 'is_completed', 'kuota', 'filled_by_user_id',];

    public function kriteria()
    {
        return $this->hasMany(Kriteria::class);
    }

    public function kriterias() // plural
{
    return $this->belongsToMany(Kriteria::class, 'kriteria_perhitungan');
}

    public function alternatif()
    {
        return $this->hasMany(Alternatif::class);
    }

    // Atau kalau kamu pakai nama plural
    public function alternatifs()
    {
        return $this->hasMany(Alternatif::class);
    }

    public function filler() // atau filledBy
    {
        return $this->belongsTo(User::class, 'filled_by_user_id');
    }

}
