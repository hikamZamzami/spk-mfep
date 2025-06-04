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
        @page {
            margin: 20mm 25mm 20mm 25mm; /* Atas, Kanan, Bawah, Kiri */
        }
        .kop-surat {
            text-align: center;
            border-bottom: 1px solid #000000;
            vertical-align: middle;
            padding-bottom: 10px;
            margin-bottom: 20px;
            overflow: auto; 
        }
        .kop-surat .logo {
            float: left;
            margin-right: 5px;
            width: 75px; 
            height: 75px;
            /* background-color: #eee; /* Placeholder jika tidak ada logo */
            /* text-align:center; line-height:70px; */
        }
        .kop-surat .logo img {
            max-width: 100%;
            max-height: 100%;
        }
        .kop-surat .text-kop {
            float: right;
            margin-left: 80px;
            vertical-align: middle;
            display: inline-block; 
            text-align: center;
        }
        .kop-surat h2, .kop-surat h3, .kop-surat p {
            margin: 0;
            line-height: 1.3;
        }
        .kop-surat h2 { font-size: 18px; font-weight: bold; }
        .kop-surat h3 { font-size: 16px; font-weight: bold; }
        .kop-surat p { font-size: 11px; }

        .clear { clear: both; }

        .nomor-surat-container {
            margin-bottom: 20px;
            overflow: auto; /* Untuk clear float jika ada elemen float */
        }
        .nomor-surat-container .nomor-hal {
            float: left;
            width: 60%;
        }
        .nomor-surat-container .tanggal-surat {
            float: right;
            width: 40%;
            text-align: right;
        }


        .kepada-yth {
            margin-bottom: 20px;
        }

        .isi-surat {
            margin-bottom: 15px;
            line-height: 1.6; 
            text-align: justify;
        }
        .isi-surat p {
            margin-top: 0;
            margin-bottom: 10px;
        }
        
        .salam { margin-bottom: 10px; }

        .footer-tanda-tangan {
            margin-top: 40px;
            width: 100%;
        }
        .footer-tanda-tangan .posisi {
            text-align: center;
            width: 45%; 
            margin-left: 55%; /* Dorong ke kanan */
            margin-bottom: 60px; 
        }
        
        .page-break {
            page-break-after: always;
        }

        /* Gaya untuk Lampiran */
        .lampiran-header {
            text-align: left; /* Rata kiri untuk "Lampiran : ..." */
            font-size: 12px;
            margin-bottom: 15px;
        }
        .lampiran-title {
            text-align: center;
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 5px;
            text-transform: uppercase;
        }
        .lampiran-subtitle {
            text-align: center;
            font-size: 12px;
            margin-bottom: 20px;
        }
        .table-lampiran { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .table-lampiran th, .table-lampiran td { 
            border: 1px solid #000000; 
            padding: 6px; 
            text-align: left; 
            font-size:11px; 
            vertical-align: top;
        }
        .table-lampiran th { 
            background-color: #ffffff; 
            font-weight: bold; 
            text-align: center;
        }
    </style>
</head>
<body>
    {{-- BAGIAN SURAT UTAMA --}}
    <div class="kop-surat">
        <div class="logo">
            <img src="{{ public_path('logo_pondok.png') }}" alt="Logo Pondok">
        </div>
        <div class="text-kop">
            <h3>YAYASAN WAHID HASYIM</h3>
            <h2>PONDOK PESANTREN LUHUR WAHID HASYIM SEMARANG</h2>
            <p>Alamat: Jl. Raya Contoh No. 123, Kel. Contoh, Kec. Contoh, Kota Semarang, Jawa Tengah</p>
            <p>Telp. (024) XXX XXX - Email: info@wahidhasyim.ponpes.id</p>
        </div>
        <div class="clear"></div>
    </div>

    <div class="nomor-surat-container">
        <div class="nomor-hal">
            Nomor &nbsp;&nbsp;&nbsp;&nbsp;: 01/SK-PSB/PPLWH/{{ $perhitungan->updated_at->setTimezone('Asia/Jakarta')->format('m') }}/{{ $perhitungan->updated_at->setTimezone('Asia/Jakarta')->format('Y') }} <br>
            Lampiran : 1 (satu)<br>
            Perihal &nbsp;&nbsp;&nbsp;&nbsp;: Pemberitahuan Hasil Seleksi Santri Baru
        </div>
        <div class="tanggal-surat">
            Semarang, {{ \Carbon\Carbon::now()->setTimezone('Asia/Jakarta')->locale('id_ID')->isoFormat('D MMMM YYYY') }}
        </div>
        <div class="clear"></div>
    </div>

    <div class="kepada-yth">
        Kepada Yth.<br>
        Calon Santri Baru dan Orang Tua/Wali Santri<br>
        Pondok Pesantren Luhur Wahid Hasyim Semarang<br>
        Di Tempat
    </div>

    <div class="salam">
        <i>Assalamu’alaikum Warahmatullahi Wabarakatuh.</i>
    </div>
    
    <div class="isi-surat">
        <p>Segala puji bagi Allah SWT yang telah melimpahkan rahmat, taufiq, serta hidayah-Nya kepada kita semua. Shalawat serta salam semoga senantiasa tercurahkan kepada junjungan kita Nabi Agung Muhammad SAW, beserta keluarga, sahabat, dan para pengikutnya hingga akhir zaman.</p>
        
        <p>Berdasarkan hasil proses seleksi penerimaan santri baru Pondok Pesantren Luhur Wahid Hasyim (PPLWH) Semarang untuk tahun ajaran {{ $perhitungan->updated_at->setTimezone('Asia/Jakarta')->format('Y') }}/{{ $perhitungan->updated_at->setTimezone('Asia/Jakarta')->addYear()->format('Y') }}, bersama ini Panitia Penerimaan Santri Baru menyampaikan hasil keputusan seleksi.</p>
        
        <p>Proses seleksi telah dilaksanakan secara objektif dan komprehensif berdasarkan kriteria-kriteria yang telah ditetapkan, yang antara lain meliputi: [Sebutkan beberapa kriteria utama secara umum, contoh: Tes Potensi Akademik, Tes Baca Al-Qur'an, dan Wawancara]. Hal ini dilakukan guna menjamin kualitas proses penerimaan serta untuk menjaring calon santri yang memiliki potensi terbaik dan kesungguhan dalam menempuh pendidikan di lingkungan pesantren.</p>
        
        <p>Adapun daftar nama calon santri baru yang dinyatakan Lolos dan Tidak Lolos seleksi, tercantum pada lampiran yang merupakan bagian tidak terpisahkan dari surat keterangan ini.</p>

        <p>Bagi calon santri yang dinyatakan diterima, informasi mengenai proses daftar ulang dan ketentuan lainnya akan disampaikan secara terpisah atau dapat dilihat pada media sosial resmi Pondok Pesantren.</p>
        
        <p>Demikian surat keterangan hasil seleksi ini kami sampaikan untuk dapat diketahui dan dipergunakan sebagaimana mestinya. Atas segala perhatian dan kerjasamanya, kami haturkan terima kasih.</p>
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
            <strong>Dr. KH. M. Syaifuddin, MA</strong>
        </div>
        <div class="clear"></div>
    </div>

    {{-- AKHIR BAGIAN SURAT UTAMA --}}

    <div class="page-break"></div>

    {{-- BAGIAN LAMPIRAN --}}
    <div class="kop-surat">
        <div class="logo">
            <img src="{{ public_path('logo_pondok.png') }}" alt="Logo Pondok">
        </div>
        <div class="text-kop">
            <h3>YAYASAN WAHID HASYIM</h3>
            <h2>PONDOK PESANTREN LUHUR WAHID HASYIM SEMARANG</h2>
            <p>Alamat: Jl. Raya Contoh No. 123, Kel. Contoh, Kec. Contoh, Kota Semarang, Jawa Tengah</p>
            <p>Telp. (024) XXX XXX - Email: info@wahidhasyim.ponpes.id</p>
        </div>
        <div class="clear"></div>
    </div>

    <div class="lampiran-title">DAFTAR HASIL SELEKSI PENERIMAAN SANTRI BARU</div>
    <div class="lampiran-title">PONDOK PESANTREN LUHUR WAHID HASYIM SEMARANG</div>
    <div class="lampiran-title">{{ $perhitungan->nama }}</div>
    <div class="lampiran-title">TAHUN AJARAN {{ $perhitungan->updated_at->setTimezone('Asia/Jakarta')->format('Y') }}/{{ $perhitungan->updated_at->setTimezone('Asia/Jakarta')->addYear()->format('Y') }}</div>

    <div class="table-container">
        <table class="table-lampiran">
            <thead>
                <tr>
                    <th style="width: 3%;">No</th>
                    <th class="text-start">Nama Calon Santri</th>
                    <th style="width: 25%;" class="text-center">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($hasilAkhirSortedByName as $index => $hasil)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="text-start">{{ $hasil['nama'] }}</td>
                    <td class="text-center">
                        {{ $hasil['status_kelulusan'] }}
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="3" class="text-center">Tidak ada data peserta.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="footer-tanda-tangan" style="margin-top: 30px;">
         <div class="posisi" style="font-size:11px;">
            Ditetapkan di Semarang<br>
            Pada Tanggal {{ \Carbon\Carbon::now()->setTimezone('Asia/Jakarta')->locale('id_ID')->isoFormat('D MMMM YYYY') }}<br>
            Direktur<br>
            Pondok Pesantren Luhur Wahid Hasyim Semarang
            <br><br><br><br><br><br>
            <strong>Dr. KH. M. Syaifuddin, MA</strong>
        </div>
        <div class="clear"></div>
    </div>
    {{-- AKHIR BAGIAN LAMPIRAN --}}

</body>
</html>