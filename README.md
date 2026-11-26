# Sistem Manajemen Crew UTM TV

Aplikasi operasional redaksi berbahasa Indonesia: jadwal piket, absensi dengan foto dan lokasi, kegiatan/produksi dengan slot jobdesk dan rolling crew, logbook, poin, serta evaluasi bulanan.

Spesifikasi dan batasan produk: [`AGENTS.md`](AGENTS.md).

## Tech Stack

| Bagian | Teknologi |
|---|---|
| Panel Super Admin | Laravel 12 + Filament v4 (`/superadmin`) |
| Panel Admin | Laravel 12 + Filament v4 (`/admin`) |
| Panel Staff Ahli | Laravel 12 + Filament v4 (`/staff-ahli`) |
| Web app crew | React 19 + React Router, dibundel Vite (`/staff-muda`) |
| API | Laravel Sanctum (cookie sesi SPA, stateful) - `routes/api.php` |
| Database | MySQL/MariaDB (produksi); SQLite untuk default `.env.example` dan tes |
| Auth | Satu halaman `/login`; redirect otomatis sesuai peran |
| Auth crew | Google OAuth (Socialite) + fallback email/password untuk dev |
| Ekspor | XLSX/CSV (maatwebsite/excel) + halaman cetak PDF via browser |

### URL per peran

| Peran | URL awal |
|---|---|
| Super Admin | `/superadmin` |
| Admin / Pimred / Redaktur | `/admin` |
| Staff Ahli / Koordinator | `/staff-ahli` |
| Staff Muda / Crew | `/staff-muda` |

Menu Filament difilter di server melalui `App\Support\PanelMenu`; setiap peran hanya bisa membuka panelnya sendiri.

## Modul yang sudah berjalan

- **Absensi piket & kegiatan**: form Hadir/Izin/Sakit. Hadir wajib foto + lokasi; Izin/Sakit wajib keterangan + bukti. Kunci permintaan mencegah kiriman ganda. Batas waktu, status terlambat, dan Alfa otomatis lewat scheduler.
- **Poin**: piket Hadir +2, kegiatan Hadir +3, logbook penugasan disetujui +10, logbook harian +3 (maksimal sekali per tanggal lokal). Koreksi absensi menyesuaikan saldo dalam transaksi yang sama.
- **Logbook**: Draf → Dikirim → Disetujui / Perlu revisi. Koordinator memeriksa antrean per divisi; crew memperbaiki entri yang sama. Versi lama tidak bisa diputuskan setelah isi berubah.
- **Produksi & rolling**: slot jobdesk per kegiatan, penugasan crew per slot, ganti crew (rolling) dengan draf logbook baru, pembatalan, dan antrean notifikasi WA/email. Satu penugasan aktif per slot dijaga di basis data.
- **Dashboard & evaluasi**: ringkasan crew/koordinator, klasemen, rincian sumber poin, evaluasi bulanan, dan ekspor absensi bulanan.

## Struktur

```
app/
├── Console/Commands/        # absensi:mark-alpa
├── Enums/                   # StatusAbsensi, StatusLogbook, StatusNotifikasi, UserRole, dll
├── Exports/                 # AbsensiExport (xlsx/csv)
├── Filament/
│   ├── Resources/           # Users, StaffAhli, StaffMuda, JadwalPiket, Kegiatan, Liputan, Agenda,
│   │                        # Logbook, EvaluasiBulanan, AbsensiPiket/Kegiatan, Nilai, Poin
│   ├── Pages/               # TambahStaff, LaporanBulanan
│   └── Widgets/             # ringkasan dashboard
├── Http/Controllers/
│   ├── Admin/               # ekspor & cetak rekap absensi
│   └── Api/                 # Auth, Absensi, Anggota, Logbook, Profil
├── Jobs/                    # KirimNotifikasiPenugasan
├── Models/                  # Kegiatan, ProduksiSlot, Penugasan, Logbook, PoinMutasi, dll
├── Observers/               # sinkron baris absensi saat jadwal/kegiatan berubah
├── Providers/Filament/      # BaseRedaksiPanelProvider + 3 panel peran
├── Services/                # AbsensiService, ProduksiService, LogbookService, PoinService,
│                            # NotifikasiService
└── Support/                 # PanelMenu (matriks menu per peran)
resources/js/                # SPA crew (beranda, absen, izin, logbook, poin, profil)
resources/views/app.blade.php
routes/api.php               # endpoint crew
routes/console.php           # scheduler: mark-alpa tiap 30 menit
```

