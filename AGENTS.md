# Pedoman agent lokal | Sistem Manajemen Crew UTM TV

Bangun aplikasi operasional berbahasa Indonesia. Crew harus bisa membuka ponsel, melihat tugas hari ini, mengirim absensi, dan mengetahui apakah kirimannya berhasil. Koordinator harus bisa menemukan logbook yang menunggu keputusan. Admin harus bisa menjelaskan asal setiap angka di laporan bulanan.

## Mulai dari pekerjaan pengguna

| Pengguna membuka aplikasi untuk… | Layar pertama | Kapan pekerjaan selesai |
|---|---|---|
| Absen sebelum piket | “Hari ini” menampilkan sesi yang sedang terbuka, jam tutup, dan tombol “Absen piket”. Jika ada dua sesi, tampilkan nama dan jam masing-masing. | Crew melihat status dan waktu penerimaan pada kartu sesi yang sama. |
| Melaporkan hasil liputan | Dari detail tugas, “Isi logbook” membuka draf dengan produksi, jobdesk, dan nama crew sudah terisi. | Crew melihat “Menunggu pemeriksaan”. Jika perlu revisi, tautan membuka catatan dan draf yang sama. |
| Memeriksa hasil kerja | Antrean koordinator langsung menampilkan kiriman yang menunggu, tertua dahulu. | Setelah keputusan tersimpan, kembali ke posisi dan filter antrean sebelumnya. |
| Mengganti crew | Dari jadwal produksi, admin memilih slot dan pengganti. Tampilkan nama lama, nama baru, dan jadwal sebelum menyimpan. | Jadwal langsung menunjukkan pemegang slot terbaru dan status pemberitahuannya. |

### Aturan layar ponsel

- Target alur absensi setelah login adalah dua layar: Hari ini dan formulir. Buka formulir dengan satu ketukan. Ambil nama, jadwal dan divisi dari sesi. Tampilkan hanya kolom yang sesuai dengan pilihan Hadir, Izin, atau Sakit. Minta lokasi hanya untuk Hadir.
- Beri tahu syarat foto sebelum membuka kamera. Tampilkan pratinjau dengan pilihan ganti. Prioritaskan tombol “Kirim absensi” yang mudah dijangkau satu tangan. Gunakan target sentuh proyek minimal 44 × 44 piksel CSS untuk aksi utama. Periksa tombol tetap terlihat saat keyboard terbuka.
- Saat mengirim, pertahankan isian di memori halaman. Jika jaringan putus setelah pengguna menekan kirim, cek catatan di server saat tersambung lagi. Tampilkan waktu terima jika sudah tersimpan. Jika belum, tawarkan kirim ulang dengan kunci permintaan yang sama. Setelah halaman dimuat ulang, ambil status dari server sebelum meminta foto baru.
- Gunakan daftar ringkas di ponsel dan tabel di desktop. Sediakan detail saat baris dibuka. Uji lebar 320, 360 dan 1280 piksel, teks diperbesar, keyboard, dan pembaca layar. Pengguna harus bisa menyelesaikan absensi tanpa menggeser halaman ke samping.
- Cek kemudahan penggunaan dengan meminta seorang crew mencoba absen dari beranda tanpa arahan. Catat kolom yang harus diisi ulang, titik saat ia berhenti, dan apakah ia tahu kirimannya berhasil. Perbaiki hambatan yang ditemukan sebelum menambah fitur.

## Cara bekerja di repositori

1. Baca README, manifest, lockfile, skema, migrasi, contoh konfigurasi, dan perintah CI sebelum memilih teknologi. Pertahankan pola yang sudah berfungsi. Untuk proyek baru, pilihan awal yang disarankan ialah satu aplikasi Next.js dengan TypeScript, PostgreSQL, penyimpanan objek privat, dan worker notifikasi. Sesuaikan dengan hosting dan kemampuan pengelola.
2. Kerjakan satu alur dari layar sampai basis data dan pengujian. Mulai dengan login, jadwal piket, absensi hadir, lalu cek perubahan poin dari akun crew. Gunakan akun dan bukti fiktif untuk pengembangan lokal.
3. Tempatkan aturan akses, transisi status, dan perhitungan poin di server. Gunakan aturan yang sama untuk halaman, API, ekspor, dan pekerjaan latar. Ambil identitas pelaku dari sesi yang terverifikasi.
4. Jalankan migrasi di basis data pengujian, lint, pemeriksaan tipe, tes terkait, dan build melalui perintah repo. Laporkan perintah yang dijalankan, hasilnya, serta pemeriksaan yang masih tertunda. Gunakan adapter lokal untuk menguji WA dan email.

