@php
    /** @var \App\Models\User $record */
    $record = $getRecord();
    $aktif = (bool) $record->status_aktif;
@endphp

<article class="flex h-full flex-col items-center gap-3 text-center">
    <div class="relative shrink-0">
        <img
            src="{{ $record->fotoUrl() }}"
            alt="Foto {{ $record->name }}"
            class="size-24 rounded-full object-cover shadow-sm ring-2 ring-gray-100 dark:ring-white/10"
            loading="lazy"
        />
        <span
            @class([
                'absolute -right-0.5 -bottom-0.5 size-3.5 rounded-full ring-2 ring-white dark:ring-gray-900',
                'bg-emerald-500' => $aktif,
                'bg-gray-300 dark:bg-gray-600' => ! $aktif,
            ])
            title="{{ $aktif ? 'Aktif' : 'Nonaktif' }}"
        ></span>
    </div>

    <div class="min-w-0 space-y-0.5">
        <h3 class="truncate text-[15px] font-semibold tracking-tight text-gray-950 dark:text-white">{{ $record->name }}</h3>
        <p class="truncate text-xs text-gray-500 dark:text-gray-400">{{ $record->email }}</p>
    </div>

    <div class="flex flex-wrap items-center justify-center gap-1.5">
        @if ($record->role)
            <span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-[11px] font-medium text-gray-600 dark:bg-white/5 dark:text-gray-300">
                {{ $record->role->getLabel() }}
            </span>
        @endif
        @if ($record->divisiNama())
            <span class="inline-flex items-center rounded-full bg-primary-50 px-2.5 py-0.5 text-[11px] font-medium text-primary-700 ring-1 ring-primary-600/15 ring-inset dark:bg-primary-400/10 dark:text-primary-300 dark:ring-primary-400/20">
                {{ $record->divisiNama() }}
            </span>
        @endif
    </div>

    <div class="mt-auto w-full space-y-3 pt-1">
        <div class="h-px w-full bg-gray-100 dark:bg-white/10"></div>

        <dl class="grid grid-cols-2 gap-x-3 gap-y-2 text-left">
            <div class="min-w-0">
                <dt class="text-[11px] font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">NIM</dt>
                <dd class="truncate text-xs font-medium text-gray-700 dark:text-gray-200">{{ $record->no_induk ?: '—' }}</dd>
            </div>
            <div class="min-w-0">
                <dt class="text-[11px] font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">Angkatan</dt>
                <dd class="truncate text-xs font-medium text-gray-700 dark:text-gray-200">{{ $record->angkatan ?: '—' }}</dd>
            </div>
            <div class="col-span-2 min-w-0">
                <dt class="text-[11px] font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">Jurusan</dt>
                <dd class="truncate text-xs font-medium text-gray-700 dark:text-gray-200">{{ $record->jurusan ?: '—' }}</dd>
            </div>
        </dl>

        <div
            @class([
                'flex items-center justify-center gap-1.5 text-[11px] font-medium',
                'text-emerald-600 dark:text-emerald-400' => $aktif,
                'text-gray-500 dark:text-gray-400' => ! $aktif,
            ])
        >
            <span
                @class([
                    'size-1.5 rounded-full',
                    'bg-emerald-500' => $aktif,
                    'bg-gray-300 dark:bg-gray-600' => ! $aktif,
                ])
            ></span>
            {{ $aktif ? 'Aktif' : 'Nonaktif' }}
        </div>
    </div>
</article>
