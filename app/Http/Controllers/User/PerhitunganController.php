<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Perhitungan;
use App\Models\Alternatif;
use PDF;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Throwable;

class PerhitunganController extends Controller
{
    /**
     * Menampilkan halaman untuk menginput data perhitungan.
     */
    public function inputList()
    {
        $perhitungans = Perhitungan::with('kriteria')
                                  ->where('is_completed', false)
                                  ->latest()
                                  ->get();
        return view('user.perhitungan.input', compact('perhitungans'));
    }

    /**
     * Menyimpan data alternatif, nilai kriteria, menjalankan MFEP, 
     * dan menentukan status kelulusan sesuai semua aturan yang diminta.
     */
    public function store(Request $request, $id)
    {
        $request->validate([
            'alternatifs' => 'required|array|min:1',
            'alternatifs.*.nama' => 'required|string|max:255',
            'alternatifs.*.nilai' => 'required|array',
            'alternatifs.*.nilai.*' => 'required|numeric|min:0|max:100',
        ]);

        DB::beginTransaction();
        try {
            $perhitungan = Perhitungan::with('kriteria')->findOrFail($id);
            if ($perhitungan->is_completed) {
                DB::rollBack();
                return redirect()->back()->with('error', 'Perhitungan ini sudah terisi.');
            }

            $inputAlternatifs = $request->alternatifs;
            $kriteriaList = $perhitungan->kriteria;
            
            if ($kriteriaList->isEmpty()) {
                throw new \Exception("Perhitungan ini tidak memiliki kriteria. Harap tambahkan dari panel Admin.");
            }
            $kriteriaIds = $kriteriaList->pluck('id')->all();

            // ATURAN 1: FILTER PASSING GRADE
            $lolosFilter = []; $gugur = [];
            foreach ($inputAlternatifs as $altId => $dataAlternatif) {
                $isGugur = false;
                if (empty($dataAlternatif['nilai'])) { $isGugur = true; } else {
                    foreach ($kriteriaList as $kriteria) {
                        if (!isset($dataAlternatif['nilai'][$kriteria->id]) || $dataAlternatif['nilai'][$kriteria->id] < $kriteria->passing_grade) {
                            $isGugur = true; break;
                        }
                    }
                }
                if ($isGugur) { $gugur[$altId] = $dataAlternatif; } else { $lolosFilter[$altId] = $dataAlternatif; }
            }
            
            // PROSES MFEP & PERANKINGAN UNTUK YANG TIDAK GUGUR
            $hasilMfep = [];
            $totalBobot = $kriteriaList->sum('bobot');
            if (count($lolosFilter) > 0 && $totalBobot > 0) {
                foreach ($lolosFilter as $altId => $dataAlternatif) {
                    $nilaiTotal = 0;
                    foreach ($kriteriaList as $kriteria) {
                        $nilaiTotal += ($dataAlternatif['nilai'][$kriteria->id] ?? 0) * ($kriteria->bobot / $totalBobot);
                    }
                    $hasilMfep[] = [ 'id' => $altId, 'nama' => $dataAlternatif['nama'], 'nilai_akhir' => round($nilaiTotal, 4) ];
                }
                usort($hasilMfep, fn($a, $b) => $b['nilai_akhir'] <=> $a['nilai_akhir']);
            }

            // ATURAN 2, 3, 4: PENENTUAN KELULUSAN, KUOTA & TIE-BREAKING
            $idLulusFinal = [];
            $kuota = $perhitungan->kuota;
            if (count($hasilMfep) > 0) {
                $indeksBatas = min(count($hasilMfep) - 1, $kuota - 1);
                $nilaiBatas = $hasilMfep[$indeksBatas]['nilai_akhir'];
                $lulusOtomatis = array_filter($hasilMfep, fn($s) => $s['nilai_akhir'] > $nilaiBatas);
                $diGarisBatas = array_filter($hasilMfep, fn($s) => $s['nilai_akhir'] == $nilaiBatas);
                $idLulusFinal = array_column($lulusOtomatis, 'id');
                $sisaKuota = $kuota - count($idLulusFinal);

                if (count($diGarisBatas) > 0 && $sisaKuota > 0) {
                    if (count($diGarisBatas) <= $sisaKuota) {
                        $idLulusFinal = array_merge($idLulusFinal, array_column($diGarisBatas, 'id'));
                    } else {
                        $kriteriaPrioritas = $kriteriaList->sortByDesc('bobot')->first();
                        if ($kriteriaPrioritas) {
                            usort($diGarisBatas, function ($a, $b) use ($inputAlternatifs, $kriteriaPrioritas) {
                                $nilaiA = $inputAlternatifs[$a['id']]['nilai'][$kriteriaPrioritas->id] ?? 0;
                                $nilaiB = $inputAlternatifs[$b['id']]['nilai'][$kriteriaPrioritas->id] ?? 0;
                                return $nilaiB <=> $nilaiA;
                            });
                            $indeksBatasPrioritas = min(count($diGarisBatas) - 1, $sisaKuota - 1);
                            $nilaiBatasPrioritas = $inputAlternatifs[$diGarisBatas[$indeksBatasPrioritas]['id']]['nilai'][$kriteriaPrioritas->id] ?? 0;
                            foreach($diGarisBatas as $santri) {
                                if (($inputAlternatifs[$santri['id']]['nilai'][$kriteriaPrioritas->id] ?? 0) >= $nilaiBatasPrioritas) {
                                    $idLulusFinal[] = $santri['id'];
                                }
                            }
                        }
                    }
                }
            }
            
            // PROSES PENYIMPANAN KE DATABASE
            $perhitungan->alternatif()->delete();

            foreach ($inputAlternatifs as $altId => $dataAlternatif) {
                $status = isset($gugur[$altId]) ? 'Gugur' : (in_array($altId, $idLulusFinal) ? 'Lolos' : 'Tidak Lolos');

                $alternatif = $perhitungan->alternatif()->create([
                    'nama' => $dataAlternatif['nama'],
                    'user_id' => Auth::id(),
                    'status_kelulusan' => $status,
                ]);

                $dataUntukPivot = [];
                foreach ($kriteriaIds as $kriteriaId) {
                    if (isset($dataAlternatif['nilai'][$kriteriaId])) {
                        $dataUntukPivot[$kriteriaId] = ['nilai' => $dataAlternatif['nilai'][$kriteriaId]];
                    }
                }
                if (!empty($dataUntukPivot)) {
                    $alternatif->kriteria()->attach($dataUntukPivot);
                }
            }
            
            $perhitungan->update(['is_completed' => true, 'filled_by_user_id' => Auth::id()]);

            DB::commit();

            return redirect()->route('user.perhitungan.index')
                             ->with('success', 'Perhitungan "' . $perhitungan->nama . '" berhasil disimpan dan diproses.');
        
        } catch (Throwable $th) {
            DB::rollBack();
            return redirect()->back()->withInput()->with('error', 'Terjadi error: ' . $th->getMessage() . ' pada file ' . basename($th->getFile()) . ' di baris ' . $th->getLine());
        }
    }

