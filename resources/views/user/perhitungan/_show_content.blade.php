{{-- resources/views/user/perhitungan/_show_content.blade.php --}}
{{-- Variabel yang digunakan: $perhitungan_modal, $matriks_modal, $hasil_modal --}}

<p><strong>Deskripsi:</strong> {{ $perhitungan_modal->deskripsi }}</p>
<p><strong>Kuota Lolos: {{ $perhitungan_modal->kuota }} Alternatif Teratas</strong></p>
<p><strong>Diisi Oleh:</strong> {{ $perhitungan_modal->filler->name ?? 'N/A' }}</p>
<p><strong>Waktu Pengisian:</strong> {{ $perhitungan_modal->updated_at->format('d M Y, H:i T') }}</p>
<hr>

<h5 class="mt-3">1. Data Awal (Nilai Mentah)</h5>
<div class="table-responsive">
    <table class="table table-bordered table-sm text-center">
        <thead class="table-light">
            <tr>
                <th class="align-middle text-start">Alternatif</th>
                @foreach($perhitungan_modal->kriteria as $kriteria_item) {{-- Ganti nama variabel loop kriteria --}}
                    <th>{{ $kriteria_item->nama }} (Bobot: {{ $kriteria_item->bobot }})</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($perhitungan_modal->alternatif as $alternatif_item) {{-- Ganti nama variabel loop alternatif --}}
            <tr>
                <td class="text-start"><strong>{{ $alternatif_item->nama }}</strong></td>
                @foreach($alternatif_item->kriteria as $k_pivot) {{-- Ganti nama variabel loop kriteria pivot --}}
                    <td>{{ $k_pivot->pivot->nilai }}</td>
                @endforeach
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

<h5 class="mt-3">2. Matriks Evaluasi Faktor (Nilai<sub>ij</sub> * Bobot Ternormalisasi<sub>j</sub>)</h5>
<div class="table-responsive">
    <table class="table table-bordered table-sm text-center">
        <thead class="table-light">
            <tr>
                <th class="align-middle text-start">Alternatif</th>
                @foreach($perhitungan_modal->kriteria as $kriteria_item)
                    <th>{{ $kriteria_item->nama }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($perhitungan_modal->alternatif as $alternatif_item)
                @if(isset($matriks_modal[$alternatif_item->id]))
                    <tr>
                        <td class="text-start"><strong>{{ $alternatif_item->nama }}</strong></td>
                        @foreach($perhitungan_modal->kriteria as $kriteria_item)
                            <td>{{ number_format($matriks_modal[$alternatif_item->id][$kriteria_item->id] ?? 0, 4) }}</td>
                        @endforeach
                    </tr>
                @endif
            @empty
            <tr>
                <td colspan="{{ $perhitungan_modal->kriteria->count() + 1 }}" class="text-center">Tidak ada data alternatif.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

<h5 class="mt-3">3. Hasil Akhir, Perangkingan, dan Status Kelulusan</h5>
<div class="table-responsive">
    <table class="table table-hover table-sm">
        <thead class="table-dark">
            <tr>
                <th style="width: 10%;" class="text-center">Peringkat</th>
                <th class="text-start">Nama Alternatif</th>
                <th style="width: 20%;" class="text-center">Nilai Total MFEP</th>
                <th style="width: 20%;" class="text-center">Status Kelulusan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($hasil_modal as $index => $hasil_item) {{-- Ganti nama variabel loop hasil --}}
            <tr class="{{ $hasil_item['status_kelulusan'] == 'Lolos' ? 'table-success' : ($hasil_item['status_kelulusan'] == 'Tidak Lolos' ? 'table-danger' : '') }}">
                <td class="fs-6 text-center"><strong>{{ $index + 1 }}</strong></td>
                <td class="fs-6 text-start"><strong>{{ $hasil_item['nama'] }}</strong></td>
                <td class="fs-6 text-center"><strong>{{ number_format($hasil_item['nilai_total'], 4) }}</strong></td>
                <td class="fs-6 text-center">
                    @if($hasil_item['status_kelulusan'] == 'Lolos')
                        <span class="badge bg-success">Lolos</span>
                    @elseif($hasil_item['status_kelulusan'] == 'Tidak Lolos')
                        <span class="badge bg-danger">Tidak Lolos</span>
                    @else
                        <span class="badge bg-secondary">Belum Diproses</span>
                    @endif
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="4" class="text-center">Tidak ada data hasil akhir.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if(!empty($hasil_modal))
    <div class="alert alert-info fs-6 mt-3" role="alert">
        <h6 class="alert-heading"><i class="bi bi-info-circle-fill"></i> Kesimpulan Kelulusan</h6>
        <p class="mb-1">Berdasarkan perhitungan MFEP dengan kuota <strong>{{ $perhitungan_modal->kuota }}</strong> alternatif teratas:</p>
        <hr class="my-2">
        <strong>Alternatif yang Lolos:</strong>
        <ul class="mb-0 ps-3">
            @php $adaYangLolosModal = false; @endphp
            @foreach($hasil_modal as $hasil_item)
                @if($hasil_item['status_kelulusan'] == 'Lolos')
                    <li>{{ $hasil_item['nama'] }} (Nilai Akhir: {{ number_format($hasil_item['nilai_total'], 4) }})</li>
                    @php $adaYangLolosModal = true; @endphp
                @endif
            @endforeach
            @if(!$adaYangLolosModal)
                <li>Tidak ada alternatif yang memenuhi kuota lolos.</li>
            @endif
        </ul>
    </div>
@endif