<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Perhitungan;
use PDF; // Atau bisa juga: use Barryvdh\DomPDF\Facade\Pdf;
// Kita tidak perlu model Alternatif di sini karena kita akan membuatnya melalui relasi
// use App\Models\Alternatif; 

class PerhitunganController extends Controller
{
    /**
     * Menampilkan halaman untuk menginput data perhitungan.
     * Halaman ini hanya akan menampilkan daftar perhitungan yang belum diisi (is_completed = false).
     *
     * @return \Illuminate\View\View
     */
    public function inputList()
    {
        // 1. Ambil data perhitungan yang BELUM SELESAI diisi.
        // 2. Gunakan `with('kriteria')` (Eager Loading) agar lebih efisien dan
        //    data kriteria tersedia di view untuk membuat modal input.
        $perhitungans = Perhitungan::with('kriteria')
                                  ->where('is_completed', false)
                                  ->latest()
                                  ->get();

        // 3. Kirim data ke view 'user.perhitungan.input'
        return view('user.perhitungan.input', compact('perhitungans'));
    }

    
    /**
     * 
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id ID dari Perhitungan yang sedang diisi
     * @return \Illuminate\Http\RedirectResponse
     */

    
        /**
         * Menyimpan data alternatif, nilai kriteria, menjalankan MFEP, 
         * dan menentukan status kelulusan.
         */
        public function store(Request $request, $id)
        {
            // dd('Data Alternatif DITERIMA dari Form:', $request->alternatifs, 'Jumlah diterima:', is_array($request->alternatifs) ? count($request->alternatifs) : 'Bukan array');

            $request->validate([
                'alternatifs' => 'required|array|min:1',
                'alternatifs.*.nama' => 'required|string|max:255',
                'alternatifs.*.nilai' => 'required|array',
                'alternatifs.*.nilai.*' => 'required|numeric',
            ]);
    
            $perhitungan = Perhitungan::findOrFail($id);
    
            if ($perhitungan->is_completed) {
                return redirect()->back()->with('error', 'Perhitungan ini sudah terisi.');
            }
    
            // Simpan data input awal
            DB::transaction(function () use ($request, $perhitungan) {
                foreach ($request->alternatifs as $dataAlternatif) {
                    $alternatif = $perhitungan->alternatif()->create([
                        'nama' => $dataAlternatif['nama'],
                        'user_id' => auth()->id(),
                    ]);
    
                    $dataUntukPivot = [];
                    foreach ($dataAlternatif['nilai'] as $kriteriaId => $nilaiValue) {
                        $dataUntukPivot[$kriteriaId] = ['nilai' => $nilaiValue];
                    }
                    $alternatif->kriteria()->attach($dataUntukPivot);
                }
                $perhitungan->update(['is_completed' => true, 'filled_by_user_id' => auth()->id()]);
            });
    
            // --- PROSES MFEP DAN PENENTUAN KELULUSAN ---
            // Ambil kembali data perhitungan yang sudah lengkap dengan alternatif & kriteria
            $perhitunganLengkap = Perhitungan::with(['kriteria', 'alternatif.kriteria'])->find($perhitungan->id);
            
            $hasilMfep = [];
            
            // Pastikan ada kriteria dan total bobotnya tidak nol untuk menghindari pembagian dengan nol
            if ($perhitunganLengkap->kriteria->isNotEmpty()) {
                $totalBobotKriteria = $perhitunganLengkap->kriteria->sum('bobot');
    
                if ($perhitunganLengkap->alternatif->isNotEmpty() && $totalBobotKriteria > 0) {
                    foreach ($perhitunganLengkap->alternatif as $alternatif) {
                        $nilaiTotalAlternatif = 0;
                        foreach ($perhitunganLengkap->kriteria as $kriteria) {
                            $bobotNormalisasi = $kriteria->bobot / $totalBobotKriteria;
                            // Ambil nilai pivot, jika tidak ada kriteria tersebut untuk alternatif, anggap nilainya 0
                            $nilaiPivot = $alternatif->kriteria->find($kriteria->id);
                            $nilaiSij = $nilaiPivot ? $nilaiPivot->pivot->nilai : 0;
                            
                            $nilaiTotalAlternatif += ($bobotNormalisasi * $nilaiSij);
                        }
                        $hasilMfep[] = [
                            'alternatif_obj' => $alternatif, 
                            'nilai_total' => $nilaiTotalAlternatif,
                        ];
                    }
    
                    // Urutkan hasil MFEP dari nilai terbesar
                    usort($hasilMfep, function ($a, $b) {
                        return $b['nilai_total'] <=> $a['nilai_total'];
                    });
    
                    // Tentukan status kelulusan berdasarkan kuota
                    $kuota = $perhitunganLengkap->kuota;
                    foreach ($hasilMfep as $index => $hasil) {
                        $alternatifToUpdate = $hasil['alternatif_obj'];
                        if ($index < $kuota) {
                            $alternatifToUpdate->status_kelulusan = 'Lolos';
                        } else {
                            $alternatifToUpdate->status_kelulusan = 'Tidak Lolos';
                        }
                        $alternatifToUpdate->save();
                    }
                }
            }
            // --- AKHIR PROSES MFEP ---
    
            return redirect()->route('user.perhitungan.input') 
                         ->with('success', 'Data untuk perhitungan "' . $perhitunganLengkap->nama . '" berhasil disimpan dan diproses. Hasilnya dapat dilihat di halaman "Lihat Perhitungan".');
        }
    