    /**
     * Menampilkan daftar perhitungan yang sudah selesai diisi.
     */
    public function index()
    {
        $perhitungans = Perhitungan::where('is_completed', true)
                                  ->with('filler')
                                  ->latest()
                                  ->get();
        
        $detailsPerhitungan = [];
        foreach ($perhitungans as $p) {
            $detailsPerhitungan[$p->id] = $this->getPerhitunganDetails($p->id);
        }
        
        return view('user.perhitungan.index', [
            'perhitungans' => $perhitungans,
            'detailsPerhitungan' => $detailsPerhitungan 
        ]);
    }
    
    /**
     * Method private untuk mengambil detail dan hasil kalkulasi untuk ditampilkan.
     */
    private function getPerhitunganDetails($id)
    {
        $perhitungan = Perhitungan::with(['kriteria', 'alternatif.kriteria', 'filler'])->find($id);

        if (!$perhitungan || !$perhitungan->is_completed) {
            return null; 
        }

        $hasilLolos = [];
        $hasilTidakLolos = [];
        $hasilGugur = [];
        $matriksEvaluasiFaktor = [];
        $totalBobotKriteria = $perhitungan->kriteria->sum('bobot');

        foreach ($perhitungan->alternatif as $alternatif) {
            $nilaiMentah = $alternatif->kriteria->pluck('pivot.nilai', 'id')->all();
            
            // PASTIKAN 'status_kelulusan' SELALU DISERTAKAN
            $dataSantri = [
                'id' => $alternatif->id,
                'nama' => $alternatif->nama,
                'status_kelulusan' => $alternatif->status_kelulusan,
                'nilai_mentah' => $nilaiMentah,
            ];

            if ($alternatif->status_kelulusan == 'Gugur') {
                $hasilGugur[] = $dataSantri;
                continue;
            }
            
            $nilaiTotal = 0;
            if ($totalBobotKriteria > 0) {
                foreach ($perhitungan->kriteria as $kriteria) {
                    $bobotNormalisasi = $kriteria->bobot / $totalBobotKriteria;
                    $nilaiSij = $nilaiMentah[$kriteria->id] ?? 0;
                    $matriksEvaluasiFaktor[$alternatif->id][$kriteria->id] = $nilaiSij * $bobotNormalisasi;
                    $nilaiTotal += $matriksEvaluasiFaktor[$alternatif->id][$kriteria->id];
                }
            }
            $dataSantri['nilai_total'] = $nilaiTotal;

            if ($alternatif->status_kelulusan == 'Lolos') {
                $hasilLolos[] = $dataSantri;
            } else {
                $hasilTidakLolos[] = $dataSantri;
            }
        }

        usort($hasilLolos, fn($a, $b) => $b['nilai_total'] <=> $a['nilai_total']);
        usort($hasilTidakLolos, fn($a, $b) => $b['nilai_total'] <=> $a['nilai_total']);
        
        return [
            'perhitungan' => $perhitungan,
            'matriksTernormalisasi' => $matriksEvaluasiFaktor,
            'hasil' => [
                'lolos' => $hasilLolos,
                'tidakLolos' => $hasilTidakLolos,
                'gugur' => $hasilGugur,
            ]
        ];
    }
    