## Peran dan batas akses

Daftarkan sembilan bagian sebagai data awal yang bisa dikelola: Administrasi & Kerjasama, Media Sosial, Host, Content Creator, Desain Grafis, Campers, Editor, Web & IT, dan Reporter. Simpan jabatan Pimpinan Redaksi (Pimred) dan Redaktur terpisah dari nama bagian.

| Peran | Data yang boleh dilihat | Tindakan |
|---|---|---|
| Admin Utama | Dashboard organisasi, data crew, absensi, tugas, serta riwayat logbook dan evaluasi semua divisi | Kelola jadwal, kegiatan, jobdesk, penugasan, koreksi absensi dan ekspor. Akses logbook serta evaluasi hanya baca. |
| Pimred dan Redaktur | Dashboard bagian, antrean dan riwayat semua divisi | Beri catatan dan evaluasi bulanan untuk semua crew. Hak menyetujui lintas divisi mengikuti keputusan redaksi di bawah. |
| Koordinator bagian | Anggota, antrean logbook, posisi anggota di klasemen utama, dan evaluasi bagiannya | Setujui logbook anggota, minta revisi dengan catatan, beri catatan anggota dan evaluasi bulanan. |
| Crew | Jadwal, tugas, absensi, logbook, catatan, poin dan posisi milik sendiri | Kirim absensi, isi logbook, perbaiki isian yang dikembalikan. |

Periksa cakupan setiap kali server membaca atau mengubah objek, termasuk saat membuka lampiran. Perubahan ID di URL, filter divisi, atau parameter ekspor harus tetap melewati pemeriksaan yang sama. Pisahkan izin melihat, menilai, menyetujui, dan mengekspor. Simpan divisi penanggung jawab pada penugasan agar perpindahan anggota tidak mengubah riwayat produksi.

## Alur operasional

### Dashboard

- Admin memilih periode dan melihat total Liputan, Kerjasama, Podcast, Konten, total crew, serta klasemen teraktif dan tidak aktif. Pakai ID produksi unik per kategori agar satu liputan dengan lima jobdesk tetap terhitung satu. Tampilkan periode dan arti angka. Opsi informasi tambahan yang berguna ialah piket hari ini dan jadwal produksi terdekat.
- Koordinator melihat jumlah anggota, jumlah logbook menunggu pemeriksaan, anggota di klasemen utama beserta peringkat organisasi, dan anggota yang mendapat evaluasi. Terapkan filter divisi setelah menghitung peringkat organisasi. Beri Pimred dan Redaktur pemilih semua divisi.
- Crew melihat saldo, rincian sumber poin, dan peringkat pribadi pada periode yang sama. Kirim hanya data yang diperlukan oleh layar tersebut.

### Absensi piket dan kegiatan

1. Admin menyusun jadwal piket mingguan dengan hari, crew, jam buka/tutup dan tanggal berlaku. Bentuk sesi per tanggal sesuai zona waktu redaksi. Kunci unik jadwal dan tanggal mencegah sesi ganda saat proses terulang. Perubahan jadwal berlaku untuk sesi mendatang.
2. Untuk rapat atau kegiatan lain, admin membuat sesi bertanggal dan menetapkan pesertanya. Server memeriksa peserta, waktu server dan status sesi sebelum menerima absensi. Simpan satu catatan per pasangan sesi dan crew.
3. Hadir memerlukan foto dan lokasi saat kirim. Izin atau Sakit memerlukan keterangan dan bukti. Minta akses kamera/lokasi saat diperlukan. Jika lokasi ditolak, pertahankan isian, jelaskan cara mencoba lagi, dan tampilkan status belum terkirim.
4. Bedakan “Belum absen” saat sesi terbuka dari “Alfa” setelah sesi selesai. Admin bisa mengoreksi ke Alfa, Izin, atau Sakit. Simpan pelaku, alasan, waktu, status lama dan baru, kemudian sesuaikan poin dalam transaksi yang sama.
5. Sediakan PDF siap cetak dan CSV untuk masing-masing jenis absensi per bulan. Gunakan filter, zona waktu, serta sumber data yang sama. Cantumkan periode, nama, divisi, tanggal, sesi, status dan subtotal. Keluarkan koordinat, foto dan bukti sakit dari laporan standar. Tangani teks masukan yang dapat dibaca spreadsheet sebagai rumus.