        private function getPerhitunganDetails($id)
    {
        // Pastikan hanya perhitungan yang sudah ada yang diambil
        $perhitungan = Perhitungan::with(['kriteria', 'alternatif.kriteria', 'filler'])->find($id);

        if (!$perhitungan || !$perhitungan->is_completed) {
            return null; 
        }
        
        $hasilAkhirMfep = []; 
        $matriksEvaluasiFaktor = [];

        if ($perhitungan->alternatif->isNotEmpty() && $perhitungan->kriteria->isNotEmpty()) {
            $totalBobotKriteria = $perhitungan->kriteria->sum('bobot');

            if ($totalBobotKriteria > 0) {
                foreach ($perhitungan->alternatif as $alternatif) {
                    $nilaiTotalAlternatif = 0;
                    foreach ($perhitungan->kriteria as $kriteria) {
                        $bobotNormalisasi = $kriteria->bobot / $totalBobotKriteria;
                        $nilaiPivot = $alternatif->kriteria->find($kriteria->id);
                        $nilaiSij = $nilaiPivot ? $nilaiPivot->pivot->nilai : 0;
                        
                        $matriksEvaluasiFaktor[$alternatif->id][$kriteria->id] = $bobotNormalisasi * $nilaiSij;
                        $nilaiTotalAlternatif += ($bobotNormalisasi * $nilaiSij);
                    }
                    $hasilAkhirMfep[] = [
                        'id' => $alternatif->id,
                        'nama' => $alternatif->nama,
                        'nilai_total' => $nilaiTotalAlternatif,
                        'status_kelulusan' => $alternatif->status_kelulusan,
                    ];
                }

                usort($hasilAkhirMfep, function ($a, $b) {
                    return $b['nilai_total'] <=> $a['nilai_total'];
                });
            }
        }
        
        return [
            'perhitungan' => $perhitungan,
            'matriksTernormalisasi' => $matriksEvaluasiFaktor,
            'hasilAkhir' => $hasilAkhirMfep
        ];
    }

    public function index()
    {
        $perhitungans = Perhitungan::where('is_completed', true)
                                    ->with('filler')
                                  ->latest()
                                  ->get();
        
        $detailsPerhitungan = [];
        foreach ($perhitungans as $p) {
            // Memanggil method private untuk mendapatkan detail dan hasil kalkulasi
            $detailsPerhitungan[$p->id] = $this->getPerhitunganDetails($p->id);
        }
        
        return view('user.perhitungan.index', [
            'perhitungans' => $perhitungans,
            'detailsPerhitungan' => $detailsPerhitungan 
        ]);
    }

    
    // ... (method lain seperti inputList, store, index, getPerhitunganDetails) ...
    
    public function cetakPdf($id)
    {
        // Ambil data detail perhitungan seperti sebelumnya
        // getPerhitunganDetails() sudah mengembalikan $hasilAkhir yang diurutkan berdasarkan SKOR
        $data = $this->getPerhitunganDetails($id);
    
        if (!$data || !$data['perhitungan']) {
            abort(404, 'Perhitungan belum selesai atau tidak ditemukan untuk dicetak.');
        }
    
        // Sekarang kita urutkan $hasilAkhir berdasarkan NAMA secara alfabetis untuk PDF ini
        $hasilAkhirSortedByName = collect($data['hasilAkhir'])->sortBy('nama')->values()->all();
    
        // Siapkan data untuk dikirim ke view PDF
        $pdfData = [
            'perhitungan' => $data['perhitungan'],
            'hasilAkhirSortedByName' => $hasilAkhirSortedByName, // Kirim data yang sudah diurutkan berdasarkan nama
            // Kita tidak memerlukan $matriksTernormalisasi untuk PDF versi ini
        ];
    
        $pdf = PDF::loadView('user.perhitungan.pdf_template', $pdfData);
        
        $namaFile = 'SK-Hasil-Seleksi-' . \Illuminate\Support\Str::slug($data['perhitungan']->nama) . '.pdf';
        return $pdf->stream($namaFile);
    }
}