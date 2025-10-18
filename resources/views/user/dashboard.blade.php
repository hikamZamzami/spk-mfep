@extends('layouts.user')

@section('title', 'Home | Panitia')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="alert alert-primary d-flex align-items-center" role="alert">
            <i class="bi bi-person-circle fs-4 me-2"></i>
            <div>
                Selamat datang, <strong>{{ Auth::user()->name }}</strong>! Anda login sebagai <strong>Panitia</strong>.
            </div>
        </div>

        <div class="row g-4">
            <div class="col-md-6">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title">Input Perhitungan</h5>
                        <p class="card-text">Tambahkan data perhitungan baru dengan kriteria dan pembobotan sesuai kebutuhan.</p>
                        <a href="{{ route('user.perhitungan.input') }}" class="btn btn-primary">
                            <i class="bi bi-plus-circle"></i> Tambah Perhitungan
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title">Lihat Perhitungan</h5>
                        <p class="card-text">Lihat daftar perhitungan yang telah Anda inputkan sebelumnya.</p>
                        <a href="{{ route('user.perhitungan.index') }}" class="btn btn-outline-primary">
                            <i class="bi bi-table"></i> Daftar Perhitungan
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
