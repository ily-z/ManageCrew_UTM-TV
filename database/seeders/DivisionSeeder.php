<?php

namespace Database\Seeders;

use App\Models\Division;
use Illuminate\Database\Seeder;

class DivisionSeeder extends Seeder
{
    public function run(): void
    {
        $divisi = [
            ['nama' => 'Administrasi & Kerjasama', 'slug' => 'administrasi-kerjasama'],
            ['nama' => 'Media Sosial', 'slug' => 'media-sosial'],
            ['nama' => 'Host', 'slug' => 'host'],
            ['nama' => 'Content Creator', 'slug' => 'content-creator'],
            ['nama' => 'Desain Grafis', 'slug' => 'desain-grafis'],
            ['nama' => 'Campers', 'slug' => 'campers'],
            ['nama' => 'Editor', 'slug' => 'editor'],
            ['nama' => 'Web & IT', 'slug' => 'web-it'],
            ['nama' => 'Reporter', 'slug' => 'reporter'],
        ];

        foreach ($divisi as $row) {
            Division::updateOrCreate(['slug' => $row['slug']], [...$row, 'aktif' => true]);
        }
    }
}
