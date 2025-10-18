<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Perhitungan;
use App\Models\Kriteria;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use PDF;
use Illuminate\Support\Carbon;

class PerhitunganController extends Controller
{
    /**
     * Method private untuk mengambil dan menghitung detail MFEP.
     */
    private function getMfepDetailsForAdmin($id)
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
            
            // ==========================================================
            // PASTIKAN 'status_kelulusan' DIMASUKKAN KE DALAM ARRAY
            // ==========================================================
            $dataSantri = [
                'id' => $alternatif->id,
                'nama' => $alternatif->nama,
                'status_kelulusan' => $alternatif->status_kelulusan, // <-- KUNCI PERBAIKANNYA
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
            'hasil' => [ 'lolos' => $hasilLolos, 'tidakLolos' => $hasilTidakLolos, 'gugur' => $hasilGugur ]
        ];
    }

    /**
     * Menampilkan daftar semua perhitungan di sisi admin.
     */
    public function index()
    {
        $perhitungans = Perhitungan::with(['kriteria', 'filler']) 
                                  ->orderBy('created_at', 'desc')
                                  ->get();
        
        $detailsPerhitunganAdmin = [];
        foreach ($perhitungans as $p) {
            if ($p->is_completed) { 
                $detailsPerhitunganAdmin[$p->id] = $this->getMfepDetailsForAdmin($p->id);
            } else {
                $detailsPerhitunganAdmin[$p->id] = [
                    'perhitungan' => $p,
                    'matriksTernormalisasi' => [],
                    'hasilAkhir' => []
                ];
            }
        }
        
        return view('admin.perhitungan', compact('perhitungans', 'detailsPerhitunganAdmin'));
    }

    /**
     * Redirect karena form tambah ada di modal.
     */
    public function create()
    {
        return redirect()->route('admin.perhitungan.index')->with('info', 'Gunakan tombol "Tambah Perhitungan" untuk membuat data baru dari halaman daftar.');
    }

    /**
     * Menyimpan perhitungan baru yang dibuat oleh admin.
     */
    public function store(Request $request)
    {
        $request->validate([
            'nama' => 'required|string|max:255',
            'deskripsi' => 'required|string',
            'kuota' => 'required|integer|min:1',
            'kriteria' => 'required|array|min:1',
            'kriteria.*.nama' => 'required|string|max:255',
            'kriteria.*.bobot' => 'required|numeric|min:1|max:10',
            'kriteria.*.passing_grade' => 'required|numeric|min:0|max:100',
        ],[
            'kriteria.required' => 'Minimal harus ada satu kriteria.',
            'kriteria.*.nama.required' => 'Nama kriteria tidak boleh kosong.',
            'kriteria.*.bobot.required' => 'Bobot kriteria tidak boleh kosong.',
            'kriteria.*.passing_grade.required' => 'Passing grade wajib diisi.',
            'kriteria.*.passing_grade.numeric' => 'Passing grade harus berupa angka.',
            'kriteria.*.passing_grade.min' => 'Passing grade minimal :min.',
            'kriteria.*.passing_grade.max' => 'Passing grade maksimal :max.',
        ]);

        DB::beginTransaction();
        try {
            $perhitungan = Perhitungan::create([
                'nama' => $request->nama,
                'deskripsi' => $request->deskripsi,
                'kuota' => $request->kuota,
                'is_completed' => false,
            ]);

            foreach ($request->kriteria as $k_data) {
                 if (!empty($k_data['nama']) && isset($k_data['bobot'])) { 
                    Kriteria::create([
                        'perhitungan_id' => $perhitungan->id,
                        'nama' => $k_data['nama'],
                        'bobot' => $k_data['bobot'],
                        'passing_grade' => $k_data['passing_grade'],
                    ]);
                }
            }

            DB::commit();
            return redirect()->route('admin.perhitungan.index')->with('success', 'Perhitungan berhasil ditambahkan.');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->withInput()->with('error', 'Terjadi kesalahan saat menambahkan perhitungan. Silakan coba lagi.');
        }
    }

    /**
     * Redirect karena detail ditampilkan di modal.
     */
    public function show($id)
    {
        return redirect()->route('admin.perhitungan.index')->with('info', 'Detail hasil perhitungan dapat dilihat melalui tombol "Lihat Hasil" di modal pada halaman daftar.');
    }

    /**
     * Redirect karena form edit ada di modal.
     */
    public function edit($id)
    {
        return redirect()->route('admin.perhitungan.index')->with('info', 'Gunakan tombol "Edit" atau "Kelola Kriteria" pada daftar untuk mengubah data.');
    }

    /**
     * Memperbarui data perhitungan yang ada.
     */
    public function update(Request $request, $id)
    {
        $perhitungan = Perhitungan::findOrFail($id);

        $validationRules = [
            'kriterias_new.*.nama' => 'nullable|string|max:255',
            'kriterias_new.*.bobot' => 'nullable|required_with:kriterias_new.*.nama|numeric|min:1|max:10',
            'kriterias_new.*.passing_grade' => 'nullable|required_with:kriterias_new.*.nama|numeric|min:0|max:100',
        ];

        if (!$perhitungan->is_completed) {
            $validationRules['nama'] = 'required|string|max:255';
            $validationRules['deskripsi'] = 'required|string';
            $validationRules['kuota'] = 'required|integer|min:1';
        }
        
        $validationRules['kriterias.*.nama'] = 'sometimes|required|string|max:255';
        $validationRules['kriterias.*.bobot'] = 'sometimes|required|numeric|min:1|max:10';
        $validationRules['kriterias.*.passing_grade'] = 'sometimes|required|numeric|min:0|max:100';
        
        $request->validate($validationRules, [
            'kriterias.*.passing_grade.max' => 'Passing grade untuk kriteria yang ada maksimal :max.',
            'kriterias_new.*.passing_grade.max' => 'Passing grade untuk kriteria baru maksimal :max.',
        ]);
        
        DB::beginTransaction();
        try {
            if (!$perhitungan->is_completed) {
                $perhitungan->update($request->only('nama', 'deskripsi', 'kuota'));
            }

            if ($request->has('kriterias')) {
                foreach ($request->kriterias as $kriteriaId => $data) {
                    $kriteria = Kriteria::find($kriteriaId);
                    if ($kriteria && $kriteria->perhitungan_id == $perhitungan->id) {
                        $kriteria->update($data);
                    }
                }
            }

            if (!$perhitungan->is_completed && $request->has('kriterias_new')) {
                foreach ($request->kriterias_new as $data) {
                    if (!empty($data['nama']) && isset($data['bobot'])) {
                        $perhitungan->kriteria()->create($data);
                    }
                }
            }

            if ($request->filled('hapus_kriteria')) {
               foreach ($request->hapus_kriteria as $kriteriaIdToDelete) {
                   $kriteria = Kriteria::find($kriteriaIdToDelete);
                   if ($kriteria && $kriteria->perhitungan_id == $perhitungan->id) {
                       $kriteria->delete();
                   }
               }
            }
            DB::commit();
            return redirect()->route('admin.perhitungan.index')->with('success', 'Perhitungan berhasil diperbarui.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->withInput()->with('error', 'Terjadi kesalahan saat memperbarui perhitungan. Silakan coba lagi.');
        }
    }

    /**
     * Menghapus data perhitungan.
     */
    public function destroy($id)
    {
        $perhitungan = Perhitungan::findOrFail($id);
        $perhitungan->kriteria()->delete();
        $perhitungan->alternatif()->delete();
        $perhitungan->delete(); 
        return redirect()->route('admin.perhitungan.index')->with('success', 'Perhitungan dan semua data terkait berhasil dihapus.');
    }
    
    /**
     * Mencetak hasil perhitungan ke PDF.
     */
    public function cetakHasilPdf($id)
    {
        $data = $this->getMfepDetailsForAdmin($id);

        if (!$data || !$data['perhitungan']) { 
            return redirect()->route('admin.perhitungan.index')->with('error', 'Perhitungan tidak ditemukan untuk dicetak.');
        }
        
        $perhitungan = $data['perhitungan'];
        if (!$perhitungan->is_completed) {
            return redirect()->route('admin.perhitungan.index')->with('error', 'Perhitungan belum diisi oleh user.');
        }

        // Siapkan data sesuai urutan yang diminta
        $lolos = $data['hasil']['lolos'];
        $tidakLolos = $data['hasil']['tidakLolos'];
        $gugur = $data['hasil']['gugur'];

        // Gabungkan yang Lolos dan Tidak Lolos untuk menjaga urutan peringkat
        $santriRanked = array_merge($lolos, $tidakLolos);
        // Gabungkan semua santri dengan yang Gugur di paling bawah
        $semuaSantri = array_merge($santriRanked, $gugur);

        $pdfData = [
            'perhitungan' => $perhitungan,
            'kriteriaList' => $perhitungan->kriteria->sortBy('id'), // Kirim daftar kriteria
            'semuaSantri' => $semuaSantri, // Kirim daftar santri yang sudah diurutkan
            'tanggalSurat' => \Carbon\Carbon::now()->setTimezone('Asia/Jakarta')->locale('id_ID')->isoFormat('D MMMM YYYY'),
        ];

        $pdf = PDF::loadView('admin.perhitungan.pdf_template_hasil', $pdfData); 
        $namaFile = 'SK-Hasil-Seleksi-' . \Illuminate\Support\Str::slug($perhitungan->nama) . '.pdf';
        
        return $pdf->stream($namaFile);
    }
}