### Produksi, rolling dan notifikasi

- Admin membuat produksi dengan kategori, judul, jadwal dan divisi, menentukan slot jobdesk, lalu memilih crew per slot. Dukung tambah, lihat, ubah, ganti, dan batalkan tugas. Untuk dua kamerawan, buat dua slot dengan jobdesk yang sama.
- Buat penugasan, draf logbook terkait, dan antrean notifikasi dalam satu transaksi. Saat rolling, akhiri penugasan lama dan buat penugasan baru di slot yang sama. Jaga satu penugasan aktif per slot dengan batasan di basis data. Jika dua admin mengganti slot bersamaan, simpan satu perubahan dan minta admin lain memuat ulang.
- Segera hilangkan tugas lama dari daftar aktif crew sebelumnya dan tolak pengiriman baru melalui tautan lama. Crew pengganti mendapat draf kosong. Simpan karya, keputusan dan poin historis atas nama pemiliknya.
- Kirim notifikasi WA/email melalui worker setelah transaksi berhasil. Isi pesan dengan judul, jobdesk, waktu, dan tautan login. Simpan status per penerima, kanal dan versi tugas. Periksa versi sebelum mengirim. Jika penyedia gagal, tugas tetap terlihat di aplikasi dan worker menjadwalkan percobaan ulang. Gunakan kunci idempotensi penyedia jika tersedia dan catat hasil yang belum pasti.

### Logbook dan evaluasi

- Buat satu logbook penugasan per penugasan. Crew mengisi hasil kerja dan tautan atau lampiran yang relevan. Crew membuat logbook aktivitas harian sendiri dengan tanggal, uraian aktivitas dan hasil.
- Gunakan alur Draf → Dikirim → Disetujui atau Perlu revisi. Wajibkan catatan saat meminta revisi. Crew memperbaiki dan mengirim ulang entri yang sama. Simpan versi serta nama pemeriksa. Tolak keputusan atas versi lama apabila isi sudah berubah.
- Beri koordinator antrean dengan filter divisi, status dan anggota. Tampilkan isi dan catatan sebelumnya pada layar pemeriksaan. Untuk evaluasi bulanan, simpan bulan, crew, penilai, catatan dan waktu pembaruan. Crew dapat membaca umpan balik miliknya.

### Poin dan klasemen

| Sumber | Pemicu pencatatan | Poin |
|---|---|---:|
| Piket redaksi | Absensi berstatus Hadir | 2 |
| Kegiatan | Absensi berstatus Hadir | 3 |
| Logbook penugasan | Pemeriksa menyetujui | 10 |
| Logbook harian | Kiriman harian memenuhi aturan produk di bawah | 3 |

Simpan mutasi poin dengan crew, jenis sumber, ID sumber, versi transisi, nilai dan periode efektif. Gunakan kunci unik per peristiwa. Hitung selisih terhadap hak poin sebelumnya dalam transaksi terkunci. Contoh: Hadir piket memberi +2, koreksi menjadi Sakit memberi -2, dan mengulang permintaan koreksi menghasilkan saldo yang sama. Logbook penugasan yang disetujui dua kali tetap bernilai 10. Gunakan periode sumber untuk koreksi laporan dan simpan waktu koreksi untuk audit.

## Data dan operasi

