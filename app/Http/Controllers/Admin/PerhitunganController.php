<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Perhitungan;
use App\Models\Kriteria;
use App\Models\User; // Pastikan User model di-import jika menggunakan relasi filler
use Illuminate\Support\Facades\DB;
use PDF; // Import facade PDF
use Illuminate\Support\Carbon;

class PerhitunganController extends Controller
{
    /**
     * Method private untuk mengambil dan menghitung detail MFEP.
     * Ini akan digunakan oleh index() untuk menyiapkan data modal dan oleh cetakHasilPdf().
     */
    private function getMfepDetailsForAdmin($id)
    {
        // Eager load semua relasi yang dibutuhkan
        $perhitungan = Perhitungan::with([
            'kriteria', 
            'alternatif.kriteria', // Untuk nilai pivot dari tabel alternatif_kriteria
            'filler' // Relasi ke model User untuk mengetahui siapa yang mengisi
        ])->find($id); // Gunakan find() agar bisa dihandle jika $id tidak valid

        if (!$perhitungan) {
            return null; // Kembalikan null jika perhitungan tidak ditemukan
        }
        
        $hasilAkhirMfep = []; 
        $matriksEvaluasiFaktor = [];

        // Hanya proses MFEP jika perhitungan sudah diisi oleh user (is_completed = true)
        // dan ada data alternatif serta kriteria
        if ($perhitungan->is_completed && $perhitungan->alternatif->isNotEmpty() && $perhitungan->kriteria->isNotEmpty()) {
            $totalBobotKriteria = $perhitungan->kriteria->sum('bobot');

            if ($totalBobotKriteria > 0) { // Hindari pembagian dengan nol
                foreach ($perhitungan->alternatif as $alternatif) {
                    $nilaiTotalAlternatif = 0;
                    foreach ($perhitungan->kriteria as $kriteria) {
                        $bobotNormalisasi = $kriteria->bobot / $totalBobotKriteria;
                        
                        // Ambil nilai pivot dari relasi kriteria pada model Alternatif
                        $nilaiPivot = $alternatif->kriteria->find($kriteria->id);
                        $nilaiSij = $nilaiPivot ? $nilaiPivot->pivot->nilai : 0; // Jika tidak ada nilai, anggap 0
                        
                        $matriksEvaluasiFaktor[$alternatif->id][$kriteria->id] = $bobotNormalisasi * $nilaiSij;
                        $nilaiTotalAlternatif += ($bobotNormalisasi * $nilaiSij);
                    }
                    $hasilAkhirMfep[] = [
                        'id' => $alternatif->id,
                        'nama' => $alternatif->nama,
                        'nilai_total' => $nilaiTotalAlternatif,
                        'status_kelulusan' => $alternatif->status_kelulusan, // Ini diambil dari DB, hasil proses User
                    ];
                }

                // Urutkan berdasarkan nilai total untuk perangkingan
                usort($hasilAkhirMfep, function ($a, $b) {
                    return $b['nilai_total'] <=> $a['nilai_total'];
                });
            }
        }
        
        return [
            'perhitungan' => $perhitungan, // Objek Perhitungan dengan relasinya
            'matriksTernormalisasi' => $matriksEvaluasiFaktor, // Hasil kalkulasi matriks
            'hasilAkhir' => $hasilAkhirMfep // Hasil akhir perangkingan
        ];
    }

    /**
     * Menampilkan daftar semua perhitungan di sisi admin.
     * Juga menyiapkan data detail untuk modal jika perhitungan sudah diisi.
     */
    public function index()
    {
        $perhitungans = Perhitungan::with(['kriteria', 'filler']) 
                                  ->orderBy('created_at', 'desc')
                                  ->get();
        
        $detailsPerhitunganAdmin = [];
        foreach ($perhitungans as $p) {
            // Hanya kalkulasi detail jika perhitungan sudah diisi (is_completed)
            if ($p->is_completed) { 
                $detailsPerhitunganAdmin[$p->id] = $this->getMfepDetailsForAdmin($p->id);
            } else {
                // Sediakan struktur data dasar jika belum diisi,
                // agar view tidak error saat mencoba mengakses key ini di modal
                $detailsPerhitunganAdmin[$p->id] = [
                    'perhitungan' => $p, // Kirim objek perhitungan apa adanya
                    'matriksTernormalisasi' => [],
                    'hasilAkhir' => []
                ];
            }
        }
        
        return view('admin.perhitungan', compact('perhitungans', 'detailsPerhitunganAdmin'));
    }

