@extends('layouts.admin')

@section('title', 'Perhitungan | Admin')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4>Daftar Perhitungan (Admin Panel)</h4>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambahPerhitungan">
            <i class="bi bi-plus-circle"></i> Tambah Perhitungan
        </button>
    </div>

    {{-- Alert Messages --}}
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
    @if ($errors->any())
    <div class="alert alert-danger">
        <h5 class="alert-heading">Terjadi Kesalahan Validasi!</h5>
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead class="table-dark">
                        <tr>
                            <th>Nama</th>
                            <th>Deskripsi</th>
                            <th class="text-center">Kuota</th>
                            <th class="text-center">Status</th>
                            <th>Diisi Oleh</th>
                            <th>Waktu Diisi</th>
                            <th width="26%" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($perhitungans as $perhitungan_item_row)
                        <tr>
                            <td>{{ $perhitungan_item_row->nama }}</td>
                            <td>{{ $perhitungan_item_row->deskripsi }}</td>
                            <td class="text-center">{{ $perhitungan_item_row->kuota }}</td>
                            <td class="text-center">
                                @if($perhitungan_item_row->is_completed)
                                    <span class="badge bg-success">Terisi</span>
                                @else
                                    <span class="badge bg-warning text-dark">Belum Terisi</span>
                                @endif
                            </td>
                            <td>{{ $perhitungan_item_row->filler->name ?? '-' }}</td>
                            <td>
                                @if($perhitungan_item_row->is_completed && $perhitungan_item_row->updated_at)
                                    {{ $perhitungan_item_row->updated_at->setTimezone('Asia/Jakarta')->locale('id_ID')->isoFormat('D MMM YY, HH:mm') }}
                                @else
                                    -
                                @endif
                            </td>
                            <td class="text-center">
                                @if(!$perhitungan_item_row->is_completed)
                                    <button type="button" class="btn btn-warning btn-sm mb-1" data-bs-toggle="modal" data-bs-target="#editModal{{ $perhitungan_item_row->id }}">
                                        <i class="bi bi-pencil"></i> Edit
                                    </button>
                                @endif
                            
                                @if($perhitungan_item_row->is_completed)
                                    <button type="button" class="btn btn-info btn-sm mb-1" data-bs-toggle="modal" data-bs-target="#modalLihatHasilAdmin{{ $perhitungan_item_row->id }}">
                                        <i class="bi bi-eye"></i> Lihat Hasil
                                    </button>
                                    <a href="{{ route('admin.perhitungan.cetakHasil', $perhitungan_item_row->id) }}" class="btn btn-secondary btn-sm mb-1" target="_blank" title="Cetak Hasil PDF">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                @endif
                                
                                <button type="button" class="btn btn-danger btn-sm mb-1" data-bs-toggle="modal" data-bs-target="#deleteModal{{ $perhitungan_item_row->id }}" title="Hapus Perhitungan">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center">Belum ada data perhitungan yang dibuat.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- MODAL TAMBAH PERHITUNGAN --}}
    <div class="modal fade" id="modalTambahPerhitungan" tabindex="-1" aria-labelledby="modalTambahPerhitunganLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <form method="POST" action="{{ route('admin.perhitungan.store') }}">
                @csrf
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalTambahPerhitunganLabel">Tambah Perhitungan Baru</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="namaTambah" class="form-label">Nama Perhitungan <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="nama" id="namaTambah" value="{{ old('nama') }}" required>
                        </div>
                        <div class="mb-3">
                            <label for="deskripsiTambah" class="form-label">Deskripsi <span class="text-danger">*</span></label>
                            <textarea class="form-control" name="deskripsi" id="deskripsiTambah" rows="3" required>{{ old('deskripsi') }}</textarea>
                        </div>
                        <div class="mb-3">
                            <label for="kuotaTambah" class="form-label">Jumlah Kuota <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" name="kuota" id="kuotaTambah" value="{{ old('kuota', 1) }}" min="1" required>
                        </div>
                        <hr>
                        <h6>Kriteria <span class="text-danger">*</span></h6>
                        <div id="kriteriaContainerTambahAdmin">
                            <div class="row mb-2 kriteria-row align-items-center">
                                <div class="col-auto">
                                    <span class="kriteria-number fw-bold"></span>
                                </div>
                                <div class="col">
                                    <input type="text" name="kriteria[0][nama]" class="form-control form-control-sm" placeholder="Nama Kriteria" required>
                                </div>
                                <div class="col-md-2">
                                    <input type="number" name="kriteria[0][bobot]" class="form-control form-control-sm" placeholder="Bobot" required min="1" max="10">
                                </div>
                                <div class="col-md-3">
                                    <input type="number" name="kriteria[0][passing_grade]" class="form-control form-control-sm" placeholder="Passing Grade (0-100)" required min="0" max="100">
                                </div>
                                <div class="col-auto">
                                    <button type="button" class="btn btn-sm btn-danger" 
                                            onclick="hapusBarisKriteria(this, true)" 
                                            disabled title="Minimal harus ada satu kriteria">×</button>
                                </div>
                            </div>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-secondary mt-2" id="tombolTambahKriteriaDiModalTambah">
                            <i class="bi bi-plus-circle"></i> Tambah Kriteria
                        </button>
                        <div class="form-text">Passing grade wajib diisi (0-100). Masukkan 0 jika tidak ada nilai minimum spesifik.</div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan Perhitungan</button>
                    </div>
                </div>
            </form>
        </div>
    </div>


    {{-- Loop untuk Modal Edit, Hapus, dan Lihat Hasil per baris data --}}
    @foreach($perhitungans as $perhitungan)
        
        {{-- Modal Edit --}}
        <div class="modal fade" id="editModal{{ $perhitungan->id }}" tabindex="-1" aria-labelledby="editModalLabel{{ $perhitungan->id }}" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <form action="{{ route('admin.perhitungan.update', $perhitungan->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="editModalLabel{{ $perhitungan->id }}">Edit Perhitungan: {{ $perhitungan->nama }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label">Nama Perhitungan</label>
                                <input type="text" name="nama" class="form-control" value="{{ old('nama', $perhitungan->nama) }}" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Deskripsi</label>
                                <textarea name="deskripsi" class="form-control" rows="3" required>{{ old('deskripsi', $perhitungan->deskripsi) }}</textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Jumlah Kuota</label>
                                <input type="number" name="kuota" class="form-control" value="{{ old('kuota', $perhitungan->kuota) }}" min="1" required>
                            </div>
                            <hr>
                            <h6>Edit Kriteria</h6>
                            <div id="kriteriaContainerEdit{{ $perhitungan->id }}">
                                @foreach($perhitungan->kriteria as $kriteria_item_edit)
                                <div class="row mb-2 kriteria-row align-items-center">
                                    <div class="col-auto">
                                        <span class="kriteria-number fw-bold"></span>
                                    </div>
                                    <input type="hidden" name="kriterias[{{ $kriteria_item_edit->id }}][id]" value="{{ $kriteria_item_edit->id }}">
                                    <div class="col">
                                        <input type="text" name="kriterias[{{ $kriteria_item_edit->id }}][nama]" value="{{ old('kriterias.'.$kriteria_item_edit->id.'.nama', $kriteria_item_edit->nama) }}" class="form-control form-control-sm" placeholder="Nama Kriteria" required>
                                    </div>
                                    <div class="col-md-2">
                                        <input type="number" name="kriterias[{{ $kriteria_item_edit->id }}][bobot]" value="{{ old('kriterias.'.$kriteria_item_edit->id.'.bobot', $kriteria_item_edit->bobot) }}" min="1" max="10" class="form-control form-control-sm" placeholder="Bobot" required>
                                    </div>
                                    <div class="col-md-3">
                                        <input type="number" name="kriterias[{{ $kriteria_item_edit->id }}][passing_grade]" value="{{ old('kriterias.'.$kriteria_item_edit->id.'.passing_grade', $kriteria_item_edit->passing_grade) }}" min="0" max="100" class="form-control form-control-sm" placeholder="Passing Grade (0-100)" required>
                                    </div>
                                    <div class="col-auto">
                                        <button type="button" class="btn btn-sm btn-danger" onclick="hapusBarisKriteria(this, false, {{ $kriteria_item_edit->id }})">×</button>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                            
                            <button type="button" class="btn btn-sm btn-outline-secondary mt-2" onclick="tambahBarisKriteria('kriteriaContainerEdit{{ $perhitungan->id }}', false)">
                                <i class="bi bi-plus-circle"></i> Tambah Kriteria Baru
                            </button>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                            <button class="btn btn-primary" type="submit">Simpan Perubahan</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Hapus --}}
        <div class="modal fade" id="deleteModal{{ $perhitungan->id }}" tabindex="-1" aria-labelledby="deleteModalLabel{{ $perhitungan->id }}" aria-hidden="true">
             <div class="modal-dialog">
                <form action="{{ route('admin.perhitungan.destroy', $perhitungan->id) }}" method="POST">
                    @csrf
                    @method('DELETE')
                    <div class="modal-content">
                        <div class="modal-header"><h5 class="modal-title" id="deleteModalLabel{{ $perhitungan->id }}">Konfirmasi Hapus</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                        <div class="modal-body">
                            <p>Yakin hapus perhitungan <strong>{{ $perhitungan->nama }}</strong>?</p>
                            @if($perhitungan->is_completed)<p class="text-danger fw-bold"><i class="bi bi-exclamation-triangle-fill"></i> PERHATIAN: Perhitungan ini sudah terisi oleh panitia!</p>@endif
                        </div>
                        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-danger">Ya, Hapus</button></div>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Lihat Hasil Admin --}}
        @if($perhitungan->is_completed)
            <div class="modal fade" id="modalLihatHasilAdmin{{ $perhitungan->id }}" tabindex="-1" aria-labelledby="modalLihatHasilAdminLabel{{ $perhitungan->id }}" aria-hidden="true">
                <div class="modal-dialog modal-xl modal-dialog-scrollable">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="modalLihatHasilAdminLabel{{ $perhitungan->id }}">Hasil Perhitungan {{ $perhitungan->nama }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            @php
                                $hasilData = $detailsPerhitunganAdmin[$perhitungan->id] ?? null;
                            @endphp

                            @if($hasilData)
                                @include('admin.perhitungan._show_hasil_content', ['hasilData' => $hasilData])
                            @else
                                <div class="alert alert-warning text-center">
                                    Data detail tidak dapat dimuat.
                                </div>
                            @endif
                        </div>
                        <div class="modal-footer">
                            <a href="{{ route('admin.perhitungan.cetakHasil', $perhitungan->id) }}" class="btn btn-success" target="_blank">
                                <i class="bi bi-printer"></i> Cetak PDF Ini
                            </a>
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    @endforeach
</div>
@endsection

@push('scripts')
<script>
    function renumberKriteriaRows(containerId) {
        const container = document.getElementById(containerId);
        if (!container) return;

        const rows = container.querySelectorAll('.kriteria-row');
        rows.forEach((row, index) => {
            const numberElement = row.querySelector('.kriteria-number');
            if (numberElement) {
                numberElement.textContent = `${index + 1}.`;
            }
        });
    }

    function checkMinKriteriaPadaModalTambah() {
        const containerTambah = document.getElementById('kriteriaContainerTambahAdmin');
        if (!containerTambah) return;
        const semuaBarisKriteria = containerTambah.querySelectorAll('.kriteria-row');
        const tombolHapusPertama = semuaBarisKriteria[0]?.querySelector('.btn-danger');
        if (tombolHapusPertama) {
            tombolHapusPertama.disabled = (semuaBarisKriteria.length === 1);
            tombolHapusPertama.title = (semuaBarisKriteria.length === 1) ? "Minimal harus ada satu kriteria" : "";
        }
    }

    function tambahBarisKriteria(containerId, isUntukModalTambah) {
        const container = document.getElementById(containerId);
        if (!container) return;
        
        const uniqueIndex = 'new-' + Date.now();
        let namaInputNama, namaInputBobot, namaInputPassingGrade;
        
        if (isUntukModalTambah) {
            namaInputNama = `kriteria[${uniqueIndex}][nama]`;
            namaInputBobot = `kriteria[${uniqueIndex}][bobot]`;
            namaInputPassingGrade = `kriteria[${uniqueIndex}][passing_grade]`;
        } else {
            namaInputNama = `kriterias_new[${uniqueIndex}][nama]`;
            namaInputBobot = `kriterias_new[${uniqueIndex}][bobot]`;
            namaInputPassingGrade = `kriterias_new[${uniqueIndex}][passing_grade]`;
        }
        
        const barisBaru = document.createElement('div');
        barisBaru.classList.add('row', 'mb-2', 'kriteria-row', 'align-items-center');
        barisBaru.innerHTML = `
            <div class="col-auto">
                <span class="kriteria-number fw-bold"></span>
            </div>
            <div class="col">
                <input type="text" name="${namaInputNama}" class="form-control form-control-sm" placeholder="Nama Kriteria" required>
            </div>
            <div class="col-md-2">
                <input type="number" name="${namaInputBobot}" class="form-control form-control-sm" placeholder="Bobot" required min="1" max="10">
            </div>
            <div class="col-md-3">
                <input type="number" name="${namaInputPassingGrade}" class="form-control form-control-sm" placeholder="Passing Grade (0-100)" required min="0" max="100">
            </div>
            <div class="col-auto">
                <button type="button" class="btn btn-sm btn-danger" onclick="hapusBarisKriteria(this, ${isUntukModalTambah})">×</button>
            </div>
        `;
        container.appendChild(barisBaru);

        renumberKriteriaRows(containerId);
        if (isUntukModalTambah) {
            checkMinKriteriaPadaModalTambah();
        }
    }

    function hapusBarisKriteria(tombol, apakahDariModalTambah = false, idKriteriaDb = null) {
        const form = tombol.closest('form');
        const container = tombol.closest('[id^="kriteriaContainer"]');

        if (idKriteriaDb && form) { 
            let inputHapus = form.querySelector(`input[name="hapus_kriteria[]"][value="${idKriteriaDb}"]`);
            if (!inputHapus) {
                inputHapus = document.createElement('input');
                inputHapus.type = 'hidden';
                inputHapus.name = 'hapus_kriteria[]';
                inputHapus.value = idKriteriaDb;
                form.appendChild(inputHapus);
            }
        }
        
        tombol.closest('.kriteria-row').remove();
        
        if (container) {
            renumberKriteriaRows(container.id);
        }

        if (apakahDariModalTambah) {
            checkMinKriteriaPadaModalTambah();
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        const tombolTambahKriteriaDiModalTambah = document.getElementById('tombolTambahKriteriaDiModalTambah');
        if (tombolTambahKriteriaDiModalTambah) {
            tombolTambahKriteriaDiModalTambah.addEventListener('click', function () {
                tambahBarisKriteria('kriteriaContainerTambahAdmin', true);
            });
            renumberKriteriaRows('kriteriaContainerTambahAdmin');
            checkMinKriteriaPadaModalTambah();
        }

        document.querySelectorAll('[id^="kriteriaContainerEdit"]').forEach(container => {
            renumberKriteriaRows(container.id);
        });
    });
</script>
@endpush