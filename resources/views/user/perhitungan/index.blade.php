@extends('layouts.user') {{-- Pastikan ini adalah layout user Anda --}}

@section('content')
<div class="container-fluid">
    <h4>Daftar Hasil Perhitungan (Metode MFEP)</h4>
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
                            <th>Diisi Oleh</th>
                            <th>Waktu Diisi</th>
                            <th width="22%" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($perhitungans as $item) {{-- Mengganti $perhitungan menjadi $item untuk loop ini --}}
                            <tr>
                                <td>{{ $item->nama }}</td>
                                <td>{{ $item->deskripsi }}</td>
                                <td class="text-center">{{ $item->kuota }}</td>
                                <td>{{ $item->filler->name ?? 'N/A' }}</td> {{-- Tampilkan nama user --}}
                                <td>{{ $item->updated_at->format('d M Y, H:i') }}</td> {{-- Tampilkan waktu update --}}
                                <td class="text-center">
                                    <button type="button" class="btn btn-info btn-sm" data-bs-toggle="modal" data-bs-target="#modalLihatHasil{{ $item->id }}">
                                        <i class="bi bi-eye"></i> Lihat Detail
                                    </button>
                                    <a href="{{ route('user.perhitungan.cetak', $item->id) }}" class="btn btn-danger btn-sm" target="_blank">
                                        <i class="bi bi-printer"></i> Cetak PDF
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center">Belum ada data perhitungan yang selesai diisi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @foreach($perhitungans as $item_modal) {{-- Loop lagi khusus untuk modal dengan nama variabel berbeda --}}
        <div class="modal fade" id="modalLihatHasil{{ $item_modal->id }}" tabindex="-1" aria-labelledby="modalLihatHasilLabel{{ $item_modal->id }}" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-scrollable"> {{-- modal-xl untuk lebih lebar --}}
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalLihatHasilLabel{{ $item_modal->id }}">Detail Hasil Perhitungan: {{ $item_modal->nama }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        @php
                            // Ambil data detail yang sudah disiapkan oleh controller index
                            $detailData = $detailsPerhitungan[$item_modal->id] ?? null;
                        @endphp

                        @if($detailData && $detailData['perhitungan'])
                            {{-- Include konten dari view partial --}}
                            @include('user.perhitungan._show_content', [
                                'perhitungan_modal' => $detailData['perhitungan'],
                                'matriks_modal' => $detailData['matriksTernormalisasi'], // Sesuai nama dari getPerhitunganDetails
                                'hasil_modal' => $detailData['hasilAkhir']             // Sesuai nama dari getPerhitunganDetails
                            ])
                        @else
                            <p class="text-center text-danger">Data detail tidak dapat dimuat atau perhitungan belum diproses.</p>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <a href="{{ route('user.perhitungan.cetak', $item_modal->id) }}" class="btn btn-success" target="_blank">
                            <i class="bi bi-printer"></i> Cetak PDF Ini
                        </a>
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection
