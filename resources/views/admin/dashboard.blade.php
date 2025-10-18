@extends('layouts.admin')

@section('title', 'Home | Admin')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card shadow">
            <div class="card-header bg-dark text-white">
                <h4 class="mb-0">Dashboard Admin</h4>
            </div>
            <div class="card-body">
                <p>Selamat datang, <strong>{{ Auth::user()->name }}</strong>! Anda login sebagai <strong>Admin</strong>.</p>

                <div class="row mt-4">
                    <div class="col-md-4">
                        <div class="card border-dark">
                            <div class="card-body text-center">
                                <i class="bi bi-people-fill display-4 text-dark"></i>
                                <h5 class="mt-2">Kelola Pengguna</h5>
                                <a href="{{ url('/admin/users') }}" class="btn btn-outline-dark mt-2">Lihat</a>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card border-dark">
                            <div class="card-body text-center">
                                <i class="bi bi-calculator-fill display-4 text-dark"></i>
                                <h5 class="mt-2">Perhitungan</h5>
                                <a href="{{ url('/admin/perhitungan') }}" class="btn btn-outline-dark mt-2">Lihat</a>
                            </div>
                        </div>
                    </div>

                    {{-- Tambahkan card lainnya jika perlu --}}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
