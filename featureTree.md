# Feature Tree - Sistem Manajemen Crew UTM TV

Laravel 12 + Filament v4 (`/superadmin`, `/admin`, `/staff-ahli`) - React 19 SPA (`/staff-muda`) - Sanctum API - MySQL

Spesifikasi produk: `AGENTS.md`.

---

```
Sistem Manajemen Crew UTM TV
|
+-- 1. AUTENTIKASI & IDENTITAS
|   +-- Login tunggal (SPA /login)
|   |   +-- Google OAuth (Socialite)
|   |   +-- Fallback email/password (dev)
|   |   +-- Blokir user status_aktif = false
|   |   +-- Redirect sesuai peran: /superadmin, /admin, /staff-ahli, /staff-muda
|   +-- Sesi & token
|   |   +-- Sanctum cookie sesi stateful
|   |   +-- GET /api/auth/me, POST /api/auth/logout
|   +-- Panel Filament per peran
|   |   +-- /superadmin (super_admin)
|   |   +-- /admin (admin)
|   |   +-- /staff-ahli (staff_ahli)
|   |   +-- Menu difilter server melalui App\Support\PanelMenu
|   +-- Manajemen crew - UserResource (Super Admin)
|       +-- Peran: super_admin, admin, staff_ahli, staff_muda
|       +-- Divisi (9 bagian) + status aktif
|
+-- 2. PENJADWALAN
|   +-- Jadwal piket - JadwalPiketResource (Super Admin, Admin)
|   |   +-- Hari, jam buka/tutup, anggota
|   |   +-- Relation manager absensi per sesi
|   +-- Kegiatan / produksi - KegiatanResource (Super Admin, Admin)
|   |   +-- Kategori, judul, tanggal, lokasi, jam
|   |   +-- Slot jobdesk (Repeater)
|   |   +-- Tab "Penugasan & Rolling"
|   |       +-- Tambah/ganti crew per slot
|   |       +-- Tampilkan crew lama -> baru sebelum simpan
|   |       +-- Batalkan penugasan
|   +-- Liputan - LiputanResource (Super Admin, Admin)
|   +-- Agenda - AgendaResource (Super Admin, Admin)
|   +-- Jadwal saya (SPA /staff-muda)
|       +-- GET /api/beranda
|       +-- GET /api/piket/saya, GET /api/kegiatan/saya
|
+-- 3. ABSENSI PIKET & KEGIATAN
|   +-- Form crew (SPA /staff-muda/absen)
|   |   +-- Hadir: foto (kamera) + lokasi wajib
|   |   +-- Izin/Sakit: keterangan + bukti wajib
|   |   +-- Kunci permintaan (idempotensi kirim ulang)
|   |   +-- Pratinjau foto, ganti foto, status lokasi
|   +-- Server - AbsensiService::kirim()
|   |   +-- Pelaku dari sesi login
|   |   +-- Cek peserta jadwal/kegiatan
|   |   +-- Window: mulai - 60 menit s.d. jam selesai
|   |   +-- Hadir <= 15 menit -> hadir, setelahnya -> terlambat
|   |   +-- Simpan absensi + mutasi poin dalam satu transaksi
|   +-- Koreksi admin
|   |   +-- Alfa/Izin/Sakit/Hadir + alasan + pelaku
|   |   +-- Sesuaikan poin, simpan riwayat koreksi
|   +-- Otomatisasi
|       +-- absensi:mark-alpa tiap 30 menit
|       +-- Observer JadwalPiket/Kegiatan -> syncAbsensiRows()
|           (hanya hapus baris belum_absen, riwayat final aman)
|
+-- 4. IZIN / SAKIT
|   +-- Ajukan dari form absensi (status izin/sakit)
|   +-- Approval koordinator/admin di Filament
|   +-- Riwayat: GET /api/absen/riwayat
|
+-- 5. PRODUKSI & ROLLING
|   +-- ProduksiService::tugaskan()
|   |   +-- Validasi crew aktif + role crew
|   |   +-- Satu penugasan aktif per slot (unique slot_aktif_id)
|   |   +-- Rolling: akhiri lama, versi + 1, buat baru
|   |   +-- Draf logbook kosong untuk crew baru
|   |   +-- Sinkron peserta kegiatan + baris absensi
|   |   +-- Antre notifikasi WA + email setelah commit
|   +-- Crew lama
|   |   +-- Hilang dari daftar peserta dan akses kirim
|   |   +-- Tautan logbook lama ditolak (422)
|   +-- Notifikasi
|       +-- Job KirimNotifikasiPenugasan (retry 3x)
|       +-- Cek versi; penugasan berubah -> dilewati
|       +-- Adapter lokal untuk dev, status per kanal
|
+-- 6. LOGBOOK
|   +-- Crew (SPA /staff-muda/logbook)
|   |   +-- Draf per penugasan, isi hasil kerja + tautan/lampiran
|   |   +-- Kirim -> menunggu pemeriksaan
|   |   +-- Revisi -> perbaiki entri yang sama
|   +-- Logbook harian
|   |   +-- Tanggal, uraian aktivitas, hasil
|   |   +-- +3 poin sekali per tanggal lokal
|   +-- Koordinator (Filament /staff-ahli)
|   |   +-- Antrean tertua dahulu, filter divisi/status/anggota
|   |   +-- Setujui (+10 poin) atau minta revisi + catatan
|   |   +-- Keputusan atas versi lama ditolak
|   +-- Pimred/Redaktur: baca dan evaluasi lintas divisi
|
+-- 7. POIN & KLASEMEN
|   +-- PoinService + PoinMutasi
|   |   +-- Piket hadir +2, kegiatan hadir +3
|   |   +-- Logbook penugasan disetujui +10
|   |   +-- Logbook harian +3 (maks. sekali per tanggal)
|   |   +-- Kunci unik per peristiwa, koreksi menghitung selisih
|   +-- Crew: GET /api/poin/saya (saldo, rincian, peringkat sendiri)
|   +-- Koordinator: anggota + peringkat organisasi
|   +-- Periode: bulan kalender Asia/Jakarta
|
+-- 8. EVALUASI BULANAN
|   +-- EvaluasiBulananResource (Super Admin, Admin, Staff Ahli)
|   +-- Bulan, crew, penilai, catatan, waktu pembaruan
|   +-- Crew: GET /api/evaluasi/saya
|
+-- 9. LAPORAN & EKSPOR
|   +-- GET /superadmin/export/absensi?jenis=piket|kegiatan&format=xlsx|csv
|   +-- GET /superadmin/laporan/absensi (halaman cetak PDF)
|   +-- Filter bulan + zona waktu redaksi
|   +-- Kolom: nama, divisi, tanggal, sesi, status, subtotal
|   +-- Koordinat/foto/bukti tidak masuk laporan standar
|
+-- 10. ANTARMUKA
    +-- / -> landing page publik
    +-- /superadmin -> panel Filament Super Admin
    +-- /admin -> panel Filament Admin
    +-- /staff-ahli -> panel Filament Staff Ahli
    +-- /login -> login tunggal semua peran
    +-- /staff-muda, /staff-muda/absen, /staff-muda/izin,
        /staff-muda/logbook, /staff-muda/nilai, /staff-muda/profil -> SPA React crew
```
