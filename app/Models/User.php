<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'google_id',
        'role',
        'no_induk',
        'divisi',
        'divisi_id',
        'angkatan',
        'jurusan',
        'no_hp',
        'foto',
        'status_aktif',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'status_aktif' => 'boolean',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->status_aktif
            && $this->role->isStaff()
            && $this->role->panelId() === $panel->getId();
    }

    public function divisiRelasi(): BelongsTo
    {
        return $this->belongsTo(Division::class, 'divisi_id');
    }

    public function divisiNama(): ?string
    {
        return $this->divisiRelasi?->nama ?? $this->divisi;
    }

    public function fotoUrl(): string
    {
        if (blank($this->foto)) {
            return 'https://ui-avatars.com/api/?name='.urlencode($this->name).'&background=FEF3C7&color=B45309';
        }

        if (str_starts_with($this->foto, 'http') || str_starts_with($this->foto, 'data:')) {
            return $this->foto;
        }

        return Storage::disk('public')->url($this->foto);
    }

    public function isAdminUtama(): bool
    {
        return $this->role === UserRole::SuperAdmin;
    }

    public function isAdmin(): bool
    {
        return $this->isAdminUtama();
    }

    public function isKoordinator(): bool
    {
        return $this->role === UserRole::StaffAhli;
    }

    public function isStaff(): bool
    {
        return $this->role->isStaff();
    }

    public function canApproveLogbook(): bool
    {
        return $this->role->canApproveLogbook();
    }

    public function canEvaluateMonthly(): bool
    {
        return $this->role->canEvaluateMonthly();
    }

    public function canViewAllDivisions(): bool
    {
        return $this->role->canViewAllDivisions();
    }

    public function scopeCrew($query)
    {
        return $query->where('role', UserRole::StaffMuda);
    }

    public function scopeAnggota($query)
    {
        return $query->where('role', UserRole::StaffMuda);
    }

    public function scopeAktif($query)
    {
        return $query->where('status_aktif', true);
    }

    public function jadwalPiket()
    {
        return $this->belongsToMany(JadwalPiket::class, 'jadwal_piket_anggota');
    }

    public function kegiatan()
    {
        return $this->belongsToMany(Kegiatan::class, 'kegiatan_anggota')->withPivot('tugas');
    }

    public function absensiPiket()
    {
        return $this->hasMany(AbsensiPiket::class);
    }

    public function absensiKegiatan()
    {
        return $this->hasMany(AbsensiKegiatan::class);
    }

    public function logbook()
    {
        return $this->hasMany(Logbook::class);
    }

    public function logbookHarian()
    {
        return $this->hasMany(LogbookHarian::class);
    }

    public function nilai()
    {
        return $this->hasMany(Nilai::class);
    }

    public function poinMutasi(): HasMany
    {
        return $this->hasMany(PoinMutasi::class);
    }

    public function evaluasiBulanan(): HasMany
    {
        return $this->hasMany(EvaluasiBulanan::class);
    }

    public function penugasan(): HasMany
    {
        return $this->hasMany(Penugasan::class);
    }

    public function penugasanAktif(): HasMany
    {
        return $this->hasMany(Penugasan::class)->whereNull('selesai_at');
    }
}