    /**
     * Menampilkan form tambah perhitungan (jika menggunakan halaman terpisah).
     * Karena kita menggunakan modal, method ini bisa redirect atau tidak digunakan.
     * Namun, Route::resource akan tetap membuat rute untuk ini.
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
        ],[
            'kriteria.required' => 'Minimal harus ada satu kriteria.',
            'kriteria.min' => 'Minimal harus ada satu kriteria.',
            'kriteria.*.nama.required' => 'Nama kriteria tidak boleh kosong.',
            'kriteria.*.bobot.required' => 'Bobot kriteria tidak boleh kosong.',
            'kriteria.*.bobot.numeric' => 'Bobot kriteria harus berupa angka.',
            'kriteria.*.bobot.min' => 'Bobot kriteria minimal :min.',
            'kriteria.*.bobot.max' => 'Bobot kriteria maksimal :max.',
        ]);

        DB::beginTransaction();
        try {
            $perhitungan = Perhitungan::create([
                'nama' => $request->nama,
                'deskripsi' => $request->deskripsi,
                'kuota' => $request->kuota,
                'is_completed' => false, // Perhitungan baru oleh admin awalnya belum diisi oleh user
                // 'filled_by_user_id' akan null pada tahap ini
            ]);

            foreach ($request->kriteria as $k_data) { // Ganti nama variabel agar tidak konflik
                 if (!empty($k_data['nama']) && isset($k_data['bobot'])) { 
                    Kriteria::create([
                        'perhitungan_id' => $perhitungan->id,
                        'nama' => $k_data['nama'],
                        'bobot' => $k_data['bobot'],
                    ]);
                }
            }

            DB::commit();
            return redirect()->route('admin.perhitungan.index')->with('success', 'Perhitungan berhasil ditambahkan.');

        } catch (\Exception $e) {
            DB::rollBack();
            // Log error untuk developer
            // Log::error('Error saat store Perhitungan Admin: ' . $e->getMessage());
            return redirect()->back()->withInput()->with('error', 'Terjadi kesalahan saat menambahkan perhitungan. Silakan coba lagi.');
        }
    }

    /**
     * Menampilkan detail perhitungan (digunakan oleh Route::resource).
     * Jika detail utama ditampilkan di modal pada halaman index, method ini bisa dimodifikasi.
     */
    public function show($id)
    {
        // Mengambil data detail (termasuk hasil MFEP jika sudah ada)
        // $data = $this->getMfepDetailsForAdmin($id);

        // if (!$data || !$data['perhitungan']) {
        //     return redirect()->route('admin.perhitungan.index')->with('error', 'Perhitungan tidak ditemukan.');
        // }
        
        // Jika Anda ingin tetap ada halaman show terpisah untuk admin:
        // return view('admin.perhitungan.show_hasil', $data); 
        // Pastikan view 'admin.perhitungan.show_hasil' ada dan menerima $data

        // Jika ingin semua detail di modal di halaman index:
        return redirect()->route('admin.perhitungan.index')->with('info', 'Detail hasil perhitungan dapat dilihat melalui tombol "Lihat Hasil" di modal pada halaman daftar.');
    }

    /**
     * Menampilkan form edit (digunakan oleh Route::resource).
     * Karena edit ada di modal, method ini bisa redirect.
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
            // Bobot wajib jika nama kriteria baru diisi
            'kriterias_new.*.bobot' => 'nullable|required_with:kriterias_new.*.nama|numeric|min:1|max:10',
        ];

        // Jika perhitungan BELUM diisi oleh user, admin bisa mengubah detail perhitungan & kriteria
        if (!$perhitungan->is_completed) {
            $validationRules['nama'] = 'required|string|max:255';
            $validationRules['deskripsi'] = 'required|string';
            $validationRules['kuota'] = 'required|integer|min:1';
            // Untuk kriteria yang sudah ada, jika fieldnya dikirim (tidak di-disable), maka wajib diisi
            $validationRules['kriterias.*.nama'] = 'sometimes|required|string|max:255';
            $validationRules['kriterias.*.bobot'] = 'sometimes|required|numeric|min:1|max:10';
        } else { 
            // Jika SUDAH diisi User, admin hanya boleh mengelola (edit/hapus) kriteria yang ada.
            // Nama, deskripsi, kuota perhitungan tidak boleh diubah (karena di view di-set readonly).
            // Validasi untuk kriteria yang sudah ada (jika fieldnya terkirim)
            $validationRules['kriterias.*.nama'] = 'sometimes|required|string|max:255';
            $validationRules['kriterias.*.bobot'] = 'sometimes|required|numeric|min:1|max:10';
        }
        
        $request->validate($validationRules);
        
        DB::beginTransaction();
        try {
            // Update detail perhitungan hanya jika belum diisi user
            if (!$perhitungan->is_completed && $request->hasAny(['nama', 'deskripsi', 'kuota'])) {
                $perhitungan->update([
                    'nama' => $request->nama,
                    'deskripsi' => $request->deskripsi,
                    'kuota' => $request->kuota,
                ]);
            }

            // Update kriteria lama (admin selalu bisa edit nama/bobot kriteria, bahkan jika sudah diisi)
            // Ini hanya akan memproses jika field 'kriterias' dikirim (tidak di-disable)
            if ($request->has('kriterias')) {
                foreach ($request->kriterias as $kriteriaId => $data) {
                    $kriteria = Kriteria::find($kriteriaId);
                    if ($kriteria && $kriteria->perhitungan_id == $perhitungan->id) {
                        $kriteria->update([
                            'nama' => $data['nama'],
                            'bobot' => $data['bobot'],
                        ]);
                    }
                }
            }

            // Simpan kriteria baru (hanya jika perhitungan belum diisi user)
            if (!$perhitungan->is_completed && $request->has('kriterias_new')) {
                foreach ($request->kriterias_new as $data) {
                    if (!empty($data['nama']) && isset($data['bobot'])) {
                        $perhitungan->kriteria()->create([
                            'nama' => $data['nama'],
                            'bobot' => $data['bobot'],
                        ]);
                    }
                }
            }

            // Hapus kriteria (admin selalu boleh)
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
            // Log::error('Error saat update Perhitungan Admin: ' . $e->getMessage());
            return redirect()->back()->withInput()->with('error', 'Terjadi kesalahan saat memperbarui perhitungan. Silakan coba lagi.');
        }
    }

    /**
     * Menghapus data perhitungan.
     */
    public function destroy($id)
    {
        $perhitungan = Perhitungan::findOrFail($id);
        // Sesuai permintaan, admin bisa menghapus perhitungan kapan saja
        $perhitungan->kriteria()->delete(); // Hapus kriteria terkait dulu
        $perhitungan->alternatif()->delete(); // Hapus alternatif terkait dulu (jika ada relasi cascade, ini mungkin tidak perlu)
        $perhitungan->delete(); 
        return redirect()->route('admin.perhitungan.index')->with('success', 'Perhitungan dan semua data terkait berhasil dihapus.');
    }
    
