<div class="space-y-5 text-sm text-gray-700 dark:text-gray-300">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Kegiatan</div>
            <div class="mt-0.5 text-base font-semibold text-gray-950 dark:text-white">{{ $logbook->kegiatan?->nama }}</div>
            <div class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                {{ $logbook->kegiatan?->tanggal?->translatedFormat('d F Y') }}
                · {{ $logbook->user?->name }}
                · {{ $logbook->user?->divisiNama() ?? '-' }}
            </div>
        </div>

        <x-filament::badge :color="$logbook->status->getColor()">
            {{ $logbook->status->getLabel() }}
        </x-filament::badge>
    </div>

    <div>
        <div class="text-[11px] font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
            Isi Logbook <span class="font-medium normal-case tracking-normal">· versi {{ $logbook->versi }}</span>
        </div>
        <div class="mt-2 whitespace-pre-line break-words rounded-xl bg-gray-50 p-3 leading-relaxed text-gray-800 ring-1 ring-gray-950/5 dark:bg-white/5 dark:text-gray-200 dark:ring-white/10">{{ $logbook->isi }}</div>
        @if ($logbook->file_lampiran)
            <div class="mt-2 text-xs">
                <a class="font-medium text-primary-600 underline-offset-4 hover:underline dark:text-primary-400" href="{{ url("/api/logbook/{$logbook->id}/lampiran") }}" target="_blank" rel="noopener">
                    Buka lampiran versi {{ $logbook->versi }}
                </a>
            </div>
        @endif
    </div>

    @if ($logbook->catatan_admin)
        <div>
            <div class="text-[11px] font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Catatan Pemeriksa</div>
            <div class="mt-2 rounded-xl bg-danger-50 p-3 text-danger-700 ring-1 ring-danger-600/15 dark:bg-danger-400/10 dark:text-danger-300 dark:ring-danger-400/20">{{ $logbook->catatan_admin }}</div>
        </div>
    @endif

    <dl class="grid grid-cols-2 gap-3 rounded-xl border border-gray-200 p-3 text-xs dark:border-white/10">
        <div>
            <dt class="text-gray-500 dark:text-gray-400">Versi</dt>
            <dd class="mt-0.5 font-medium text-gray-950 dark:text-white">{{ $logbook->versi }}</dd>
        </div>
        <div>
            <dt class="text-gray-500 dark:text-gray-400">Lampiran</dt>
            <dd class="mt-0.5 font-medium text-gray-950 dark:text-white">{{ $logbook->file_lampiran ? 'Ada' : '-' }}</dd>
        </div>
        <div>
            <dt class="text-gray-500 dark:text-gray-400">Dikirim</dt>
            <dd class="mt-0.5 font-medium text-gray-950 dark:text-white">{{ $logbook->submitted_at?->translatedFormat('d M Y H:i') ?? '-' }}</dd>
        </div>
        <div>
            <dt class="text-gray-500 dark:text-gray-400">Diperiksa</dt>
            <dd class="mt-0.5 font-medium text-gray-950 dark:text-white">{{ $logbook->diperiksa_at?->translatedFormat('d M Y H:i') ?? '-' }}</dd>
        </div>
        <div class="col-span-2">
            <dt class="text-gray-500 dark:text-gray-400">Pemeriksa</dt>
            <dd class="mt-0.5 font-medium text-gray-950 dark:text-white">{{ $logbook->pemeriksa?->name ?? '-' }}</dd>
        </div>
    </dl>

    @if ($logbook->riwayat->isNotEmpty())
        <div>
            <div class="text-[11px] font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Riwayat Versi &amp; Catatan</div>
            <div class="mt-2 space-y-3">
                @foreach ($logbook->riwayat as $versi)
                    <div class="rounded-xl border border-gray-200 p-3 dark:border-white/10">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-semibold text-gray-950 dark:text-white">Versi {{ $versi->versi }}</span>
                            <x-filament::badge :color="$versi->status->getColor()" size="sm">
                                {{ $versi->status->getLabel() }}
                            </x-filament::badge>
                        </div>
                        <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            Dikirim {{ $versi->submitted_at?->translatedFormat('d M Y H:i') ?? '-' }}
                            @if ($versi->pemeriksa)
                                · {{ $versi->pemeriksa->name }} {{ $versi->diperiksa_at?->translatedFormat('d M Y H:i') }}
                            @endif
                        </div>
                        <div class="mt-2 whitespace-pre-line break-words">{{ $versi->isi }}</div>
                        @if ($versi->catatan_admin)
                            <div class="mt-2 rounded-lg bg-danger-50 p-2 text-xs text-danger-700 dark:bg-danger-400/10 dark:text-danger-300">Catatan: {{ $versi->catatan_admin }}</div>
                        @endif
                        @if ($versi->file_lampiran)
                            <div class="mt-2 text-xs">
                                <a class="font-medium text-primary-600 underline-offset-4 hover:underline dark:text-primary-400" href="{{ url("/api/logbook/riwayat/{$versi->id}/lampiran") }}" target="_blank" rel="noopener">
                                    Buka lampiran versi {{ $versi->versi }}
                                </a>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