## Setup (Windows/XAMPP)

```bash
composer install
# Buat database 'utmtv3', atur .env, lalu:
php artisan migrate --seed
php artisan storage:link
npm install
npm run build
php artisan serve
php artisan schedule:work   # terminal terpisah
php artisan queue:work      # terminal terpisah: notifikasi penugasan
```

Akun demo (password semua `password`):

| Email | Peran |
|---|---|
| `admin@redaksi.test` | Super Admin |
| `pimred@redaksi.test` | Admin |
| `redaktur@redaksi.test` | Admin |
| `koordinator@redaksi.test` | Staff Ahli Reporter |
| `budi@redaksi.test`, `sari@redaksi.test`, `dewi@redaksi.test`, `rizki@redaksi.test`, `nina@redaksi.test` | Staff Muda |

## Alur utama

1. **Login**: semua peran masuk lewat `/login`. Server mengarahkan ke `/superadmin`, `/admin`, `/staff-ahli`, atau `/staff-muda`.
2. **Crew absen**: buka `/staff-muda` → kartu sesi hari ini → tombol Absen → pilih status → foto/lokasi (Hadir) atau keterangan/bukti (Izin/Sakit) → Kirim. Status dan waktu terima tampil pada kartu yang sama.
3. **Crew logbook**: dari tugas terdekat, buka Logbook → isi hasil kerja dan tautan/lampiran → kirim. Jika diminta revisi, perbaiki entri yang sama.
4. **Staff Ahli**: antrean logbook menampilkan kiriman tertua lebih dahulu, dengan filter divisi/status/anggota. Setujui atau minta revisi disertai catatan. Staff Ahli hanya melihat Staff Muda divisinya.
5. **Admin produksi**: buat kegiatan → tentukan slot jobdesk → buka tab "Penugasan & Rolling" → pilih crew per slot. Ganti crew akan mengakhiri penugasan lama, membuat draf logbook baru, dan mengantrekan notifikasi.
6. **Super Admin**: mengelola pengguna, jadwal, kegiatan, produksi, ekspor, dan realisasi bulanan.

## Notifikasi

Pengiriman WA/email memakai adapter lokal (tercatat di log) agar pengembangan tidak memerlukan penyedia eksternal. Worker memeriksa versi penugasan sebelum mengirim; notifikasi untuk penugasan yang sudah di-rolling ditandai `dilewati`.

## Google OAuth

1. Buat OAuth Client ID (Web application) di Google Cloud Console.
2. Redirect URI: `http://localhost:8000/api/auth/google/callback`
3. Isi `.env`:

```env
GOOGLE_CLIENT_ID=xxxx.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=xxxx
GOOGLE_REDIRECT_URI=http://localhost:8000/api/auth/google/callback
FRONTEND_URL=http://localhost:5173
```

Selama kredensial belum diisi, login email/password tetap tersedia untuk crew.

## Pengujian

```bash
php artisan test --compact
vendor/bin/pint --test
npm run build
```

Tes memakai SQLite in-memory dan data fiktif. Cakupan saat ini mencakup absensi (kirim ganda, di luar jadwal, izin), poin, logbook, penugasan/rolling termasuk penolakan tautan logbook lama dan notifikasi kedaluwarsa, serta pembatasan panel dan menu per peran.

## Development

```bash
npm run dev        # vite dev server :5173 dengan proxy /api ke :8000
php artisan serve  # backend
```

Atau tanpa vite dev server: `npm run build` sekali, akses semuanya lewat `http://localhost:8000`.
