import React, { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { CalendarCheck, CalendarClock, ChevronRight, Clock, MapPin, NotebookPen } from 'lucide-react';
import { api } from '../api';
import { useAuth } from '../auth.jsx';
import PoinCard from '../components/PoinCard.jsx';
import {
    Card,
    Empty,
    ErrorState,
    List,
    ListRow,
    PageHeader,
    Section,
    Skeleton,
    StatusBadge,
    formatDate,
    formatTime,
    sapaan,
    todayWib,
} from '../ui.jsx';

const STATUS_SELESAI = ['hadir', 'terlambat', 'izin', 'sakit'];

function infoSesi(sesi) {
    const absensi = sesi.absensi;
    const selesai = STATUS_SELESAI.includes(absensi?.status);
    const tanggal = sesi.tanggal || sesi.hari;
    const jamAwal = String(sesi.jam_mulai || '').slice(0, 5);
    const jamAkhir = String(sesi.jam_selesai || '').slice(0, 5);
    const terbuka = sesi.sedang_terbuka && !selesai;

    return { absensi, selesai, tanggal, jamAwal, jamAkhir, terbuka };
}

function tautanAbsen(sesi) {
    return `/staff-muda/absen?tipe=${sesi.tipe}&id=${sesi.id}`;
}

function SesiFokus({ sesi }) {
    const { absensi, selesai, tanggal, jamAwal, jamAkhir, terbuka } = infoSesi(sesi);
    const fokus = terbuka && sesi.can_absen;

    if (fokus) {
        return (
            <article className="dashboard-focus dashboard-focus-open animate-rise">
                <div className="dashboard-focus-glow" aria-hidden="true" />
                <div className="dashboard-focus-content">
                    <div className="dashboard-focus-topline">
                        <span className="dashboard-live">
                            <span className="h-1.5 w-1.5 animate-soft-pulse rounded-full bg-emerald-300" aria-hidden="true" />
                            Sedang dibuka
                        </span>
                        <span className="dashboard-kind">
                            {sesi.tipe === 'piket' ? 'Piket' : 'Kegiatan'}
                        </span>
                    </div>

                    <div className="dashboard-time-lockup">
                        <strong>{jamAwal}</strong>
                        <span>
                            s.d. {jamAkhir}
                            <span className="dashboard-time-context">{formatDate(tanggal)}</span>
                        </span>
                    </div>

                    <h3 className="dashboard-focus-title">{sesi.nama}</h3>
                    <div className="dashboard-focus-meta">
                        {sesi.tutup_at && (
                            <span className="inline-flex items-center gap-1"><Clock size={12} aria-hidden="true" /> Tutup {formatTime(sesi.tutup_at)}</span>
                        )}
                        {sesi.lokasi && (
                            <span className="inline-flex items-center gap-1"><MapPin size={12} aria-hidden="true" /> {sesi.lokasi}</span>
                        )}
                        {!sesi.tutup_at && !sesi.lokasi && <span>{formatDate(tanggal)}</span>}
                    </div>

                    <Link to={tautanAbsen(sesi)} className="dashboard-focus-cta">
                        Absen {sesi.tipe === 'piket' ? 'piket' : 'kegiatan'}
                        <ChevronRight size={18} aria-hidden="true" />
                    </Link>
                </div>
            </article>
        );
    }

    return (
        <Card className={`animate-rise dashboard-session-card ${terbuka ? 'ring-brand/20' : ''}`}>
            <div className="flex items-start justify-between gap-3">
                <div className="flex items-start gap-3">
                    <div className="w-12 shrink-0 text-right">
                        <div className="text-[15px] font-semibold text-ink tabular-nums">{jamAwal}</div>
                        <div className="text-[11px] text-mute-faint tabular-nums">{jamAkhir}</div>
                    </div>
                    <div className="min-w-0">
                        <div className="flex flex-wrap items-center gap-1.5">
                            <span className="text-[11px] font-bold uppercase tracking-[0.12em] text-mute-faint">
                                {sesi.tipe === 'piket' ? 'Piket' : 'Kegiatan'}
                            </span>
                            {terbuka && (
                                <span className="inline-flex items-center gap-1 rounded-full bg-emerald-500/10 px-2 py-0.5 text-[11px] font-bold uppercase tracking-[0.12em] text-emerald-800 dark:text-emerald-400">
                                    <span className="h-1.5 w-1.5 rounded-full bg-emerald-500" aria-hidden="true" />
                                    Sedang buka
                                </span>
                            )}
                        </div>
                        <h3 className="mt-1 truncate text-base font-semibold tracking-[-0.01em] text-ink">{sesi.nama}</h3>
                        <div className="mt-1 flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-xs text-mute-soft">
                            <span>{formatDate(tanggal)}</span>
                            {sesi.tutup_at && (
                                <>
                                    <span aria-hidden="true">·</span>
                                    <span>Batas absen {formatTime(sesi.tutup_at)}</span>
                                </>
                            )}
                            {sesi.lokasi && (
                                <>
                                    <span aria-hidden="true">·</span>
                                    <span className="inline-flex items-center gap-1"><MapPin size={12} aria-hidden="true" /> {sesi.lokasi}</span>
                                </>
                            )}
                        </div>
                    </div>
                </div>
                <StatusBadge status={absensi?.status || 'belum_absen'} />
            </div>

            {selesai ? (
                <div className="mt-3 flex items-center gap-1.5 border-t border-line pt-2.5 text-xs text-mute-soft" aria-live="polite">
                    <CalendarCheck size={14} className="text-green-700 dark:text-green-400" aria-hidden="true" />
                    Diterima {formatTime(absensi?.waktu_terima || absensi?.waktu_scan)}
                </div>
            ) : sesi.can_absen ? (
                <Link
                    to={tautanAbsen(sesi)}
                    className="mt-3 flex min-h-11 w-full items-center justify-center gap-1.5 rounded-xl bg-brand px-4 text-[15px] font-semibold text-white shadow-sm shadow-brand/20 transition duration-200 ease-soft hover:bg-brand-hover active:scale-[0.985]"
                >
                    Absen {sesi.tipe === 'piket' ? 'piket' : 'kegiatan'}
                    <ChevronRight size={17} aria-hidden="true" />
                </Link>
            ) : (
                <div className="mt-3 border-t border-line pt-2.5 text-xs leading-relaxed text-mute-faint">
                    {sesi.sedang_terbuka
                        ? 'Anda tidak terdaftar pada sesi ini.'
                        : 'Sesi sudah ditutup. Hubungi koordinator bila perlu koreksi.'}
                </div>
            )}
        </Card>
    );
}

function SesiRow({ sesi }) {
    const { absensi, selesai, tanggal, jamAwal, jamAkhir, terbuka } = infoSesi(sesi);

    return (
        <ListRow className="dashboard-session-row items-center">
            <div className="w-12 shrink-0 text-right">
                <div className="text-sm font-semibold text-ink tabular-nums">{jamAwal}</div>
                <div className="text-[11px] text-mute-faint tabular-nums">{jamAkhir}</div>
            </div>
            <div className="min-w-0 flex-1">
                <div className="flex items-center gap-1.5">
                    <span className="truncate text-sm font-semibold text-ink">{sesi.nama}</span>
                    {terbuka && <span className="h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-500" aria-label="Sedang dibuka" />}
                </div>
                <div className="mt-0.5 flex flex-wrap items-center gap-x-1.5 text-xs text-mute-soft">
                    <span>{sesi.tipe === 'piket' ? 'Piket' : 'Kegiatan'}</span>
                    <span aria-hidden="true">·</span>
                    <span>{formatDate(tanggal)}</span>
                </div>
            </div>
            {sesi.can_absen && !selesai ? (
                <Link
                    to={tautanAbsen(sesi)}
                    className="inline-flex min-h-10 shrink-0 items-center gap-0.5 rounded-full bg-brand/[0.09] px-3 text-xs font-semibold text-brand-text transition hover:bg-brand/[0.14] dark:bg-brand-2/15 dark:text-brand-2"
                >
                    Absen <ChevronRight size={14} />
                </Link>
            ) : (
                <StatusBadge status={absensi?.status || 'belum_absen'} />
            )}
        </ListRow>
    );
}

function taskStatus(k) {
    return k.logbook ? k.logbook.status : 'perlu_logbook';
}

function TaskRow({ k }) {
    const butuhLogbook = !k.logbook || ['draft', 'perlu_revisi'].includes(k.logbook.status);
    const status = taskStatus(k);
    const RowTag = butuhLogbook ? Link : 'div';
    const rowProps = butuhLogbook ? { to: '/staff-muda/logbook' } : {};

    return (
        <ListRow
            as={RowTag}
            {...rowProps}
            className={`dashboard-task-row items-center ${butuhLogbook ? 'transition hover:bg-surface-soft' : ''}`}
        >
            <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-surface-soft text-mute-soft">
                <NotebookPen size={16} strokeWidth={1.9} />
            </span>
            <div className="min-w-0 flex-1">
                <div className="truncate text-sm font-semibold text-ink">{k.nama}</div>
                <div className="mt-0.5 flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-xs text-mute-soft">
                    <CalendarClock size={12} />
                    <span>{formatDate(k.tanggal)}</span>
                    <span aria-hidden="true">·</span>
                    <span>{String(k.waktu_mulai || '').slice(0, 5)}</span>
                    {k.lokasi && (
                        <>
                            <span aria-hidden="true">·</span>
                            <span className="truncate">{k.lokasi}</span>
                        </>
                    )}
                </div>
                {k.tugas_saya && (
                    <div className="mt-1 inline-flex rounded-md bg-brand/[0.07] px-1.5 py-0.5 text-[11px] font-semibold text-brand-text dark:bg-brand-2/10 dark:text-brand-2">
                        {k.tugas_saya}
                    </div>
                )}
            </div>
            <div className="flex shrink-0 items-center gap-1.5">
                <StatusBadge status={status} />
                {butuhLogbook && <ChevronRight size={16} className="text-mute-ghost" />}
            </div>
        </ListRow>
    );
}

export default function Dashboard() {
    const { user } = useAuth();
    const [sesiHariIni, setSesiHariIni] = useState([]);
    const [terdekat, setTerdekat] = useState([]);
    const [poin, setPoin] = useState(null);
    const [memuatSesi, setMemuatSesi] = useState(true);
    const [memuatPoin, setMemuatPoin] = useState(true);
    const [error, setError] = useState('');
    const [errorPoin, setErrorPoin] = useState('');
    const [reload, setReload] = useState(0);

    useEffect(() => {
        let batal = false;
        setMemuatSesi(true);
        setMemuatPoin(true);
        setError('');
        setErrorPoin('');

        api('/beranda')
            .then((b) => {
                if (batal) return;
                setSesiHariIni(b.sesi || []);
                setTerdekat(b.terdekat || []);
                if (typeof b.poin === 'number') {
                    setPoin((prev) => prev ?? { saldo: b.poin, rincian: [], peringkat: null });
                }
            })
            .catch((err) => {
                if (!batal) setError(err.message || 'Beranda belum dapat dimuat.');
            })
            .finally(() => {
                if (!batal) setMemuatSesi(false);
            });

        api('/poin/saya')
            .then((p) => {
                if (!batal) setPoin(p);
            })
            .catch((err) => {
                if (!batal) setErrorPoin(err.message || 'Poin belum dapat dimuat.');
            })
            .finally(() => {
                if (!batal) setMemuatPoin(false);
            });

        return () => { batal = true; };
    }, [reload]);

    const namaDepan = user?.name?.split(' ')[0] || 'Crew';
    const selesai = (s) => STATUS_SELESAI.includes(s.absensi?.status);
    const sesiUtama = sesiHariIni.find((s) => s.sedang_terbuka && s.can_absen && !selesai(s))
        || sesiHariIni.find((s) => s.can_absen)
        || sesiHariIni[0];
    const sesiLain = sesiUtama ? sesiHariIni.filter((s) => s !== sesiUtama) : [];

    return (
        <div className="dashboard-page space-y-7">
            <PageHeader
                eyebrow={formatDate(todayWib())}
                title={`${sapaan()}, ${namaDepan}`}
                description="Sesi absensi dan tugas terdekat Anda hari ini."
            />

            {error && <ErrorState onRetry={() => setReload((v) => v + 1)}>{error}</ErrorState>}

            <div className="dashboard-overview">
            <Section
                title="Hari ini"
                action={!memuatSesi && (
                    <span className="text-xs font-medium text-mute-faint">
                        {sesiHariIni.length} sesi
                    </span>
                )}
            >
                {memuatSesi && (
                    <List>
                        {[0, 1].map((i) => (
                            <ListRow key={i}>
                                <div className="flex-1 space-y-2">
                                    <Skeleton className="h-4 w-24" />
                                    <Skeleton className="h-5 w-3/4" />
                                    <Skeleton className="h-4 w-1/2" />
                                </div>
                            </ListRow>
                        ))}
                    </List>
                )}

                {!memuatSesi && !error && sesiHariIni.length === 0 && (
                    <Empty icon={CalendarCheck} title="Tidak ada sesi hari ini">
                        Jadwal piket dan kegiatan yang Anda ikuti akan muncul di sini.
                    </Empty>
                )}

                {!memuatSesi && sesiUtama && <SesiFokus sesi={sesiUtama} />}

                {!memuatSesi && sesiLain.length > 0 && (
                    <List>
                        {sesiLain.map((s) => <SesiRow key={`${s.tipe}-${s.id}`} sesi={s} />)}
                    </List>
                )}
            </Section>

            {!memuatSesi && !error && (
                <PoinCard
                    poin={poin}
                    memuat={memuatPoin}
                    subtle
                    error={errorPoin}
                    onRetry={() => setReload((v) => v + 1)}
                    className="animate-rise dashboard-side-card"
                />
            )}
            </div>

            <Section
                title="Tugas terdekat"
                action={terdekat.length > 0 ? (
                    <Link to="/staff-muda/logbook" className="inline-flex min-h-10 items-center gap-0.5 text-xs font-semibold text-brand-text hover:underline dark:text-brand-2">
                        Semua logbook <ChevronRight size={14} aria-hidden="true" />
                    </Link>
                ) : null}
            >
                {memuatSesi && (
                    <List>
                        {[0, 1].map((i) => (
                            <ListRow key={i}>
                                <div className="flex-1 space-y-2">
                                    <Skeleton className="h-5 w-2/3" />
                                    <Skeleton className="h-4 w-1/2" />
                                </div>
                            </ListRow>
                        ))}
                    </List>
                )}

                {!memuatSesi && !error && terdekat.length === 0 && (
                    <Empty icon={CalendarClock} title="Belum ada tugas terjadwal">
                        Tugas liputan dan kegiatan mendatang akan tampil di sini.
                    </Empty>
                )}

                {!memuatSesi && terdekat.length > 0 && (
                    <List>
                        {terdekat.map((k) => <TaskRow key={k.id} k={k} />)}
                    </List>
                )}
            </Section>
        </div>
    );
}