| Kelompok data | Relasi atau batasan utama |
|---|---|
| Pengguna, peran, divisi, keanggotaan | Riwayat masa keanggotaan, status akun aktif, penugasan peran |
| Jadwal, sesi, peserta, absensi, lampiran privat | Peserta unik per sesi, satu absensi per peserta, bukti terikat pemilik dan tujuan |
| Produksi, slot jobdesk, penugasan | Kategori produksi, riwayat pemegang slot, versi perubahan |
| Logbook, versi isian, hasil pemeriksaan, evaluasi | Penulis, divisi penanggung jawab, versi yang diperiksa, periode evaluasi |
| Mutasi poin, antrean pesan, audit | Referensi peristiwa unik, status pengiriman, pelaku dan waktu koreksi |

Gunakan migrasi berversi, foreign key, paginasi, dan indeks untuk antrean per divisi/status serta rekap per periode. Simpan waktu kejadian dalam UTC dan hitung batas hari/bulan dalam zona redaksi. Simpan kredensial di konfigurasi server. Validasi ukuran dan isi berkas, batasi akses berdasarkan tujuan, dan gunakan tautan unduh berumur pendek. Hindari mencatat lokasi, lampiran sakit, atau token di log aplikasi. Tetapkan masa simpan bersama pengelola sebelum memakai bukti asli. Uji pemulihan cadangan pada lingkungan terpisah.

## Kode dan fungsi yang mudah dipelihara

Pakai satu formulir absensi dengan jenis sesi sebagai masukan. Gunakan satu fungsi server untuk menyimpan kehadiran piket dan kegiatan. Fungsi mengambil pelaku dari sesi login, memeriksa kepesertaan dan batas waktu, memvalidasi bukti sesuai status, lalu mencatat absensi beserta perubahan poin dalam satu transaksi. Sediakan satu definisi untuk bobot poin. Dashboard, ekspor, dan tampilan crew membaca hasil yang sama.

Untuk tiap perubahan, cari fungsi dan komponen yang sudah melayani alur serupa. Pertahankan modul per pekerjaan redaksi seperti absensi, produksi atau logbook. Pisahkan pengiriman WA/email dari transaksi produksi. Pertahankan API yang dipakai layar lama ketika menambah kolom, isi data lama melalui migrasi, dan uji pembacaan catatan sebelum serta sesudah perubahan. Tambahkan dependensi ketika fungsi bawaan atau pustaka yang sudah dipakai belum memenuhi kebutuhan konkret.

## Performa yang dapat diuji

| Jalur | Cara menjaga kecepatan | Bukti yang dikumpulkan |
|---|---|---|
| Beranda crew | Kirim sesi aktif dan tugas terdekat lebih dahulu. Muat riwayat, grafik dan pustaka PDF ketika dibuka. Tetapkan dimensi gambar agar tombol tetap di tempat. | Rekam ukuran transfer dan waktu tampil pada build produksi lokal, cache kosong, ponsel kelas menengah atau simulasi CPU dan jaringan 4G terbatas. Catat profil uji agar perbandingan bisa diulang. |
| Kirim foto | Perkecil foto besar sebelum unggah jika hasilnya tetap terbaca. Validasi ulang ukuran dan isi di server. Gunakan kembali unggahan yang sudah tervalidasi dan masih terikat ke pemilik serta sesi saat kirim ulang. | Uji foto kamera besar di ponsel, lalu putuskan jaringan setelah unggah. Bandingkan ukuran transfer dan jumlah unggahan. |
| Antrean logbook | Ambil satu halaman dengan kolom yang ditampilkan. Ambil nama crew dan divisi dalam kueri gabungan atau batch. | Bandingkan jumlah kueri untuk 5 dan 25 entri. Pertambahan baris dalam satu halaman seharusnya tidak memicu kueri tambahan per anggota. |
| Laporan bulanan | Gunakan agregasi basis data dan baca CSV bertahap. Jika PDF melampaui batas waktu permintaan pada hosting, proses melalui worker dan tampilkan statusnya. | Uji ekspor ketika crew sedang absen. Periksa waktu respons absensi dan kesesuaian subtotal dengan CSV. |

