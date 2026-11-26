<x-filament-panels::page>
    <form method="GET" action="{{ url()->current() }}" class="flex flex-wrap items-end gap-3 rounded-xl bg-white p-4 shadow-sm ring-1 ring-black/5">
        <div>
            <input type="month" name="bulan" value="{{ $this->bulan }}" class="fi-input block rounded-lg border border-gray-300 px-3 py-2 text-sm">
            <p class="mt-1 text-xs text-slate-500">Periode (kalender Asia/Jakarta)</p>
        </div>
        <div>
            <select name="divisi_id" class="fi-select-input block rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm">
                <option value="">Semua divisi</option>
                @foreach ($divisiOptions ?? [] as $id => $nama)
                    <option value="{{ $id }}" @selected((string) $id === (string) $this->divisiId)>{{ $nama }}</option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-slate-500">Filter divisi diterapkan setelah peringkat organisasi dihitung</p>
        </div>
        <button type="submit" class="fi-btn fi-btn-color-primary fi-btn-size-md inline-flex items-center justify-center gap-1.5 rounded-lg px-3.5 py-2 text-sm font-semibold text-white">
            Tampilkan
        </button>
    </form>

    <div class="mt-4 rounded-xl bg-white p-4 shadow-sm ring-1 ring-black/5">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h2 class="text-lg font-semibold text-slate-900">Realisasi {{ $this->getBulanLabel() }}</h2>
            <span class="text-xs text-slate-400">{{ $awal }} — {{ $akhir }} · {{ $zona }}</span>
        </div>
        <p class="mt-1 text-sm text-slate-500">
            Angka produksi dihitung per tanggal kegiatan, batal tidak ikut. Satu liputan dengan banyak jobdesk tetap dihitung satu.
        </p>
    </div>

    <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-7">
        <x-filament::section>
            <p class="text-xs uppercase tracking-wide text-slate-500">Liputan</p>
            <p class="text-2xl font-bold">{{ $produksi['liputan'] ?? 0 }}</p>
        </x-filament::section>
        <x-filament::section>
            <p class="text-xs uppercase tracking-wide text-slate-500">Podcast</p>
            <p class="text-2xl font-bold">{{ $produksi['podcast'] ?? 0 }}</p>
        </x-filament::section>
        <x-filament::section>
            <p class="text-xs uppercase tracking-wide text-slate-500">Konten</p>
            <p class="text-2xl font-bold">{{ $produksi['ngonten'] ?? 0 }}</p>
        </x-filament::section>
        <x-filament::section>
            <p class="text-xs uppercase tracking-wide text-slate-500">Kerjasama</p>
            <p class="text-2xl font-bold">{{ $produksi['kerjasama'] ?? 0 }}</p>
        </x-filament::section>
        <x-filament::section>
            <p class="text-xs uppercase tracking-wide text-slate-500">Lainnya</p>
            <p class="text-2xl font-bold">{{ $produksi['lainnya'] ?? 0 }}</p>
        </x-filament::section>
        <x-filament::section>
            <p class="text-xs uppercase tracking-wide text-slate-500">Total Crew Aktif</p>
            <p class="text-2xl font-bold">{{ $totalCrew }}</p>
        </x-filament::section>
        <x-filament::section>
            <p class="text-xs uppercase tracking-wide text-slate-500">Evaluasi Terisi</p>
            <p class="text-2xl font-bold">{{ $evaluasi }}</p>
        </x-filament::section>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <x-filament::section heading="Klasemen (aktif)">
            @if ($klasemen->isEmpty())
                <p class="text-sm text-slate-400">Belum ada crew dengan poin pada periode ini.</p>
            @else
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 text-left text-xs uppercase tracking-wide text-slate-500">
                            <th class="py-2 pr-2">Peringkat</th>
                            <th class="py-2 pr-2">Crew</th>
                            <th class="py-2 pr-2">Divisi</th>
                            <th class="py-2 text-right">Poin</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($klasemen as $row)
                            <tr class="border-b border-slate-100">
                                <td class="py-2 pr-2 font-semibold text-slate-700">#{{ $row['peringkat'] }}</td>
                                <td class="py-2 pr-2 text-slate-900">{{ $row['user']->name }}</td>
                                <td class="py-2 pr-2 text-slate-500">{{ $row['user']->divisiRelasi?->nama ?? '-' }}</td>
                                <td class="py-2 text-right font-bold tabular-nums">{{ $row['poin'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <p class="mt-2 text-xs text-slate-400">Poin sama mendapat peringkat sama.</p>
            @endif
        </x-filament::section>

        <x-filament::section heading="Belum ada poin (tidak aktif)">
            <p class="mb-2 text-xs text-slate-400">Crew aktif dengan nol poin pada periode ini.</p>
            @if ($tidakAktif->isEmpty())
                <p class="text-sm text-slate-400">Semua crew aktif memiliki poin.</p>
            @else
                <ul class="list-inside list-disc text-sm text-slate-700">
                    @foreach ($tidakAktif as $row)
                        <li class="py-0.5">{{ $row['user']->name }} <span class="text-slate-400">· {{ $row['user']->divisiRelasi?->nama ?? '-' }}</span></li>
                    @endforeach
                </ul>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>