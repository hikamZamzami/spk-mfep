<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Keterangan Hasil Seleksi: {{ $perhitungan->nama }}</title>
    <style>
        body { 
            font-family: 'Times New Roman', Times, serif; 
            font-size: 12px; 
            color: #000000; 
        }
        
        /* Memberi ruang di bagian atas setiap halaman untuk header */
        @page {
            margin: 50mm 25mm 20mm 25mm; /* Atas, Kanan, Bawah, Kiri */
        }

        /* Mengatur kop surat sebagai header tetap yang berulang */
        .kop-surat {
            position: fixed;
            top: -30mm; /* Posisikan di paling atas halaman fisik */
            left: 0mm;
            right: 0mm;

            text-align: center;
            border-bottom: 3px double #000000;
            padding-bottom: 10px;
            overflow: auto;
        }

        /* Menghapus padding/margin tambahan dari <main> agar tidak tumpang tindih */
        main {
            padding-top: 0; 
            margin-top: 0;
        }

        .kop-surat .logo { margin-left: 20px; float: left; width: 85px; height: 85px; }
        .kop-surat .logo img { max-width: 100%; max-height: 100%; }
        .kop-surat .text-kop { margin-left: 35px; text-align: center; }
        .kop-surat h2, .kop-surat h3, .kop-surat p { margin: 0; line-height: 1.3; }
        .kop-surat h2 { font-size: 18px; font-weight: bold; }
        .kop-surat h3 { font-size: 16px; font-weight: bold; }
        .kop-surat p { font-size: 11px; }
        .clear { clear: both; }
        .page-break { page-break-after: always; }
        
        .nomor-surat-container { margin-bottom: 20px; overflow: auto; }
        .nomor-surat-container .nomor-hal { float: left; width: 60%; }
        .nomor-surat-container .tanggal-surat { float: right; width: 40%; text-align: right; }
        .kepada-yth { margin-bottom: 20px; }
        .isi-surat { margin-bottom: 15px; line-height: 1.6; text-align: justify; }
        .isi-surat p { margin-top: 0; margin-bottom: 10px; text-indent: 40px;}
        .salam { margin-bottom: 10px; }
        .footer-tanda-tangan { margin-top: 40px; width: 100%; page-break-inside: avoid; }
        .footer-tanda-tangan .posisi { text-align: center; width: 45%; margin-left: 55%; margin-bottom: 60px; }
        .lampiran-title { text-align: center; font-size: 13px; font-weight: bold; margin-bottom: 5px; text-transform: uppercase; line-height: 1.4; }
        .table-lampiran { width: 100%; border-collapse: collapse; margin-top: 20px; font-size: 9px; }
        .table-lampiran th, .table-lampiran td { border: 1px solid #000000; padding: 4px; text-align: left; vertical-align: middle; }
        .table-lampiran th { font-weight: bold; text-align: center; }
        .text-center { text-align: center; }
        .catatan { margin-top: 20px; font-size: 10px; page-break-inside: avoid; }
        .catatan strong { font-size: 11px; }
        .catatan ul { padding-left: 15px; margin: 5px 0 0 0; list-style-type: none; }
        .catatan li { margin-bottom: 3px; }
    </style>
</head>
<body>
    {{-- Kop surat HANYA diletakkan SATU KALI di sini --}}
    <div class="kop-surat">
        <div class="logo">
            <img src="{{ public_path('logo_pondok.png') }}" alt="Logo">
        </div>
        <div class="text-kop">
            <h3>YAYASAN WAHID HASYIM</h3>
            <h2>PONDOK PESANTREN LUHUR WAHID HASYIM SEMARANG</h2>
            <p>Alamat: Jl. Menoreh Tengah II/ 14 Sampangan Semarang</p>
            <p>Telp. 081246635177 - Email: pplwhpsemarang@gmail.com</p>
        </div>
        <div class="clear"></div>
    </div>

    {{-- Semua konten lainnya dibungkus dalam tag <main> --}}
    <main>
        {{-- BAGIAN SURAT UTAMA --}}
        <div class="nomor-surat-container">
            <div class="nomor-hal">
                Nomor &nbsp;&nbsp;&nbsp;&nbsp;: 01/SK-PSB/PPLWH/{{ $perhitungan->updated_at->format('m/Y') }}<br>
                Lampiran : 1 (satu) Berkas<br>
                Perihal &nbsp;&nbsp;&nbsp;&nbsp;: Pemberitahuan Hasil Seleksi Santri Baru
            </div>
            <div class="tanggal-surat">
                Semarang, {{ $tanggalSurat }}
            </div>
            <div class="clear"></div>
        </div>
        <div class="kepada-yth">
            Kepada Yth.<br>
            Calon Santri Baru dan Orang Tua/Wali Santri<br>
            Di Tempat
        </div>
        <div class="salam">
            <i>Assalamu’alaikum Warahmatullahi Wabarakatuh.</i>
        </div>
        <div class="isi-surat">
            <p>Segala puji bagi Allah SWT yang telah melimpahkan rahmat dan hidayah-Nya. Shalawat serta salam semoga senantiasa tercurahkan kepada junjungan kita Nabi Agung Muhammad SAW.</p>
            <p>Berdasarkan hasil proses seleksi penerimaan santri baru Pondok Pesantren Luhur Wahid Hasyim (PPLWH) Semarang untuk tahun ajaran {{ $perhitungan->updated_at->format('Y') }}/{{ $perhitungan->updated_at->addYear()->format('Y') }}, bersama ini Panitia Penerimaan Santri Baru menyampaikan hasil keputusan seleksi yang daftar namanya tercantum pada lampiran surat ini.</p>
            <p>Bagi calon santri yang dinyatakan Lolos, informasi mengenai proses daftar ulang akan disampaikan secara terpisah. Demikian surat keterangan hasil seleksi ini kami sampaikan. Atas segala perhatiannya, kami haturkan terima kasih.</p>
        </div>
        <div class="salam">
            <i>Wassalamu’alaikum Warahmatullahi Wabarakatuh.</i>
        </div>
        <div class="footer-tanda-tangan">
            <div class="posisi">
                Mengetahui,<br>
                Direktur<br>
                Pondok Pesantren Luhur Wahid Hasyim Semarang
                <br><br><br><br><br><br>
                <strong>KH. Kholid Masyhari, M.S.I</strong>
            </div>
            <div class="clear"></div>
        </div>

        <div class="page-break"></div>

        {{-- BAGIAN LAMPIRAN --}}
        <div class="lampiran-title">LAMPIRAN SURAT KEPUTUSAN HASIL SELEKSI</div>
        <div class="lampiran-title">PENERIMAAN SANTRI BARU {{ $perhitungan->nama }}</div>
        <div class="lampiran-title">PONDOK PESANTREN LUHUR WAHID HASYIM SEMARANG</div>
        <div class="lampiran-title">TAHUN AJARAN {{ $perhitungan->updated_at->format('Y') }}/{{ $perhitungan->updated_at->addYear()->format('Y') }}</div>

        <table class="table-lampiran">
            <thead>
                <tr>
                    <th rowspan="2" style="width: 3%;">No</th>
                    <th rowspan="2">Nama Calon Santri</th>
                    <th colspan="{{ $kriteriaList->count() }}">Nilai Tes</th>
                    <th rowspan="2" style="width: 10%;">Nilai Akhir</th>
                    <th rowspan="2" style="width: 12%;">Status</th>
                </tr>
                <tr>
                    @foreach($kriteriaList as $kriteria)
                        <th style="font-size: 8px;">{{ $kriteria->nama }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($semuaSantri as $index => $santri)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $santri['nama'] }}</td>
                    @foreach($kriteriaList as $kriteria)
                        <td class="text-center">{{ $santri['nilai_mentah'][$kriteria->id] ?? '-' }}</td>
                    @endforeach
                    <td class="text-center">
                        @if(isset($santri['nilai_total']))
                            {{ number_format($santri['nilai_total'], 4) }}
                        @else
                            -
                        @endif
                    </td>
                    <td class="text-center"><strong>{{ $santri['status_kelulusan'] }}</strong></td>
                </tr>
                @empty
                <tr>
                    <td colspan="{{ $kriteriaList->count() + 4 }}" class="text-center">Tidak ada data peserta.</td>
                </tr>
                @endforelse
            </tbody>
        </table>

        <div class="catatan">
            <strong>Catatan:</strong>
            <ul>
                <li><strong>Lolos:</strong> Dinyatakan diterima dan berhak melanjutkan ke tahap daftar ulang.</li>
                <li><strong>Tidak Lolos:</strong> Telah mengikuti seluruh proses seleksi namun berada di luar kuota penerimaan yang ditetapkan.</li>
                <li>
                    <strong>Gugur:</strong> Dinyatakan tidak memenuhi syarat karena ada nilai tes yang tidak mencapai batas minimum (passing grade) yang ditetapkan, yaitu:
                    <ul style="padding-left: 15px; margin-top: 5px;">
                        @foreach($kriteriaList as $kriteria)
                            @if($kriteria->passing_grade > 0)
                                <li>{{ $kriteria->nama }}: <strong>{{ $kriteria->passing_grade }}</strong></li>
                            @endif
                        @endforeach
                    </ul>
                </li>
            </ul>
        </div>

        <div class="footer-tanda-tangan" style="margin-top: 30px;">
            <div class="posisi" style="font-size:11px;">
                Ditetapkan di Semarang<br>
                Pada Tanggal {{ $tanggalSurat }}<br>
                Direktur<br>
                Pondok Pesantren Luhur Wahid Hasyim Semarang
                <br><br><br><br><br><br>
                <strong>KH. Kholid Masyhari, M.S.I</strong>
            </div>
            <div class="clear"></div>
        </div>
    </main>
</body>
</html>