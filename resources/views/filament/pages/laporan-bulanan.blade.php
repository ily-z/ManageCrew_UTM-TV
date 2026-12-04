<x-filament-panels::page>
    <x-filament::section>
        <div class="mb-4">
            <h2 class="text-base font-semibold text-gray-950 dark:text-white">Filter laporan</h2>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                Periode memakai kalender Asia/Jakarta. Filter divisi diterapkan setelah peringkat organisasi dihitung.
            </p>
        </div>

        <form method="GET" action="{{ url()->current() }}" class="flex flex-wrap items-end gap-3">
            <div class="grid gap-1.5">
                <label for="bulan" class="text-sm font-medium text-gray-950 dark:text-white">Periode</label>
                <x-filament::input.wrapper class="w-56">
                    <x-filament::input id="bulan" type="month" name="bulan" value="{{ $this->bulan }}" />
                </x-filament::input.wrapper>
            </div>

            <div class="grid gap-1.5">
                <label for="divisi_id" class="text-sm font-medium text-gray-950 dark:text-white">Divisi</label>
                <x-filament::input.wrapper class="w-64">
                    <x-filament::input.select id="divisi_id" name="divisi_id">
                        <option value="">Semua divisi</option>
                        @foreach ($divisiOptions ?? [] as $id => $nama)
                            <option value="{{ $id }}" @selected((string) $id === (string) $this->divisiId)>{{ $nama }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>

            <x-filament::button type="submit">Tampilkan</x-filament::button>
        </form>
    </x-filament::section>

    <x-filament::section>
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h2 class="text-lg font-semibold text-gray-950 dark:text-white">Realisasi {{ $this->getBulanLabel() }}</h2>
            <span class="text-xs tabular-nums text-gray-500 dark:text-gray-400">{{ $awal }} — {{ $akhir }} · {{ $zona }}</span>
        </div>
        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
            Angka produksi dihitung per tanggal kegiatan, batal tidak ikut. Satu liputan dengan banyak jobdesk tetap dihitung satu.
        </p>
    </x-filament::section>

    @php
        $statistik = [
            ['label' => 'Liputan', 'nilai' => $produksi['liputan'] ?? 0],
            ['label' => 'Podcast', 'nilai' => $produksi['podcast'] ?? 0],
            ['label' => 'Konten', 'nilai' => $produksi['ngonten'] ?? 0],
            ['label' => 'Kerjasama', 'nilai' => $produksi['kerjasama'] ?? 0],
            ['label' => 'Lainnya', 'nilai' => $produksi['lainnya'] ?? 0],
            ['label' => 'Total Crew Aktif', 'nilai' => $totalCrew],
            ['label' => 'Evaluasi Terisi', 'nilai' => $evaluasi],
        ];
    @endphp

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-7">
        @foreach ($statistik as $stat)
            <x-filament::section>
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ $stat['label'] }}</p>
                <p class="mt-1 text-2xl font-bold tabular-nums text-gray-950 dark:text-white">{{ $stat['nilai'] }}</p>
            </x-filament::section>
        @endforeach
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-filament::section heading="Klasemen (aktif)">
            @if ($klasemen->isEmpty())
                <p class="text-sm text-gray-500 dark:text-gray-400">Belum ada crew dengan poin pada periode ini.</p>
            @else
                <div class="hidden overflow-x-auto sm:block">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-gray-200 text-left text-xs uppercase tracking-wide text-gray-500 dark:border-white/10 dark:text-gray-400">
                                <th class="py-2 pr-2 font-semibold">Peringkat</th>
                                <th class="py-2 pr-2 font-semibold">Crew</th>
                                <th class="py-2 pr-2 font-semibold">Divisi</th>
                                <th class="py-2 text-right font-semibold">Poin</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($klasemen as $row)
                                <tr class="border-b border-gray-100 last:border-0 dark:border-white/5">
                                    <td class="py-2.5 pr-2 font-semibold tabular-nums text-gray-700 dark:text-gray-300">#{{ $row['peringkat'] }}</td>
                                    <td class="py-2.5 pr-2 font-medium text-gray-950 dark:text-white">{{ $row['user']->name }}</td>
                                    <td class="py-2.5 pr-2 text-gray-500 dark:text-gray-400">{{ $row['user']->divisiRelasi?->nama ?? '-' }}</td>
                                    <td class="py-2.5 text-right font-semibold tabular-nums text-gray-950 dark:text-white">{{ $row['poin'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <ul class="space-y-2 sm:hidden">
                    @foreach ($klasemen as $row)
                        <li class="rounded-xl bg-gray-50 p-3 ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10">
                            <div class="flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="truncate text-sm font-medium text-gray-950 dark:text-white">{{ $row['user']->name }}</div>
                                    <div class="truncate text-xs text-gray-500 dark:text-gray-400">{{ $row['user']->divisiRelasi?->nama ?? '-' }}</div>
                                </div>
                                <div class="shrink-0 text-right">
                                    <div class="text-sm font-semibold tabular-nums text-gray-950 dark:text-white">{{ $row['poin'] }} poin</div>
                                    <div class="text-[11px] font-medium text-gray-500 dark:text-gray-400">Peringkat #{{ $row['peringkat'] }}</div>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>

                <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Poin sama mendapat peringkat sama.</p>
            @endif
        </x-filament::section>

        <x-filament::section heading="Belum ada poin (tidak aktif)">
            <p class="mb-2 text-xs text-gray-500 dark:text-gray-400">Crew aktif dengan nol poin pada periode ini.</p>
            @if ($tidakAktif->isEmpty())
                <p class="text-sm text-gray-500 dark:text-gray-400">Semua crew aktif memiliki poin.</p>
            @else
                <ul class="list-inside list-disc space-y-1 text-sm text-gray-700 dark:text-gray-300">
                    @foreach ($tidakAktif as $row)
                        <li>{{ $row['user']->name }} <span class="text-gray-500 dark:text-gray-400">· {{ $row['user']->divisiRelasi?->nama ?? '-' }}</span></li>
                    @endforeach
                </ul>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
