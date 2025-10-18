@php
    $perhitungan = $hasilData['perhitungan'] ?? null;
    $matriks = $hasilData['matriksTernormalisasi'] ?? [];
    $lolos = $hasilData['hasil']['lolos'] ?? [];
    $tidakLolos = $hasilData['hasil']['tidakLolos'] ?? [];
    $gugur = $hasilData['hasil']['gugur'] ?? [];
    $kriteriaList = $perhitungan ? $perhitungan->kriteria->sortBy('id') : collect();
@endphp

@if (!$perhitungan || !$perhitungan->is_completed)
    <div class="alert alert-warning text-center">Perhitungan ini belum selesai diproses atau data tidak valid.</div>
@else
    {{-- INFORMASI UMUM --}}
    <p><strong>Deskripsi:</strong> {{ $perhitungan->deskripsi }}</p>
    <p><strong>Diisi Oleh:</strong> {{ $perhitungan->filler->name ?? '-' }} pada {{ $perhitungan->updated_at->setTimezone('Asia/Jakarta')->locale('id_ID')->isoFormat('D MMMM YYYY, HH:mm') }} WIB</p>
    <hr>

    {{-- TAHAP 1: DATA MENTAH --}}
    <h5 class="mt-4">1. Data Awal (Nilai Mentah)</h5>
    <div class="table-responsive">
        <table class="table table-bordered table-sm text-center">
            <thead class="table-light">
                <tr>
                    <th class="align-middle" style="width: 5%;">No.</th>
                    <th class="align-middle text-start">Nama Santri</th>
                    @foreach($kriteriaList as $kriteria)
                        <th>{{ $kriteria->nama }} <br><small class="text-muted">(Bobot: {{ $kriteria->bobot }})</small></th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($perhitungan->alternatif as $index => $alternatif)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td class="text-start"><strong>{{ $alternatif->nama }}</strong></td>
                    @foreach($kriteriaList as $kriteria)
                        <td>{{ $alternatif->kriteria->find($kriteria->id)->pivot->nilai ?? '-' }}</td>
                    @endforeach
                </tr>
                @empty
                <tr>
                    <td colspan="{{ $kriteriaList->count() + 2 }}" class="text-center">Tidak ada data santri.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- TAHAP 2: MATRIKS EVALUASI FAKTOR --}}
    <h5 class="mt-4">2. Matriks Evaluasi Faktor <br><small class="fw-normal">(Nilai Mentah &times; Bobot Ternormalisasi)</small></h5>
    <div class="table-responsive">
        <table class="table table-bordered table-sm text-center">
            <thead class="table-light">
                <tr>
                    <th class="align-middle" style="width: 5%;">No.</th>
                    <th class="align-middle text-start">Nama Santri</th>
                    @foreach($kriteriaList as $kriteria)
                        <th>{{ $kriteria->nama }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @php $matrixCounter = 1; @endphp
                @foreach($perhitungan->alternatif as $alternatif)
                    @if($alternatif->status_kelulusan != 'Gugur')
                        <tr>
                            <td>{{ $matrixCounter++ }}</td>
                            <td class="text-start"><strong>{{ $alternatif->nama }}</strong></td>
                            @foreach($kriteriaList as $kriteria)
                                <td>{{ number_format($matriks[$alternatif->id][$kriteria->id] ?? 0, 4) }}</td>
                            @endforeach
                        </tr>
                    @endif
                @endforeach
            </tbody>
        </table>
        <small class="text-muted">*Hanya santri yang tidak gugur yang masuk dalam proses matriks ini.</small>
    </div>

    {{-- TAHAP 3: HASIL AKHIR --}}
    <h5 class="mt-4">3. Hasil Akhir dan Status Kelulusan</h5>
    
    {{-- Sub-bagian Lolos --}}
    <div class="mb-4">
        <h6 class="text-success fw-bold"><i class="bi bi-check-circle-fill"></i> Santri Lolos Seleksi (Kuota: {{ $perhitungan->kuota }})</h6>
        @if(empty($lolos))
            <p class="text-muted">Tidak ada santri yang lolos.</p>
        @else
            <div class="table-responsive">
                <table class="table table-sm table-hover">
                    <thead class="table-light">
                        <tr class="text-center">
                            <th>Peringkat</th>
                            <th class="text-start">Nama Santri</th>
                            <th>Nilai Akhir</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($lolos as $index => $santri)
                        <tr class="table-success">
                            <td class="text-center fw-bold">{{ $index + 1 }}</td>
                            <td class="text-start">{{ $santri['nama'] }}</td>
                            <td class="text-center fw-bold">{{ number_format($santri['nilai_total'], 4) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if(count($lolos) > $perhitungan->kuota)
                <div class="alert alert-light border-info mt-2" role="alert">
                    <small>
                        <i class="bi bi-info-circle-fill text-info"></i>
                        <strong>Catatan:</strong> Jumlah santri yang lolos ({{ count($lolos) }}) melebihi kuota ({{ $perhitungan->kuota }}). Hal ini terjadi karena terdapat santri dengan nilai yang sama persis pada peringkat terakhir, sehingga semua yang memiliki nilai sama tersebut diloloskan.
                    </small>
                </div>
            @endif
        @endif
    </div>
    
    {{-- Sub-bagian Tidak Lolos --}}
    <div class="mb-4">
        <h6 class="text-warning fw-bold"><i class="bi bi-x-circle-fill"></i> Santri Tidak Lolos (Di Luar Kuota)</h6>
        @if(empty($tidakLolos))
             <p class="text-muted">Tidak ada santri dalam kategori ini.</p>
        @else
             <div class="table-responsive">
                <table class="table table-sm table-hover">
                     <thead class="table-light">
                        <tr class="text-center">
                            <th>Peringkat</th>
                            <th class="text-start">Nama Santri</th>
                            <th>Nilai Akhir</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($tidakLolos as $index => $santri)
                        <tr>
                            <td class="text-center">{{ count($lolos) + $index + 1 }}</td>
                            <td class="text-start">{{ $santri['nama'] }}</td>
                            <td class="text-center">{{ number_format($santri['nilai_total'], 4) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Sub-bagian Gugur --}}
    <div>
        <h6 class="text-danger fw-bold"><i class="bi bi-exclamation-triangle-fill"></i> Santri Gugur (Tidak Memenuhi Passing Grade)</h6>
        @if(empty($gugur))
            <p class="text-muted">Tidak ada santri yang gugur.</p>
        @else
            <div class="table-responsive">
                <table class="table table-sm table-bordered">
                     <thead class="table-light text-center">
                        <tr>
                            <th class="align-middle" style="width: 5%;">No.</th>
                            <th class="align-middle text-start">Nama Santri</th>
                            @foreach ($kriteriaList as $kriteria)
                                <th class="align-middle">{{ $kriteria->nama }} <br><small class="text-muted">(PG: {{ $kriteria->passing_grade }})</small></th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($gugur as $index => $santri)
                            <tr>
                                <td class="text-center">{{ $index + 1 }}</td>
                                <td class="text-start">{{ $santri['nama'] }}</td>
                                @foreach ($kriteriaList as $kriteria)
                                    @php
                                        $nilai = $santri['nilai_mentah'][$kriteria->id] ?? 0;
                                        $isGagal = $nilai < $kriteria->passing_grade;
                                    @endphp
                                    <td class="text-center {{ $isGagal ? 'text-danger fw-bold table-danger' : '' }}" title="{{ $isGagal ? 'Nilai di bawah Passing Grade' : '' }}">
                                        {{ $nilai }}
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endif