import React, { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { CalendarClock, CalendarCheck, ChevronRight, Clock, MapPin, NotebookPen, Star, Trophy } from 'lucide-react';
import { api } from '../api';
import { useAuth } from '../auth.jsx';
import { Card, Empty, ErrorState, PageHeader, Section, Skeleton, StatusBadge, formatDate, formatTime, sapaan, todayWib } from '../ui.jsx';

function SesiCard({ sesi }) {
    const absensi = sesi.absensi;
    const selesai = ['hadir', 'terlambat', 'izin', 'sakit'].includes(absensi?.status);
    const tanggal = sesi.tanggal || sesi.hari;
    const jamAwal = String(sesi.jam_mulai || '').slice(0, 5);
    const jamAkhir = String(sesi.jam_selesai || '').slice(0, 5);
    const terbuka = sesi.sedang_terbuka && !selesai;

    return (
        <Card className={terbuka ? 'ring-brand/15' : ''}>
            <div className="flex items-start justify-between gap-3">
                <div className="min-w-0">
                    <div className="flex flex-wrap items-center gap-1.5">
                        <span className="rounded-full bg-surface-soft px-2 py-0.5 text-[10px] font-bold uppercase tracking-[0.12em] text-mute-soft">
                            {sesi.tipe === 'piket' ? 'Piket' : 'Kegiatan'}
                        </span>
                        {terbuka && (
                            <span className="inline-flex items-center gap-1 rounded-full bg-green-500/10 px-2 py-0.5 text-[10px] font-bold uppercase tracking-[0.12em] text-green-700 dark:text-green-400">
                                <span className="h-1.5 w-1.5 rounded-full bg-green-500" aria-hidden="true" />
                                Sedang buka
                            </span>
                        )}
                    </div>
                    <div className="mt-1.5 truncate text-[16px] font-semibold tracking-tight text-ink">{sesi.nama}</div>
                    <div className="mt-1 flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-[12px] text-mute-soft">
                        <span>{formatDate(tanggal)}</span>
                        <span aria-hidden="true">·</span>
                        <span>{jamAwal} – {jamAkhir}</span>
                    </div>
                    {sesi.tutup_at && (
                        <div className="mt-1 flex items-center gap-1 text-[12px] text-mute-soft">
                            <Clock size={13} /> Batas absen {formatTime(sesi.tutup_at)}
                        </div>
                    )}
                    {sesi.lokasi && (
                        <div className="mt-1 flex items-center gap-1 text-[12px] text-mute-faint">
                            <MapPin size={13} /> {sesi.lokasi}
                        </div>
                    )}
                </div>
                <StatusBadge status={absensi?.status || 'belum_absen'} />
            </div>

            {selesai ? (
                <div className="mt-3 flex items-center gap-1.5 border-t border-line pt-2.5 text-[12px] text-mute-soft" aria-live="polite">
                    <CalendarCheck size={14} className="text-green-600 dark:text-green-400" />
                    Diterima {formatTime(absensi?.waktu_terima || absensi?.waktu_scan)}
                </div>
            ) : sesi.can_absen ? (
                <Link
                    to={`/staff-muda/absen?tipe=${sesi.tipe}&id=${sesi.id}`}
                    className="mt-3 flex min-h-11 w-full items-center justify-center gap-1.5 rounded-xl bg-brand px-4 text-[15px] font-semibold text-white shadow-sm shadow-brand/20 transition hover:bg-[#1f2a78] active:scale-[0.99] dark:hover:bg-[#3a4bb8]"
                >
                    Absen {sesi.tipe === 'piket' ? 'piket' : 'kegiatan'}
                    <ChevronRight size={17} />
                </Link>
            ) : (
                <div className="mt-3 border-t border-line pt-2.5 text-[12px] leading-relaxed text-mute-faint">
                    {sesi.sedang_terbuka
                        ? 'Anda tidak terdaftar pada sesi ini.'
                        : 'Sesi sudah ditutup. Hubungi koordinator bila perlu koreksi.'}
                </div>
            )}
        </Card>
    );
}

function PoinRingkas({ poin }) {
    const labelPeriode = poin?.periode?.label;

    return (
        <Card className="relative overflow-hidden border-0 bg-gradient-to-br from-amber-300 via-amber-400 to-orange-400 text-amber-950 shadow-md">
            <div className="pointer-events-none absolute -right-8 -top-10 h-32 w-32 rounded-full bg-white/20" aria-hidden="true" />
            <div className="relative flex items-start justify-between gap-3">
                <div>
                    <div className="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-[0.18em] opacity-70">
                        <Star size={13} /> Poin {labelPeriode ? `· ${labelPeriode}` : ''}
                    </div>
                    <div className="mt-1 flex items-baseline gap-1.5">
                        <span className="text-[34px] font-black leading-none tracking-tight">{poin ? poin.saldo : '—'}</span>
                        <span className="text-[12px] font-semibold opacity-70">poin</span>
                    </div>
                    <div className="mt-1 flex items-center gap-1 text-[12px] font-medium opacity-75">
                        <Trophy size={13} />
                        {poin
                            ? `Peringkat ${poin.peringkat?.peringkat || '-'} dari ${poin.peringkat?.jumlah_crew || 0} crew`
                            : 'Poin belum tersedia'}
                    </div>
                </div>
                <Link
                    to="/staff-muda/nilai"
                    className="flex min-h-11 items-center gap-1 rounded-xl bg-amber-950/10 px-3 text-[13px] font-semibold transition hover:bg-amber-950/15"
                >
                    Rincian <ChevronRight size={16} />
                </Link>
            </div>

            {poin?.rincian?.length > 0 && (
                <div className="relative mt-3 flex flex-wrap gap-1.5">
                    {poin.rincian.map((r) => (
                        <span key={r.sumber} className="rounded-full bg-amber-950/10 px-2.5 py-1 text-[11px] font-semibold">
                            {r.label} +{r.total}
                        </span>
                    ))}
                </div>
            )}
        </Card>
    );
}

function TaskCard({ k }) {
    const butuhLogbook = !k.logbook || ['draft', 'perlu_revisi'].includes(k.logbook.status);
    const status = k.logbook?.status || k.absensi?.status || 'belum_absen';

    return (
        <Card>
            <div className="flex items-start justify-between gap-3">
                <div className="min-w-0">
                    <div className="truncate text-[15px] font-semibold tracking-tight text-ink">{k.nama}</div>
                    <div className="mt-1 flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-[12px] text-mute-soft">
                        <CalendarClock size={13} />
                        <span>{formatDate(k.tanggal)}</span>
                        <span aria-hidden="true">·</span>
                        <span>{String(k.waktu_mulai || '').slice(0, 5)}</span>
                    </div>
                    {k.lokasi && (
                        <div className="mt-1 flex items-center gap-1 text-[12px] text-mute-faint">
                            <MapPin size={13} /> {k.lokasi}
                        </div>
                    )}
                    {k.tugas_saya && (
                        <div className="mt-1.5 inline-flex rounded-lg bg-brand/[0.06] px-2 py-0.5 text-[11px] font-semibold text-brand-text dark:bg-brand-2/10">
                            {k.tugas_saya}
                        </div>
                    )}
                </div>
                <StatusBadge status={status} />
            </div>
            {butuhLogbook && (
                <Link
                    to="/staff-muda/logbook"
                    className="mt-3 flex min-h-11 items-center justify-between border-t border-line pt-2.5 text-[14px] font-semibold text-brand-text transition hover:text-[#1f2a78] dark:hover:text-brand-2"
                >
                    <span className="inline-flex items-center gap-1.5">
                        <NotebookPen size={15} />
                        {k.logbook?.status === 'perlu_revisi' ? 'Perbaiki logbook' : k.logbook?.status === 'draft' ? 'Lanjutkan logbook' : 'Isi logbook'}
                    </span>
                    <ChevronRight size={16} />
                </Link>
            )}
        </Card>
    );
}

export default function Dashboard() {
    const { user } = useAuth();
    const [sesiHariIni, setSesiHariIni] = useState([]);
    const [terdekat, setTerdekat] = useState([]);
    const [poin, setPoin] = useState(null);
    const [memuat, setMemuat] = useState(true);
    const [error, setError] = useState('');
    const [reload, setReload] = useState(0);

    useEffect(() => {
        let batal = false;
        setMemuat(true);
        setError('');

        Promise.allSettled([
            api('/beranda'),
            api('/poin/saya'),
        ]).then(([b, n]) => {
            if (batal) return;
            if (b.status === 'fulfilled') {
                setSesiHariIni(b.value.sesi || []);
                setTerdekat(b.value.terdekat || []);
            } else {
                setError(b.reason?.message || 'Beranda belum dapat dimuat.');
            }
            if (n.status === 'fulfilled') setPoin(n.value);
        }).finally(() => !batal && setMemuat(false));

        return () => { batal = true; };
    }, [reload]);

    const namaDepan = user?.name?.split(' ')[0] || 'Crew';

    return (
        <div className="space-y-6">
            <PageHeader
                eyebrow={formatDate(todayWib())}
                title={`${sapaan()}, ${namaDepan}`}
                description="Sesi absensi dan tugas terdekat Anda hari ini."
            />

            {error && <ErrorState onRetry={() => setReload((v) => v + 1)}>{error}</ErrorState>}

            <Section
                title="Hari ini"
                action={!memuat && (
                    <span className="text-[12px] font-medium text-mute-faint">
                        {sesiHariIni.length} sesi
                    </span>
                )}
            >
                {memuat && [0, 1].map((i) => (
                    <Card key={i}>
                        <Skeleton className="h-4 w-24" />
                        <Skeleton className="mt-3 h-5 w-3/4" />
                        <Skeleton className="mt-2 h-4 w-1/2" />
                        <Skeleton className="mt-4 h-11 w-full" />
                    </Card>
                ))}
                {!memuat && !error && sesiHariIni.length === 0 && (
                    <Empty icon={CalendarCheck} title="Tidak ada sesi hari ini">
                        Jadwal piket dan kegiatan yang Anda ikuti akan muncul di sini.
                    </Empty>
                )}
                {!memuat && sesiHariIni.map((s) => <SesiCard key={`${s.tipe}-${s.id}`} sesi={s} />)}
            </Section>

            {!memuat && !error && <PoinRingkas poin={poin} />}

            <Section
                title="Tugas terdekat"
                action={terdekat.length > 0 ? (
                    <Link to="/staff-muda/logbook" className="inline-flex items-center gap-0.5 text-[12px] font-semibold text-brand-text hover:underline">
                        Semua logbook <ChevronRight size={14} />
                    </Link>
                ) : null}
            >
                {memuat && [0, 1].map((i) => (
                    <Card key={i}>
                        <Skeleton className="h-5 w-2/3" />
                        <Skeleton className="mt-2 h-4 w-1/2" />
                    </Card>
                ))}
                {!memuat && !error && terdekat.length === 0 && (
                    <Empty icon={CalendarClock} title="Belum ada tugas terjadwal">
                        Tugas liputan dan kegiatan mendatang akan tampil di sini.
                    </Empty>
                )}
                {!memuat && terdekat.map((k) => <TaskCard key={k.id} k={k} />)}
            </Section>
        </div>
    );
}
