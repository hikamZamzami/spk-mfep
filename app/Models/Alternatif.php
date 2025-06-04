<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Alternatif extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'perhitungan_id', 'nama', 'status_kelulusan',];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function perhitungan()
    {
        return $this->belongsTo(Perhitungan::class);
    }

    public function nilais()
    {
        return $this->hasMany(Nilai::class);
    }

    public function kriteria()
    {
        // Asumsi nama tabel pivot Anda adalah 'alternatif_kriteria'
        // dan tabel pivot ini juga menyimpan kolom 'nilai'.
        return $this->belongsToMany(Kriteria::class, 'alternatif_kriteria')
                    ->withPivot('nilai')
                    ->withTimestamps();
    }
}