Target performa web pada persentil ke-75 kunjungan ponsel: konten utama tampil (LCP) ≤ 2,5 detik, respons interaksi (INP) ≤ 200 milidetik, dan pergeseran tata letak (CLS) ≤ 0,1. Sebelum ada trafik, simpan hasil uji lokal sebagai patokan awal. Setelah rilis, bandingkan metrik lapangan secara agregat tanpa merekam isi formulir atau identitas crew. [Acuan Web Vitals](https://web.dev/articles/vitals)

## Keamanan untuk akun crew dan data redaksi

- Gunakan autentikasi dan manajemen sesi dari framework atau penyedia identitas proyek. Untuk sesi berbasis cookie, gunakan HTTPS, Secure, HttpOnly, SameSite sesuai alur login, dan perlindungan CSRF bawaan pada operasi perubahan. Batasi percobaan login. Kedaluwarsakan sesi di server saat logout. Terapkan perubahan hak pada permintaan berikutnya.
- Tolak tindakan secara bawaan sampai server memastikan pelaku berhak atas objek dan operasi. Gunakan daftar kolom masukan yang diizinkan, kueri berparameter, dan render catatan crew sebagai teks. Hitung poin, peran, serta status persetujuan di server. [Panduan otorisasi OWASP](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html)
- Tetapkan jenis dan batas ukuran per tujuan unggahan. Cek isi berkas di server, beri nama internal acak, simpan privat, lalu ikat ID unggahan ke crew serta sesi. Hapus metadata foto yang tidak diperlukan. Bersihkan unggahan sementara yang kedaluwarsa. [Panduan unggahan OWASP](https://cheatsheetseries.owasp.org/cheatsheets/File_Upload_Cheat_Sheet.html)
- Pada ponsel bersama, simpan foto, koordinat dan bukti sakit hanya selama dibutuhkan. Jangan menyalinnya ke penyimpanan persisten browser, cache offline, URL, atau analitik. Gunakan Cache-Control: no-store untuk respons sensitif. Bersihkan data antarmuka saat pengguna keluar.
- Uji dengan dua akun dan data fiktif. Crew B harus ditolak saat membaca bukti milik A. Koordinator yang dicabut kewenangannya harus ditolak saat menyimpan keputusan dari tab lama. Setelah keluar dan masuk sebagai akun lain pada ponsel yang sama, tombol Kembali tidak boleh menampilkan bukti akun sebelumnya. Uji juga penolakan berkas melebihi batas dan percobaan kirim ulang sesudah sesi ditutup. Permintaan ulang yang identik untuk absensi yang sudah sah cukup mengembalikan hasil tersimpan setelah otorisasi ulang.

## Keputusan awal yang perlu divalidasi redaksi

| Hal yang belum dirinci | Asumsi kerja untuk prototipe |
|---|---|
| Hak persetujuan Pimred dan Redaktur | Baca dan evaluasi lintas divisi. Persetujuan memerlukan wewenang pemeriksa yang diberikan eksplisit untuk divisi terkait. |
| Poin harian | Beri 3 saat pertama dikirim, maksimal sekali per crew per tanggal lokal. Gabungkan beberapa aktivitas dalam satu entri harian. Revisi tidak menambah poin. |
| Periode dan status tidak aktif | Gunakan bulan kalender Asia/Jakarta. Untuk prototipe, tampilkan anggota aktif dengan nol poin pada klasemen tidak aktif. Sebutkan definisi di layar. Poin sama mendapat peringkat sama. |
| Rekap dashboard | Hitung produksi per tanggal kegiatan, kecualikan produksi batal. Tampilkan total crew sebagai jumlah akun crew aktif saat laporan dilihat. |
| Alfa, radius lokasi dan batas waktu | Bentuk Alfa setelah sesi ditutup bagi peserta tanpa absensi. Catat lokasi Hadir tanpa menerapkan radius. Sediakan pengaturan jam per sesi. |

## Urutan implementasi dan bukti selesai

| Tahap | Skenario yang harus lulus melalui aplikasi |
|---|---|
| 1. Akun, divisi, piket, poin | Crew terjadwal mengirim foto dan lokasi lalu melihat +2. Crew lain tidak bisa absen untuk sesi tersebut. Dua kiriman serentak menghasilkan satu absensi. |
| 2. Kegiatan, koreksi, laporan | Hadir rapat memberi +3. Koreksi ke Sakit memperbarui saldo. PDF dan CSV menampilkan jumlah yang sama, termasuk sesi di batas akhir bulan. |
| 3. Produksi dan rolling | Admin mengganti A dengan B. B mendapat tugas dan draf. A kehilangan akses kirim. Simulasikan kegagalan WA, lalu periksa tugas tetap tersimpan. |
| 4. Pemeriksaan dan evaluasi | Crew mengirim, koordinator meminta revisi, crew memperbaiki, koordinator menyetujui. Hasilnya +10. Uji pula logbook harian, batas +3, serta akses evaluasi pribadi. |
| 5. Dashboard dan akses | Dengan data dua divisi, cocokkan angka dashboard dengan rincian. Uji penolakan lintas divisi melalui API dan unduhan. Pastikan admin utama tidak bisa menyetujui logbook dan crew hanya menerima peringkat dirinya. |

## Skill GitHub untuk agent lokal

Pilih skill sesuai pekerjaan. Angka popularitas berikut adalah bintang repositori induk yang ditampilkan GitHub saat panduan disusun, dibulatkan. Satu repositori memuat beberapa skill. Gunakan kecocokan tugas dan hasil pengujian untuk menilai pilihan.

| Skill dan sumber | Bintang repo | Kapan dipakai | Hasil yang diperiksa |
|---|---:|---|---|
| [frontend-design, Anthropic](https://github.com/anthropics/skills/tree/main/skills/frontend-design) | sekitar 200 ribu | Saat menyusun halaman pertama crew dan dashboard redaksi | Hierarki tindakan jelas pada ponsel dan desktop |
| [webapp-testing, Anthropic](https://github.com/anthropics/skills/tree/main/skills/webapp-testing) | sekitar 200 ribu | Saat alur sudah berjalan lokal dan siap diuji dengan Playwright | Bukti alur absen, revisi, rolling dan pembatasan akses dari browser |
| [web-design-guidelines, Vercel](https://github.com/vercel-labs/agent-skills/tree/main/skills/web-design-guidelines) | sekitar 34,8 ribu | Saat meninjau komponen form, dialog foto dan tabel | Daftar masalah antarmuka per lokasi kode serta verifikasi setelah perbaikan |
| [supabase-postgres-best-practices, Supabase](https://github.com/supabase/agent-skills/tree/main/skills/supabase-postgres-best-practices) | sekitar 3,1 ribu | Saat proyek memakai PostgreSQL dan agent mengubah skema, indeks atau kueri klasemen | Migrasi teruji, batasan data benar, dan rencana kueri pada data uji |

## Instruksi skill siap pakai

Bagian berikut mengadaptasi instruksi empat skill di atas ke alur UTM TV dalam bahasa Indonesia. Baca bagian yang sesuai saat mengerjakan tugas. Semua langkah inti di bawah bisa diikuti langsung dari file ini.

### frontend-design | Rancang satu layar kerja

1. Tentukan siapa yang membuka layar, apa yang dia cari, dan tindakan pertamanya. Untuk crew yang tiba di redaksi, letakkan jadwal hari ini, jam tutup, dan tombol “Absen piket” dalam satu kelompok. Untuk koordinator, dahulukan logbook tertua yang menunggu keputusan.
2. Ambil warna dan tipografi dari aset redaksi yang tersedia. Tetapkan peran warna untuk teks, latar, aksi, berhasil, dan kesalahan. Gunakan ukuran dan jarak untuk membedakan judul produksi, jobdesk, serta waktu. Pastikan status tetap terbaca saat warna dihilangkan.
3. Isi rancangan dengan contoh realistis: judul liputan panjang, dua shift pada hari yang sama, dan crew tanpa tugas. Periksa apakah tindakan yang tepat masih mudah ditemukan untuk ketiganya.
4. Setelah implementasi, lihat tangkapan layar ponsel dan desktop. Hapus hiasan yang mendorong jadwal atau tindakan utama keluar layar. Serahkan tampilan untuk keadaan normal, kosong, dan gagal beserta cara pulih dari kegagalan.

### web-design-guidelines | Audit antarmuka yang sudah dibuat

1. Telusuri alur absensi hanya dengan keyboard. Periksa urutan fokus, indikator fokus, aktivasi tombol, serta pengembalian fokus ke pemicu setelah dialog foto ditutup.
2. Pakai tombol untuk aksi dan tautan untuk berpindah halaman. Beri tombol ikon nama yang menyatakan tindakan, seperti “Hapus foto”. Hubungkan setiap label dan pesan kesalahan dengan kolomnya.
3. Umumkan hasil unggah dan penyimpanan kepada pembaca layar. Tampilkan pesan “Lokasi belum tersedia” dekat kontrol lokasi. Pastikan pengguna bisa mencoba kembali tanpa memilih ulang foto yang sudah siap.
4. Uji nama panjang, pembesaran teks, dan preferensi gerakan minimal. Pastikan bagian penting tabel dan tombol pengiriman tetap terjangkau. Untuk tiap temuan, catat berkas dan baris, kondisi pemicu, dampak, dan hasil pengujian ulang.

### webapp-testing | Buktikan alur melalui browser lokal

1. Baca perintah pengujian repositori. Jalankan aplikasi dan basis data uji, siapkan satu peserta piket dan satu crew di luar jadwal. Buka halaman melalui Playwright. Gunakan konteks browser terpisah per akun agar sesi tidak bercampur.
2. Tunggu elemen yang dibutuhkan siap, lalu identifikasi kontrol melalui peran dan label yang terlihat. Pada konteks peserta, sediakan foto fiktif serta koordinat simulasi. Catat saldo awal, klik “Kirim absensi”, dan tunggu konfirmasi.
3. Muat ulang. Periksa sesi berstatus Hadir dan saldo naik tepat dua poin. Ulangi pengiriman pada sesi yang sama dan periksa saldo sekali lagi. Jalankan pengujian terpisah untuk penolakan izin lokasi dan kehilangan koneksi saat mengirim.
4. Ulangi pemeriksaan akses dari akun di luar jadwal. Bandingkan hasil aktual dengan hasil yang diharapkan. Saat gagal, simpan langkah reproduksi, galat konsol relevan, serta tangkapan layar berisi data fiktif. Tutup konteks browser dan proses uji yang dibuat.

### supabase-postgres-best-practices | Tinjau perubahan PostgreSQL

1. Nyatakan aturan data sebelum menulis migrasi. Untuk absensi, pasangan sesi dan crew harus unik. Untuk rolling, satu slot hanya memiliki satu pemegang aktif. Sesuaikan contoh berikut dengan skema proyek dan cek duplikat lama sebelum menerapkan indeks.

```sql
CREATE UNIQUE INDEX attendance_session_crew_uq
    ON attendance (session_id, crew_id);

CREATE UNIQUE INDEX assignment_active_slot_uq
    ON assignments (slot_id)
    WHERE ended_at IS NULL;
```

2. Tulis absensi dan mutasi poin dalam satu transaksi. Uji dua permintaan bersamaan menggunakan koneksi terpisah. Jika salah satunya gagal, cek jumlah catatan dan saldo setelah kedua transaksi selesai.
3. Untuk antrean koordinator, ukur kueri dengan data beberapa divisi. Jalankan EXPLAIN (ANALYZE, BUFFERS) pada SELECT di basis data uji. Bandingkan waktu, jumlah baris yang dibaca, dan penggunaan indeks sebelum dan sesudah perubahan. Batasi ukuran halaman hasil.
4. Jika aplikasi menggunakan Row-Level Security, jalankan uji sebagai akun aplikasi biasa untuk pemilik data, koordinator satu divisi, dan koordinator luar divisi. Periksa pula anggaran koneksi worker saat ekspor bulanan berjalan. Sertakan hasil tes isolasi, hasil migrasi, dan pengukuran kueri pada laporan perubahan.

Contoh instruksi pertama untuk agent: “Baca AGENTS.md dan periksa repositori. Implementasikan tahap 1 sampai crew terjadwal bisa absen dan melihat dua poin. Uji dari ponsel, termasuk koneksi putus saat kirim, pengiriman ganda, dan akun di luar jadwal. Laporkan hasil tes, pengukuran performa, serta asumsi yang perlu keputusan redaksi.”