    public function cetakHasilPdf($id)
    {
        // getMfepDetailsForAdmin() akan mengembalikan array:
        // ['perhitungan' => $objekPerhitungan, 'matriksTernormalisasi' => $arrayMatriks, 'hasilAkhir' => $arrayHasil]
        // atau null jika perhitungan tidak ditemukan/belum selesai.
        $dataPerhitunganLengkap = $this->getMfepDetailsForAdmin($id);

        // Pengecekan apakah data perhitungan valid dan sudah selesai
        if (!$dataPerhitunganLengkap || !$dataPerhitunganLengkap['perhitungan']) { 
            return redirect()->route('admin.perhitungan.index')->with('error', 'Perhitungan tidak ditemukan untuk dicetak.');
        }
        
        $perhitungan = $dataPerhitunganLengkap['perhitungan']; // Ambil objek perhitungan

        // Pengecekan tambahan jika perhitungan belum diisi atau tidak ada hasil akhir (alternatif)
        if (!$perhitungan->is_completed || empty($dataPerhitunganLengkap['hasilAkhir'])) {
            return redirect()->route('admin.perhitungan.index')->with('error', 'Perhitungan belum diisi oleh user atau tidak memiliki hasil untuk dicetak.');
        }

        // Urutkan $hasilAkhir berdasarkan NAMA secara alfabetis untuk lampiran
        $hasilAkhirSortedByName = collect($dataPerhitunganLengkap['hasilAkhir'])->sortBy('nama')->values()->all();
        
        // Siapkan data tanggal dan tahun untuk view PDF
        $carbonSekarang = Carbon::now()->setTimezone('Asia/Jakarta');
        $tahunSekarang = $carbonSekarang->isoFormat('YYYY');
        $tanggalSuratLengkap = $carbonSekarang->locale('id_ID')->isoFormat('D MMMM<y_bin_46>');

        // Data yang akan dikirim ke view PDF
        $pdfData = [
            'perhitungan' => $perhitungan, // Mengirim objek Perhitungan
            'hasilAkhirSortedByName' => $hasilAkhirSortedByName, // Hasil yang sudah diurutkan nama
            'tahunSekarang' => $tahunSekarang, // Tahun saat ini (misal "2025")
            'tanggalSurat' => $tanggalSuratLengkap, // Tanggal lengkap (misal "5 Juni 2025")
            // Anda tidak mengirim matriksTernormalisasi karena template terakhir tidak menggunakannya
        ];

        // Pastikan nama view ini sesuai dengan file Blade template PDF Anda
        // Contoh sebelumnya adalah 'admin.perhitungan.surat_keterangan_hasil_seleksi'
        // Jika Anda menggunakan 'pdf_template_hasil', sesuaikan di sini.
        $pdf = PDF::loadView('admin.perhitungan.pdf_template_hasil', $pdfData); 
        
        $namaPerhitunganSlug = \Illuminate\Support\Str::slug($perhitungan->nama);
        // Nama file PDF juga menggunakan $tahunSekarang
        $namaFile = 'SK-Hasil-Seleksi-' . $namaPerhitunganSlug . '-' . $tahunSekarang . '.pdf';
        
        return $pdf->stream($namaFile);
    }
}