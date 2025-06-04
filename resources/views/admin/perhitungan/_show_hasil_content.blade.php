{{-- resources/views/admin/perhitungan/_show_hasil_content.blade.php --}}
{{-- Variabel yang diharapkan: $perhitungan_modal_admin, $matriks_modal_admin, $hasil_modal_admin --}}

@if(!$perhitungan_modal_admin->is_completed || empty($hasil_modal_admin))
    <div class="alert alert-warning text-center">
        Perhitungan ini belum diisi oleh user atau belum ada data alternatif yang valid untuk diproses.
    </div>
@else
    <p><strong>Deskripsi Perhitungan:</strong> {{ $perhitungan_modal_admin->deskripsi }}</p>
    <p><strong>Kuota Lolos Ditetapkan:</strong> {{ $perhitungan_modal_admin->kuota }} Alternatif Teratas</p>
    @if($perhitungan_modal_admin->filler)
    <p><strong>Data Diisi Oleh User:</strong> {{ $perhitungan_modal_admin->filler->name }}</p>
    @endif
    <p><strong>Waktu User Mengisi:</strong> 
        @if($perhitungan_modal_admin->updated_at)
            {{ $perhitungan_modal_admin->updated_at->setTimezone('Asia/Jakarta')->locale('id_ID')->isoFormat('D MMMM YYYY, HH:mm') }} WIB
        @else
            -
        @endif
    </p>
    <hr>

    <h5 class="mt-3">1. Data Awal (Nilai Mentah Alternatif yang Diinput User)</h5>
    <div class="table-responsive">
        <table class="table table-bordered table-sm text-center">
            <thead class="table-light">
                <tr>
                    <th class="align-middle text-start">Alternatif</th>
                    @foreach($perhitungan_modal_admin->kriteria as $kriteria_item_admin)
                        <th>{{ $kriteria_item_admin->nama }} (Bobot: {{ $kriteria_item_admin->bobot }})</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($perhitungan_modal_admin->alternatif as $alternatif_item_admin)
                <tr>
                    <td class="text-start"><strong>{{ $alternatif_item_admin->nama }}</strong></td>
                    @foreach($alternatif_item_admin->kriteria as $k_pivot_admin)
                        <td>{{ $k_pivot_admin->pivot->nilai }}</td>
                    @endforeach
                </tr>
                @empty
                <tr>
                    <td colspan="{{ $perhitungan_modal_admin->kriteria->count() + 1 }}" class="text-center">Tidak ada data alternatif yang diinput user.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <h5 class="mt-3">2. Matriks Evaluasi Faktor (Nilai<sub>Alternatif-Kriteria</sub> * Bobot Ternormalisasi<sub>Kriteria</sub>)</h5>
    <div class="table-responsive">
        <table class="table table-bordered table-sm text-center">
            <thead class="table-light">
                <tr>
                    <th class="align-middle text-start">Alternatif</th>
                    @foreach($perhitungan_modal_admin->kriteria as $kriteria_item_matrix_admin)
                        <th>{{ $kriteria_item_matrix_admin->nama }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($perhitungan_modal_admin->alternatif as $alternatif_item_admin)
                    {{-- Pastikan data matriks ada untuk alternatif ini --}}
                    @if(isset($matriks_modal_admin[$alternatif_item_admin->id]))
                        <tr>
                            <td class="text-start"><strong>{{ $alternatif_item_admin->nama }}</strong></td>
                            @foreach($perhitungan_modal_admin->kriteria as $kriteria_item_matrix_val_admin)
                                <td>{{ number_format($matriks_modal_admin[$alternatif_item_admin->id][$kriteria_item_matrix_val_admin->id] ?? 0, 4) }}</td>
                            @endforeach
                        </tr>
                    @else
                         <tr>
                            <td class="text-start"><strong>{{ $alternatif_item_admin->nama }}</strong></td>
                            <td colspan="{{ $perhitungan_modal_admin->kriteria->count() }}" class="text-center text-muted"><em>Data matriks tidak tersedia</em></td>
                        </tr>
                    @endif
                @empty
                 <tr>
                    <td colspan="{{ $perhitungan_modal_admin->kriteria->count() + 1 }}" class="text-center">Tidak ada data alternatif.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <h5 class="mt-3">3. Hasil Akhir Perhitungan, Perangkingan, dan Status Kelulusan</h5>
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
                @forelse($hasil_modal_admin as $index_admin => $hasil_item_admin)
                <tr class="{{ $hasil_item_admin['status_kelulusan'] == 'Lolos' ? 'table-success' : ($hasil_item_admin['status_kelulusan'] == 'Tidak Lolos' ? 'table-danger' : '') }}">
                    <td class="fs-6 text-center"><strong>#{{ $index_admin + 1 }}</strong></td>
                    <td class="fs-6 text-start"><strong>{{ $hasil_item_admin['nama'] }}</strong></td>
                    <td class="fs-6 text-center"><strong>{{ number_format($hasil_item_admin['nilai_total'], 4) }}</strong></td>
                    <td class="fs-6 text-center">
                        @if($hasil_item_admin['status_kelulusan'] == 'Lolos')
                            <span class="badge bg-success">Lolos</span>
                        @elseif($hasil_item_admin['status_kelulusan'] == 'Tidak Lolos')
                            <span class="badge bg-danger">Tidak Lolos</span>
                        @else
                            <span class="badge bg-secondary">Belum Ada Status</span>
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

    <div class="alert alert-info fs-6 mt-3" role="alert">
        <h6 class="alert-heading"><i class="bi bi-info-circle-fill"></i> Kesimpulan Kelulusan</h6>
        <p class="mb-1">Berdasarkan perhitungan MFEP dengan kuota <strong>{{ $perhitungan_modal_admin->kuota }}</strong> alternatif teratas:</p>
        <hr class="my-2">
        <strong>Alternatif yang Lolos:</strong>
        <ul class="mb-0 ps-3">
            @php $adaYangLolosAdminModal = false; @endphp
            @foreach($hasil_modal_admin as $hasil_item_kesimpulan_admin)
                @if($hasil_item_kesimpulan_admin['status_kelulusan'] == 'Lolos')
                    <li>{{ $hasil_item_kesimpulan_admin['nama'] }} (Nilai Akhir: {{ number_format($hasil_item_kesimpulan_admin['nilai_total'], 4) }})</li>
                    @php $adaYangLolosAdminModal = true; @endphp
                @endif
            @endforeach
            @if(!$adaYangLolosAdminModal)
                <li>Tidak ada alternatif yang memenuhi kuota lolos.</li>
            @endif
        </ul>
    </div>
@endif