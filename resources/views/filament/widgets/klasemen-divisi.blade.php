<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">Klasemen {{ $lingkup }} - {{ $bulan }}</x-slot>
        <x-slot name="description">{{ $catatan }}</x-slot>

        @if ($rows->isEmpty())
            <p class="text-sm text-gray-500">Belum ada crew aktif untuk ditampilkan.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 text-left text-xs uppercase tracking-wide text-gray-500">
                            <th class="py-2 pr-3">Peringkat</th>
                            <th class="py-2 pr-3">Nama</th>
                            <th class="py-2 pr-3">Divisi</th>
                            <th class="py-2 pr-3 text-right">Poin</th>
                            <th class="py-2">Evaluasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr class="border-b border-gray-100 align-top">
                                <td class="py-2 pr-3 font-semibold tabular-nums text-gray-700">#{{ $row['peringkat'] }}</td>
                                <td class="py-2 pr-3 font-medium text-gray-900">{{ $row['user']->name }}</td>
                                <td class="py-2 pr-3 text-gray-500">{{ $row['user']->divisiRelasi?->nama ?? '-' }}</td>
                                <td class="py-2 pr-3 text-right font-bold tabular-nums">{{ $row['poin'] }}</td>
                                <td class="py-2 text-gray-600">
                                    @if ($row['evaluasi'])
                                        {{ $potongCatatan($row['evaluasi']->catatan) }}
                                    @else
                                        <span class="text-gray-400">Belum dievaluasi</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="mt-2 text-xs text-gray-400">Poin sama mendapat peringkat sama. Zona waktu {{ $zona }}.</p>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
