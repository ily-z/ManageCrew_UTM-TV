<x-filament-widgets::widget>
    @php
        $badgePeringkat = fn (int $peringkat): string => match (true) {
            $peringkat === 1 => 'bg-amber-100 text-amber-800 ring-amber-600/20 dark:bg-amber-400/15 dark:text-amber-200 dark:ring-amber-400/25',
            $peringkat === 2 => 'bg-slate-200 text-slate-700 ring-slate-500/20 dark:bg-white/10 dark:text-slate-200 dark:ring-white/15',
            $peringkat === 3 => 'bg-orange-100 text-orange-800 ring-orange-600/20 dark:bg-orange-400/15 dark:text-orange-200 dark:ring-orange-400/25',
            default => 'bg-gray-100 text-gray-600 ring-gray-950/5 dark:bg-white/5 dark:text-gray-300 dark:ring-white/10',
        };
        $maxPoin = max(1, (int) $rows->max('poin'));
        $persen = fn (int $poin): int => (int) round(min(100, max(0, $poin)) / $maxPoin * 100);
    @endphp

    <x-filament::section :description="$catatan">
        <x-slot name="heading">
            <span class="flex flex-wrap items-baseline gap-x-2 gap-y-0.5">
                <span>Klasemen {{ $lingkup }}</span>
                <span class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ $bulan }}</span>
            </span>
        </x-slot>

        <x-slot name="afterHeader">
            @if ($rows->isNotEmpty())
                <div class="hidden items-center gap-2 sm:flex">
                    <span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600 dark:bg-white/10 dark:text-gray-300">
                        {{ $rows->count() }} crew
                    </span>
                    <span class="inline-flex items-center rounded-full bg-primary-50 px-2.5 py-1 text-xs font-semibold text-primary-700 ring-1 ring-inset ring-primary-600/20 dark:bg-primary-400/10 dark:text-primary-300 dark:ring-primary-400/25">
                        {{ number_format($rows->sum('poin'), 0, ',', '.') }} poin
                    </span>
                </div>
            @endif
        </x-slot>

        @if ($rows->isEmpty())
            <div class="flex flex-col items-center justify-center rounded-xl bg-gray-50 px-4 py-10 text-center ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10">
                <span class="flex size-11 items-center justify-center rounded-full bg-white text-gray-400 ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10">
                    <x-filament::icon icon="heroicon-o-users" class="size-5" />
                </span>
                <p class="mt-3 text-sm font-medium text-gray-700 dark:text-gray-200">Belum ada crew aktif</p>
                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">Klasemen muncul setelah crew aktif terdaftar pada periode ini.</p>
            </div>
        @else
            <div class="hidden overflow-hidden rounded-xl ring-1 ring-gray-950/5 md:block dark:ring-white/10">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-white/5">
                        <tr class="text-left text-[11px] font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                            <th class="w-16 px-4 py-2.5">Peringkat</th>
                            <th class="px-4 py-2.5">Nama</th>
                            <th class="px-4 py-2.5">Divisi</th>
                            <th class="px-4 py-2.5 text-right">Poin</th>
                            <th class="px-4 py-2.5">Evaluasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                        @foreach ($rows as $row)
                            <tr class="align-middle transition-colors hover:bg-gray-50/70 dark:hover:bg-white/[0.03]">
                                <td class="px-4 py-3">
                                    <span class="inline-flex min-w-9 items-center justify-center rounded-full px-2 py-0.5 text-xs font-semibold tabular-nums ring-1 ring-inset {{ $badgePeringkat($row['peringkat']) }}">
                                        #{{ $row['peringkat'] }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-gray-100 text-[11px] font-semibold text-gray-600 dark:bg-white/10 dark:text-gray-200">
                                            {{ $row['inisial'] }}
                                        </span>
                                        <span class="truncate font-medium text-gray-950 dark:text-white">{{ $row['nama'] }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="text-gray-500 dark:text-gray-400">{{ $row['user']->divisiRelasi?->nama ?? '-' }}</span>
                                </td>
                        <td class="px-4 py-3 text-right">
                            <span class="font-semibold tabular-nums text-gray-950 dark:text-white">{{ $row['poin'] }}</span>
                            <span class="ml-1 text-xs text-gray-500 dark:text-gray-400">poin</span>
                            <div class="mt-1.5 h-1 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-white/10" role="presentation">
                                <div class="h-full rounded-full bg-primary-500 transition-[width] dark:bg-primary-400" style="width: {{ $persen($row['poin']) }}%"></div>
                            </div>
                        </td>
                                <td class="px-4 py-3">
                                    @if ($row['evaluasi'])
                                        <span class="line-clamp-2 text-xs leading-relaxed text-gray-600 dark:text-gray-300">{{ $potongCatatan($row['evaluasi']->catatan) }}</span>
                                    @else
                                        <span class="inline-flex items-center rounded-md bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-500 dark:bg-white/5 dark:text-gray-400">Belum dievaluasi</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="space-y-2 md:hidden">
                @foreach ($rows as $row)
                    <div class="rounded-xl bg-gray-50 p-3 ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10">
                        <div class="flex items-center gap-3">
                            <span class="inline-flex min-w-9 items-center justify-center rounded-full px-2 py-0.5 text-xs font-semibold tabular-nums ring-1 ring-inset {{ $badgePeringkat($row['peringkat']) }}">
                                #{{ $row['peringkat'] }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="truncate text-sm font-medium text-gray-950 dark:text-white">{{ $row['nama'] }}</div>
                                <div class="truncate text-xs text-gray-500 dark:text-gray-400">{{ $row['user']->divisiRelasi?->nama ?? '-' }}</div>
                            </div>
                                <div class="shrink-0 text-right">
                                    <div class="text-sm font-semibold tabular-nums text-gray-950 dark:text-white">{{ $row['poin'] }}</div>
                                    <div class="text-[11px] font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">poin</div>
                                    <div class="mt-1.5 h-1 w-16 overflow-hidden rounded-full bg-gray-100 dark:bg-white/10" role="presentation">
                                        <div class="h-full rounded-full bg-primary-500 dark:bg-primary-400" style="width: {{ $persen($row['poin']) }}%"></div>
                                    </div>
                                </div>
                        </div>
                        <div class="mt-2 border-t border-gray-200/70 pt-2 text-xs dark:border-white/10">
                            @if ($row['evaluasi'])
                                <span class="line-clamp-2 leading-relaxed text-gray-600 dark:text-gray-300">{{ $potongCatatan($row['evaluasi']->catatan) }}</span>
                            @else
                                <span class="text-gray-500 dark:text-gray-400">Belum dievaluasi</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">Poin sama mendapat peringkat sama · Zona waktu {{ $zona }}.</p>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
