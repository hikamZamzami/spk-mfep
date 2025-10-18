@extends('layouts.user') {{-- Pastikan ini layout user yang benar --}}
@section('title', 'Input Perhitungan | Panitia')
@section('content')
<div class="container-fluid">
    {{-- Alert untuk pesan sukses, error dari controller, dan error validasi --}}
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
    <div class="alert alert-danger my-3">
        <h5 class="alert-heading fw-bold"><i class="bi bi-exclamation-triangle-fill"></i> Terjadi Kesalahan Validasi!</h5>
        <p>Data tidak dapat disimpan. Mohon periksa kembali isian Anda.</p>
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <h4>Daftar Perhitungan Tersedia</h4>
    <p>Berikut adalah daftar perhitungan yang telah disiapkan oleh admin dan siap untuk diisi.</p>

    <div class="card mb-4">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead class="table-dark">
                        <tr>
                            <th>Nama Perhitungan</th>
                            <th>Deskripsi</th>
                            <th class="text-center">Kuota</th>
                            <th class="text-center" width="15%">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($perhitungans as $perhitungan)
                            <tr>
                                <td>{{ $perhitungan->nama }}</td>
                                <td>{{ $perhitungan->deskripsi }}</td>
                                <td class="text-center">{{ $perhitungan->kuota }}</td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#inputModal{{ $perhitungan->id }}">
                                        <i class="bi bi-pencil-square"></i> Input Nilai
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center">Tidak ada perhitungan yang perlu diisi saat ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>


    {{-- MODAL INPUT PERHITUNGAN (Loop untuk setiap perhitungan yang belum selesai) --}}
    @foreach($perhitungans as $perhitungan)
    <div class="modal fade" id="inputModal{{ $perhitungan->id }}" tabindex="-1" aria-labelledby="inputModalLabel{{ $perhitungan->id }}" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <form action="{{ route('user.perhitungan.store', $perhitungan->id) }}" method="POST">
                @csrf
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="inputModalLabel{{ $perhitungan->id }}">Input Nilai untuk: {{ $perhitungan->nama }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        
                        <h5>1. Input Otomatis dari CSV (Akan mengisi Tabel Manual di Bawah)</h5>
                        <div class="mb-3">
                            <label for="csvFile{{ $perhitungan->id }}" class="form-label">Pilih File CSV</label>
                            <input
                                class="form-control csv-file-input"
                                type="file"
                                id="csvFile{{ $perhitungan->id }}"
                                accept=".csv"
                                data-perhitungan-id="{{ $perhitungan->id }}"
                            >
                            <div class="form-text">
                                Format CSV: Kolom pertama "Nama Santri", diikuti kolom untuk setiap kriteria.
                                Nama header kriteria di CSV **harus cocok** dengan nama kriteria sistem:
                                <strong>{{ $perhitungan->kriteria->pluck('nama')->implode(', ') }}</strong>.
                            </div>
                        </div>

                        <hr class="my-4">

                        <h5>2. Input Manual</h5>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 5%;">No.</th>
                                        <th style="width: 25%;">Nama Santri</th>
                                        @foreach($perhitungan->kriteria as $kriteria_item)
                                            <th>{{ $kriteria_item->nama }}</th>
                                        @endforeach
                                        <th style="width: 5%;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="alternatifContainer{{ $perhitungan->id }}">
                                    {{-- Baris akan ditambahkan oleh JavaScript --}}
                                </tbody>
                            </table>
                        </div>
                        <button
                            type="button"
                            class="btn btn-sm btn-outline-secondary mt-2"
                            onclick="tambahAlternatifManual({{ $perhitungan->id }}, {{ $perhitungan->kriteria->toJson() }})"
                        >
                            <i class="bi bi-plus-circle"></i> Tambah
                        </button>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan & Proses Nilai</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    @endforeach
</div>
@endsection

@push('scripts')
<script>
    function renumberAlternatifRows(container) {
        if (!container) return;
        const rows = container.querySelectorAll('.alternatif-row');
        rows.forEach((row, index) => {
            const numberElement = row.querySelector('.alternatif-number');
            if (numberElement) {
                numberElement.textContent = index + 1;
            }
        });
    }

    function handleCsvUpload(event) {
        const input = event.target;
        const file = input.files[0];
        if (!file) return;

        const perhitunganId = input.dataset.perhitunganId;
        const container = document.getElementById(`alternatifContainer${perhitunganId}`);
        const reader = new FileReader();

        reader.onload = function(e) {
            container.innerHTML = '';
            const text = e.target.result;
            const rows = text.split(/\r\n|\r|\n/).filter(row => row.trim() !== '');

            if (rows.length < 2) {
                alert("Format CSV tidak valid. Pastikan ada header dan minimal satu baris data.");
                input.value = '';
                return;
            }

            const csvHeaders = rows.shift().trim().split(',').map(h => h.trim());
            const kriteriaButton = document.querySelector(`button[onclick^="tambahAlternatifManual(${perhitunganId},"]`);
            if (!kriteriaButton) {
                alert("Kesalahan internal: Data kriteria sistem tidak ditemukan.");
                input.value = '';
                return;
            }
            const kriteriaSistemJson = kriteriaButton.getAttribute('onclick').match(/tambahAlternatifManual\(\s*\d+\s*,\s*(\[.*\])\s*\)/)[1];
            const kriteriaSistem = JSON.parse(kriteriaSistemJson);
            
            let headerMap = {};
            csvHeaders.slice(1).forEach(csvHeaderName => {
                let matchedKriteria = kriteriaSistem.find(kSistem => kSistem.nama.toLowerCase().trim() === csvHeaderName.toLowerCase().trim());
                if (matchedKriteria) {
                    headerMap[csvHeaderName.toLowerCase().trim()] = matchedKriteria;
                }
            });

            rows.forEach((row) => {
                const values = row.trim().split(',').map(v => v.trim());
                const alternatifName = values.shift();
                if (alternatifName) {
                    const kriteriaValues = {};
                    csvHeaders.slice(1).forEach((header, index) => {
                        const kriteriaObj = headerMap[header.toLowerCase().trim()];
                        if (kriteriaObj && values[index] !== undefined) {
                            kriteriaValues[kriteriaObj.nama] = values[index];
                        }
                    });
                    tambahAlternatif(perhitunganId, kriteriaSistem, alternatifName, kriteriaValues, false);
                }
            });

            renumberAlternatifRows(container);
            input.value = '';
        };
        reader.readAsText(file);
    }

    function tambahAlternatifManual(perhitunganId, kriteriaSistem) {
        tambahAlternatif(perhitunganId, kriteriaSistem, '', {}, true);
    }

    function tambahAlternatif(perhitunganId, kriteriaDataDariSistem, alternatifName = '', nilaiKriteriaDariCsv = {}, renumber = true) {
        const container = document.getElementById(`alternatifContainer${perhitunganId}`);
        const index = 'new-' + Date.now() + '-' + Math.random().toString(36).substr(2, 5);
        const row = document.createElement('tr');
        row.classList.add('alternatif-row');

        let kriteriaInputsHtml = '';
        kriteriaDataDariSistem.forEach(kSistem => { 
            const valueForThisKriteria = nilaiKriteriaDariCsv[kSistem.nama] || ''; 
            kriteriaInputsHtml += `
                <td>
                    <input type="number" name="alternatifs[${index}][nilai][${kSistem.id}]" class="form-control form-control-sm"
                           placeholder="Nilai ${kSistem.nama}" value="${valueForThisKriteria}" step="any" required>
                </td>
            `;
        });

        row.innerHTML = `
            <td class="text-center align-middle">
                <span class="alternatif-number fw-bold"></span>
            </td>
            <td>
                <input type="text" name="alternatifs[${index}][nama]" class="form-control form-control-sm"
                       placeholder="Nama Santri" value="${alternatifName}" required>
            </td>
            ${kriteriaInputsHtml}
            <td>
                <button type="button" class="btn btn-sm btn-danger" onclick="hapusAlternatif(this)">
                    <i class="bi bi-trash"></i>
                </button>
            </td>
        `;
        container.appendChild(row);

        if (renumber) {
            renumberAlternatifRows(container);
        }
    }

    function hapusAlternatif(button) {
        const container = button.closest('tbody');
        button.closest('.alternatif-row').remove();
        renumberAlternatifRows(container);
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.csv-file-input').forEach(input => {
            input.addEventListener('change', handleCsvUpload);
        });
    });
</script>
@endpush