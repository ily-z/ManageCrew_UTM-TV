<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Division;
use App\Models\User;
use Illuminate\Database\Seeder;

class StaffDummySeeder extends Seeder
{
    public function run(): void
    {
        $divisi = Division::pluck('id', 'slug');

        $admin = [
            'Ahmad Fauzi', 'Bella Safitri', 'Candra Wijaya', 'Dian Puspita', 'Eko Prasetyo',
            'Fitri Handayani', 'Gilang Ramadhan', 'Hana Maharani', 'Indra Kusuma', 'Jasmine Aulia',
        ];

        $staffAhli = [
            ['nama' => 'Kurnia Sandi', 'slug' => 'reporter'],
            ['nama' => 'Lestari Wulandari', 'slug' => 'host'],
            ['nama' => 'Muhammad Rizal', 'slug' => 'editor'],
            ['nama' => 'Nadia Salsabila', 'slug' => 'desain-grafis'],
            ['nama' => 'Oki Setiawan', 'slug' => 'content-creator'],
            ['nama' => 'Putri Anggraini', 'slug' => 'media-sosial'],
            ['nama' => 'Qori Hidayat', 'slug' => 'web-it'],
            ['nama' => 'Rina Marlina', 'slug' => 'administrasi-kerjasama'],
            ['nama' => 'Surya Pratama', 'slug' => 'campers'],
            ['nama' => 'Tika Rahmawati', 'slug' => 'reporter'],
        ];

        $staffMuda = [
            ['nama' => 'Umar Abdurrahman', 'slug' => 'reporter'],
            ['nama' => 'Vina Oktaviani', 'slug' => 'host'],
            ['nama' => 'Wahyu Nugroho', 'slug' => 'editor'],
            ['nama' => 'Xena Larasati', 'slug' => 'desain-grafis'],
            ['nama' => 'Yoga Saputra', 'slug' => 'content-creator'],
            ['nama' => 'Zahra Amelia', 'slug' => 'media-sosial'],
            ['nama' => 'Arif Budiman', 'slug' => 'web-it'],
            ['nama' => 'Bunga Citra', 'slug' => 'administrasi-kerjasama'],
            ['nama' => 'Dimas Anggara', 'slug' => 'campers'],
            ['nama' => 'Elsa Pitaloka', 'slug' => 'reporter'],
        ];

        $jurusan = ['Ilmu Komunikasi', 'Broadcasting', 'Desain Komunikasi Visual', 'Sistem Informasi', 'Sastra Indonesia'];

        foreach ($admin as $i => $nama) {
            User::updateOrCreate(
                ['email' => 'dummy.admin'.($i + 1).'@redaksi.test'],
                [
                    'name' => $nama,
                    'password' => 'password',
                    'role' => UserRole::Admin,
                    'no_induk' => 'ADM'.str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT),
                    'divisi' => null,
                    'divisi_id' => null,
                    'angkatan' => (string) (2020 + ($i % 5)),
                    'jurusan' => $jurusan[$i % count($jurusan)],
                    'no_hp' => '0812'.str_pad((string) (10000000 + $i), 8, '0', STR_PAD_LEFT),
                    'status_aktif' => true,
                    'email_verified_at' => now(),
                ]
            );
        }

        foreach ($staffAhli as $i => $row) {
            User::updateOrCreate(
                ['email' => 'dummy.ahli'.($i + 1).'@redaksi.test'],
                [
                    'name' => $row['nama'],
                    'password' => 'password',
                    'role' => UserRole::StaffAhli,
                    'no_induk' => 'SAP'.str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT),
                    'divisi' => Division::find($divisi[$row['slug']])?->nama,
                    'divisi_id' => $divisi[$row['slug']] ?? null,
                    'angkatan' => (string) (2020 + ($i % 5)),
                    'jurusan' => $jurusan[$i % count($jurusan)],
                    'no_hp' => '0813'.str_pad((string) (10000000 + $i), 8, '0', STR_PAD_LEFT),
                    'status_aktif' => true,
                    'email_verified_at' => now(),
                ]
            );
        }

        foreach ($staffMuda as $i => $row) {
            User::updateOrCreate(
                ['email' => 'dummy.muda'.($i + 1).'@redaksi.test'],
                [
                    'name' => $row['nama'],
                    'password' => 'password',
                    'role' => UserRole::StaffMuda,
                    'no_induk' => 'SMD'.str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT),
                    'divisi' => Division::find($divisi[$row['slug']])?->nama,
                    'divisi_id' => $divisi[$row['slug']] ?? null,
                    'angkatan' => (string) (2022 + ($i % 4)),
                    'jurusan' => $jurusan[$i % count($jurusan)],
                    'no_hp' => '0814'.str_pad((string) (10000000 + $i), 8, '0', STR_PAD_LEFT),
                    'status_aktif' => true,
                    'email_verified_at' => now(),
                ]
            );
        }
    }
}
