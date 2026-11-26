<?php

namespace App\Support;

use App\Enums\UserRole;

final class PanelMenu
{
    public const DASHBOARD = 'dashboard';

    public const USERS = 'users';

    public const TAMBAH_STAFF = 'tambah-staff';

    public const STAFF_AHLI = 'staff-ahli';

    public const STAFF_MUDA = 'staff-muda';

    public const JADWAL_PIKET = 'jadwal-piket';

    public const KEGIATAN = 'kegiatan';

    public const LIPUTAN = 'liputan';

    public const AGENDA = 'agenda';

    public const ABSENSI_PIKET = 'absensi-piket';

    public const ABSENSI_KEGIATAN = 'absensi-kegiatan';

    public const LOGBOOK = 'logbook';

    public const EVALUASI_BULANAN = 'evaluasi-bulanan';

    public const NILAI = 'nilai';

    public const POIN = 'poin';

    public const LAPORAN_BULANAN = 'laporan-bulanan';

    private const SEMUA = [
        self::DASHBOARD,
        self::USERS,
        self::TAMBAH_STAFF,
        self::STAFF_AHLI,
        self::STAFF_MUDA,
        self::JADWAL_PIKET,
        self::KEGIATAN,
        self::LIPUTAN,
        self::AGENDA,
        self::ABSENSI_PIKET,
        self::ABSENSI_KEGIATAN,
        self::LOGBOOK,
        self::EVALUASI_BULANAN,
        self::NILAI,
        self::POIN,
        self::LAPORAN_BULANAN,
    ];

    public static function allows(?UserRole $role, string $menu): bool
    {
        if ($role === null) {
            return false;
        }

        return in_array($menu, self::menusFor($role), true);
    }

    /**
     * @return array<int, string>
     */
    public static function menusFor(UserRole $role): array
    {
        return match ($role) {
            UserRole::SuperAdmin => self::SEMUA,
            UserRole::Admin => [
                self::DASHBOARD,
                self::STAFF_AHLI,
                self::STAFF_MUDA,
                self::JADWAL_PIKET,
                self::KEGIATAN,
                self::LIPUTAN,
                self::AGENDA,
                self::ABSENSI_PIKET,
                self::ABSENSI_KEGIATAN,
                self::LOGBOOK,
                self::EVALUASI_BULANAN,
                self::NILAI,
                self::POIN,
            ],
            UserRole::StaffAhli => [
                self::DASHBOARD,
                self::STAFF_MUDA,
                self::ABSENSI_PIKET,
                self::ABSENSI_KEGIATAN,
                self::LOGBOOK,
                self::EVALUASI_BULANAN,
                self::NILAI,
                self::POIN,
            ],
            UserRole::StaffMuda => [],
        };
    }
}
