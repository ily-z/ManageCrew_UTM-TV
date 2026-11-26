<div class="space-y-4 text-sm">
    <div>
        <div class="text-xs font-semibold uppercase tracking-wide text-gray-500">Kegiatan</div>
        <div class="font-medium">{{ $logbook->kegiatan?->nama }}</div>
        <div class="text-gray-500">
            {{ $logbook->kegiatan?->tanggal?->translatedFormat('d F Y') }}
            · {{ $logbook->user?->name }}
            · {{ $logbook->user?->divisiNama() ?? '-' }}
        </div>
    </div>

    <div>
        <div class="text-xs font-semibold uppercase tracking-wide text-gray-500">Isi Logbook (Versi {{ $logbook->versi }})</div>
        <div class="whitespace-pre-line">{{ $logbook->isi }}</div>
        @if ($logbook->file_lampiran)
            <div class="mt-2 text-xs">
                <a class="underline" href="{{ url("/api/logbook/{$logbook->id}/lampiran") }}" target="_blank" rel="noopener">
                    Buka lampiran versi {{ $logbook->versi }}
                </a>
            </div>
        @endif
    </div>

    @if ($logbook->catatan_admin)
        <div>
            <div class="text-xs font-semibold uppercase tracking-wide text-gray-500">Catatan Pemeriksa</div>
            <div class="rounded-lg bg-red-50 p-3 text-red-700">{{ $logbook->catatan_admin }}</div>
        </div>
    @endif

    <div class="grid grid-cols-2 gap-3 text-xs text-gray-600">
        <div>Status: <strong>{{ $logbook->status->getLabel() }}</strong></div>
        <div>Versi: <strong>{{ $logbook->versi }}</strong></div>
        <div>Dikirim: {{ $logbook->submitted_at?->translatedFormat('d M Y H:i') ?? '-' }}</div>
        <div>Diperiksa: {{ $logbook->diperiksa_at?->translatedFormat('d M Y H:i') ?? '-' }}</div>
        <div>Pemeriksa: {{ $logbook->pemeriksa?->name ?? '-' }}</div>
        <div>Lampiran: {{ $logbook->file_lampiran ? 'Ada' : '-' }}</div>
    </div>

    @if ($logbook->riwayat->isNotEmpty())
        <div>
            <div class="text-xs font-semibold uppercase tracking-wide text-gray-500">Riwayat Versi &amp; Catatan</div>
            <div class="mt-2 space-y-3">
                @foreach ($logbook->riwayat as $versi)
                    <div class="rounded-lg border border-gray-200 p-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-semibold">Versi {{ $versi->versi }}</span>
                            <span class="text-xs">{{ $versi->status->getLabel() }}</span>
                        </div>
                        <div class="mt-1 text-xs text-gray-500">
                            Dikirim {{ $versi->submitted_at?->translatedFormat('d M Y H:i') ?? '-' }}
                            @if ($versi->pemeriksa)
                                · {{ $versi->pemeriksa->name }} {{ $versi->diperiksa_at?->translatedFormat('d M Y H:i') }}
                            @endif
                        </div>
                        <div class="mt-2 whitespace-pre-line">{{ $versi->isi }}</div>
                        @if ($versi->catatan_admin)
                            <div class="mt-2 rounded bg-red-50 p-2 text-xs text-red-700">Catatan: {{ $versi->catatan_admin }}</div>
                        @endif
                        @if ($versi->file_lampiran)
                            <div class="mt-2 text-xs">
                                <a class="underline" href="{{ url("/api/logbook/riwayat/{$versi->id}/lampiran") }}" target="_blank" rel="noopener">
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
