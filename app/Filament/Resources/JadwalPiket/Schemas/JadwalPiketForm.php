<?php

namespace App\Filament\Resources\JadwalPiket\Schemas;

use App\Models\JadwalPiket;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Carbon;

class JadwalPiketForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                DatePicker::make('hari')
                    ->label('Tanggal Piket')
                    ->required()
                    ->columnSpan(1),
                TimePicker::make('jam_mulai')
                    ->label('Jam Mulai')
                    ->seconds(false)
                    ->required(),
                TimePicker::make('jam_selesai')
                    ->label('Jam Selesai')
                    ->seconds(false)
                    ->required()
                    ->afterOrEqual('jam_mulai')
                    ->rule(function (Get $get, $record): \Closure {
                        return function (string $attribute, $value, \Closure $fail) use ($get, $record): void {
                            $hari = $get('hari');
                            $mulai = $get('jam_mulai');

                            if (blank($hari) || blank($mulai) || blank($value)) {
                                return;
                            }

                            $normal = fn ($jam) => Carbon::parse($jam)->format('H:i');

                            $bentrok = JadwalPiket::query()
                                ->whereDate('hari', Carbon::parse($hari)->toDateString())
                                ->when($record?->exists, fn ($query) => $query->whereKeyNot($record->getKey()))
                                ->get()
                                ->contains(fn (JadwalPiket $jadwal) => $normal($jadwal->jam_mulai) === $normal($mulai)
                                    && $normal($jadwal->jam_selesai) === $normal($value));

                            if ($bentrok) {
                                $fail('Jadwal piket dengan tanggal dan jam yang sama sudah ada.');
                            }
                        };
                    }),
                Select::make('anggota')
                    ->relationship(
                        'anggota',
                        'name',
                        modifyQueryUsing: fn ($query) => $query->where('role', 'staff_muda')->where('status_aktif', true),
                    )
                    ->multiple()
                    ->preload()
                    ->searchable()
                    ->helperText('Anggota yang wajib piket pada slot ini. Baris absensi otomatis dibuat.')
                    ->columnSpanFull(),
            ])
            ->columns(3);
    }
}