    /**
     * PERBAIKI METHOD INI agar sama dengan versi Admin
     */
    public function cetakPdf($id)
    {
        $data = $this->getPerhitunganDetails($id);
    
        if (!$data || !$data['perhitungan']) {
            abort(404, 'Perhitungan belum selesai atau tidak ditemukan.');
        }
    
        $perhitungan = $data['perhitungan'];
        $kriteriaList = $perhitungan->kriteria->sortBy('id');

        $lolos = $data['hasil']['lolos'];
        $tidakLolos = $data['hasil']['tidakLolos'];
        $gugur = $data['hasil']['gugur'];
        $santriRanked = array_merge($lolos, $tidakLolos);
        $semuaSantri = array_merge($santriRanked, $gugur);
    
        $pdfData = [
            'perhitungan' => $perhitungan,
            'kriteriaList' => $kriteriaList,
            'semuaSantri' => $semuaSantri,
            'tanggalSurat' => Carbon::now()->setTimezone('Asia/Jakarta')->locale('id_ID')->isoFormat('D MMMM YYYY'),
        ];
    
        $pdf = PDF::loadView('user.perhitungan.pdf_template', $pdfData);
        $namaFile = 'SK-Hasil-Seleksi-' . \Illuminate\Support\Str::slug($data['perhitungan']->nama) . '.pdf';
        return $pdf->stream($namaFile);
    }
}