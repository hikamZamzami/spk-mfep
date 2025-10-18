@extends('layouts.user') {{-- Pastikan ini layout user Anda --}}

@section('title', 'Lihat Hasil Perhitungan')

@section('content')
<div class="container-fluid">
    <h4>Daftar Hasil Perhitungan</h4>
    <p>Berikut adalah daftar perhitungan yang telah selesai diisi dan siap untuk dilihat hasilnya.</p>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead class="table-dark">
                        <tr>
                            <th>Nama Perhitungan</th>
                            <th>Deskripsi</th>
                            <th class="text-center">Kuota</th>
                            <th>Waktu Selesai</th>
                            <th class="text-center" width="20%">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($perhitungans as $perhitungan)
                            <tr>
                                <td>{{ $perhitungan->nama }}</td>
                                <td>{{ $perhitungan->deskripsi }}</td>
                                <td class="text-center">{{ $perhitungan->kuota }}</td>
                                <td>{{ $perhitungan->updated_at->setTimezone('Asia/Jakarta')->locale('id_ID')->isoFormat('D MMM YYYY, HH:mm') }}</td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-info btn-sm" data-bs-toggle="modal" data-bs-target="#hasilModal{{ $perhitungan->id }}">
                                        <i class="bi bi-eye"></i> Lihat Detail
                                    </button>
                                    <a href="{{ route('user.perhitungan.cetak', $perhitungan->id) }}" class="btn btn-secondary btn-sm" target="_blank">
                                        <i class="bi bi-printer"></i> Cetak
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center">Belum ada hasil perhitungan yang selesai diproses.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- MODAL UNTUK MENAMPILKAN DETAIL HASIL --}}
    @foreach($perhitungans as $perhitungan)
    <div class="modal fade" id="hasilModal{{ $perhitungan->id }}" tabindex="-1" aria-labelledby="hasilModalLabel{{ $perhitungan->id }}" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="hasilModalLabel{{ $perhitungan->id }}">Hasil Perhitungan {{ $perhitungan->nama }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    @php
                        // Ambil data detail yang sudah disiapkan oleh controller
                        $hasilData = $detailsPerhitungan[$perhitungan->id] ?? null;
                    @endphp

                    {{-- ========================================================== --}}
                    {{-- PERBAIKAN UTAMA: Mengirim satu variabel '$hasilData'       --}}
                    {{-- ke partial view _show_content.blade.php                   --}}
                    {{-- ========================================================== --}}
                    @if($hasilData)
                        @include('user.perhitungan._show_content', ['hasilData' => $hasilData])
                    @else
                        <div class="alert alert-danger text-center">
                            Tidak dapat memuat data detail untuk perhitungan ini.
                        </div>
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
    @endforeach
</div>
@endsection