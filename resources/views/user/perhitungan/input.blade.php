@extends('layouts.user') {{-- Pastikan ini layout user yang benar --}}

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
        <div class="alert alert-danger">
            <h5 class="alert-heading"><i class="bi bi-exclamation-triangle-fill"></i> Terjadi Kesalahan Validasi!</h5>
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
                        @forelse($perhitungans as $perhitungan) {{-- Asumsi $perhitungans dikirim dari controller inputList --}}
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
            {{-- Form TIDAK lagi memerlukan enctype="multipart/form-data" karena file CSV diproses client-side --}}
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
                            {{-- Input file ini HANYA untuk dibaca JavaScript. Tidak perlu atribut 'name' untuk submit ke server --}}
                            <input
                                class="form-control csv-file-input" {{-- Class ini penting untuk JavaScript --}}
                                type="file"
                                id="csvFile{{ $perhitungan->id }}" {{-- ID unik per perhitungan --}}
                                accept=".csv"
                                data-perhitungan-id="{{ $perhitungan->id }}" {{-- Untuk target tabel yang benar --}}
                            >
                            <div class="form-text">
                                Format CSV: Kolom pertama "Alternatif", diikuti kolom untuk setiap kriteria.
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
                                        <th style="width: 25%;">Nama Alternatif</th>
                                        @foreach($perhitungan->kriteria as $kriteria_item)
                                            <th>{{ $kriteria_item->nama }}</th>
                                        @endforeach
                                        <th style="width: 5%;">Aksi</th>
                                    </tr>
                                </thead>
                                {{-- Tabel ini akan diisi oleh JavaScript dari CSV atau input manual --}}
                                <tbody id="alternatifContainer{{ $perhitungan->id }}">
                                    {{-- Baris akan ditambahkan oleh JavaScript --}}
                                </tbody>
                            </table>
                        </div>
                        <button
                            type="button"
                            class="btn btn-sm btn-outline-secondary mt-2"
                            {{-- Mengirim data kriteria sebagai JSON untuk digunakan oleh JavaScript --}}
                            onclick="tambahAlternatifManual({{ $perhitungan->id }}, {{ $perhitungan->kriteria->toJson() }})"
                        >
                            <i class="bi bi-plus-circle"></i> Tambah Alternatif Manual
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
    console.log("DEBUG: Skrip blade user/perhitungan/input.blade.php berhasil dimuat."); 

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.csv-file-input').forEach(input => {
            input.addEventListener('change', handleCsvUpload);
        });
    });

    function handleCsvUpload(event) {
        console.log("CSV_DEBUG: Proses upload CSV dimulai...");
        const input = event.target;
        const file = input.files[0];
        if (!file) {
            console.log("CSV_DEBUG: Tidak ada file dipilih.");
            return;
        }

        const perhitunganId = input.dataset.perhitunganId;
        const container = document.getElementById(`alternatifContainer${perhitunganId}`);
        const reader = new FileReader();

        reader.onload = function(e) {
            console.log("CSV_DEBUG: File berhasil dibaca oleh FileReader.");
            const text = e.target.result;
            // console.log("CSV_DEBUG: Isi teks mentah dari CSV:\n", text); // Aktifkan jika perlu debug isi CSV

            // Split baris dengan regex yang lebih robust untuk berbagai jenis newline
            const rows = text.split(/\r\n|\r|\n/).filter(row => row.trim() !== '');
            // console.log("CSV_DEBUG: Jumlah baris setelah filter & trim:", rows.length, "Isi rows:", rows);

            container.innerHTML = ''; // Kosongkan tabel manual sebelum diisi dari CSV baru

            if (rows.length < 2) { // Minimal 1 baris header + 1 baris data
                console.error("CSV_DEBUG: File CSV tidak valid atau kosong setelah header.");
                alert("Format CSV tidak valid. Pastikan ada header dan minimal satu baris data.");
                input.value = ''; // Reset input file
                return;
            }

            const csvHeadersOriginal = rows.shift().trim().split(',').map(h => h.trim()); // Header dari CSV
            console.log("CSV_DEBUG: Header dari file CSV:", csvHeadersOriginal);

            // Ambil data kriteria sistem dari tombol 'Tambah Alternatif Manual'
            const kriteriaButton = document.querySelector(`button[onclick^="tambahAlternatifManual(${perhitunganId},"]`);
            if (!kriteriaButton) {
                console.error("CSV_DEBUG: Tombol kriteria tidak ditemukan, tidak bisa mendapatkan data kriteria sistem.");
                alert("Kesalahan internal: Data kriteria sistem tidak ditemukan.");
                input.value = ''; // Reset input file
                return;
            }
            // Ekstrak argumen kedua (kriteria) dari onclick attribute
            const kriteriaSistemJson = kriteriaButton.getAttribute('onclick').match(/tambahAlternatifManual\(\s*\d+\s*,\s*(\[.*\])\s*\)/)[1];
            const kriteriaSistem = JSON.parse(kriteriaSistemJson); // Ini adalah array objek kriteria dari sistem
            console.log("CSV_DEBUG: Kriteria dari sistem:", kriteriaSistem.map(k => k.nama));
            
            // Membangun pemetaan dari nama header CSV (lowercase) ke objek kriteria sistem
            // Ini untuk mencocokkan kolom CSV dengan kriteria yang benar, meskipun urutannya berbeda
            // atau ada perbedaan huruf besar/kecil.
            let csvHeaderToKriteriaSystemMap = {}; // { 'namaHeaderCsvLower': kriteriaSistemObj, ... }
            csvHeadersOriginal.slice(1).forEach(csvHeaderName => { // Abaikan header "Alternatif"
                let matchedKriteria = kriteriaSistem.find(kSistem => 
                    kSistem.nama.toLowerCase().trim() === csvHeaderName.toLowerCase().trim()
                );
                if (matchedKriteria) {
                    csvHeaderToKriteriaSystemMap[csvHeaderName.toLowerCase().trim()] = matchedKriteria;
                } else {
                    console.warn(`CSV_DEBUG: Header CSV "${csvHeaderName}" tidak cocok dengan kriteria sistem manapun.`);
                }
            });

            let barisDataYangValid = 0;
            rows.forEach((row, rowIndex) => {
                const valuesOriginal = row.trim().split(',').map(v => v.trim());
                // console.log(`CSV_DEBUG: Memproses baris data ke-${rowIndex + 1} (mentah):`, valuesOriginal);
                
                const alternatifName = valuesOriginal.shift(); // Ambil kolom pertama sebagai nama

                if (alternatifName) {
                    barisDataYangValid++;
                    const kriteriaValuesUntukAlternatif = {}; // Formatnya: { 'NamaKriteriaSistem1': 'nilaiCsv1', ... }

                    // Iterasi berdasarkan header CSV yang sudah dipetakan
                    csvHeadersOriginal.slice(1).forEach((csvHeaderName, index) => {
                        const csvHeaderNameLower = csvHeaderName.toLowerCase().trim();
                        const kriteriaSistemObj = csvHeaderToKriteriaSystemMap[csvHeaderNameLower];
                        
                        if (kriteriaSistemObj && valuesOriginal[index] !== undefined) {
                            // Gunakan nama kriteria dari sistem sebagai key
                            // Ini penting agar di fungsi tambahAlternatif bisa dicocokkan dengan kSistem.nama
                            kriteriaValuesUntukAlternatif[kriteriaSistemObj.nama] = valuesOriginal[index];
                        }
                    });
                    
                    // Panggil tambahAlternatif dengan kriteriaSistem (yang memiliki ID)
                    // dan kriteriaValuesUntukAlternatif (yang key-nya adalah NAMA kriteria sistem)
                    tambahAlternatif(perhitunganId, kriteriaSistem, alternatifName, kriteriaValuesUntukAlternatif);
                } else {
                    console.warn(`CSV_DEBUG: Nama alternatif kosong pada baris data CSV ke-${rowIndex + 1}`);
                }
            });
            console.log("CSV_DEBUG: Jumlah baris data dari CSV yang valid dan diproses untuk tambahAlternatif:", barisDataYangValid);
            console.log("CSV_DEBUG: Proses pengisian tabel dari CSV selesai.");
            input.value = ''; // Reset input file setelah diproses agar bisa upload file yang sama lagi jika perlu
        };

        reader.onerror = function() {
            console.error("CSV_DEBUG: Error saat membaca file!", reader.error);
            alert("Terjadi error saat membaca file CSV.");
            input.value = ''; // Reset input file
        };
        reader.readAsText(file);
    }

    // Fungsi ini dipanggil oleh tombol "+ Tambah Alternatif Manual"
    function tambahAlternatifManual(perhitunganId, kriteriaSistem) {
        // kriteriaSistem di sini adalah array objek kriteria yang sudah di-pass dari Blade
        tambahAlternatif(perhitunganId, kriteriaSistem, '', {}); // Tidak ada kriteriaValues atau csvHeaders dari CSV
    }

    // Fungsi utama untuk menambahkan baris ke tabel HTML
    function tambahAlternatif(perhitunganId, kriteriaDataDariSistem, alternatifName = '', nilaiKriteriaDariCsv = {}) {
        // kriteriaDataDariSistem: array objek kriteria dari sistem, contoh: [{id:1, nama:'K1', bobot:5}, {id:2, nama:'K2', bobot:3}]
        // alternatifName: nama alternatif dari CSV atau string kosong jika manual
        // nilaiKriteriaDariCsv: objek { 'NamaKriteriaSistem1': 'nilaiCsv1', 'NamaKriteriaSistem2': 'nilaiCsv2' }
        
        const container = document.getElementById(`alternatifContainer${perhitunganId}`);
        const index = 'new-' + Date.now() + '-' + Math.random().toString(36).substr(2, 5); // Indeks unik
        const row = document.createElement('tr');
        row.classList.add('alternatif-row');

        let kriteriaInputsHtml = '';
        // Selalu loop berdasarkan kriteriaDataDariSistem untuk memastikan semua kolom kriteria sistem dibuat
        kriteriaDataDariSistem.forEach(kSistem => { 
            // Ambil nilai dari nilaiKriteriaDariCsv menggunakan kSistem.nama sebagai kunci
            const valueForThisKriteria = nilaiKriteriaDariCsv[kSistem.nama] || ''; 

            kriteriaInputsHtml += `
                <td>
                    <input
                        type="number"
                        name="alternatifs[${index}][nilai][${kSistem.id}]" {{-- Gunakan ID Kriteria Sistem --}}
                        class="form-control form-control-sm"
                        placeholder="Nilai ${kSistem.nama}"
                        value="${valueForThisKriteria}"
                        step="any"
                        required
                    >
                </td>
            `;
        });

        row.innerHTML = `
            <td>
                <input
                    type="text"
                    name="alternatifs[${index}][nama]"
                    class="form-control form-control-sm"
                    placeholder="Nama Alternatif"
                    value="${alternatifName}"
                    required
                >
            </td>
            ${kriteriaInputsHtml}
            <td>
                <button type="button" class="btn btn-sm btn-danger" onclick="hapusAlternatif(this)">
                    <i class="bi bi-trash"></i>
                </button>
            </td>
        `;
        container.appendChild(row);
    }

    function hapusAlternatif(button) {
        button.closest('.alternatif-row').remove();
    }
</script>
@endpush