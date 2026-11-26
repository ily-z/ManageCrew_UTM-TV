import React, { useEffect, useState } from 'react';
import { Info, Star, Trophy } from 'lucide-react';
import { api } from '../api';
import { Card, Empty, ErrorState, PageHeader, Section, Skeleton, formatDate } from '../ui.jsx';

export default function Nilai() {
    const [nilai, setNilai] = useState([]);
    const [rataRata, setRataRata] = useState(0);
    const [poin, setPoin] = useState(null);
    const [memuat, setMemuat] = useState(true);
    const [error, setError] = useState('');
    const [reload, setReload] = useState(0);

    useEffect(() => {
        let batal = false;
        setMemuat(true);
        setError('');

        Promise.all([
            api('/nilai/saya'),
            api('/poin/saya'),
        ]).then(([n, p]) => {
            if (batal) return;
            setNilai(n.nilai || []);
            setRataRata(n.rata_rata || 0);
            setPoin(p);
        }).catch((err) => {
            if (!batal) setError(err.message);
        }).finally(() => {
            if (!batal) setMemuat(false);
        });

        return () => { batal = true; };
    }, [reload]);

    return (
        <div className="space-y-6">
            <PageHeader
                eyebrow="Apresiasi"
                title="Poin & Nilai"
                description="Lihat sumber poin, peringkat, dan penilaian kegiatan Anda pada periode ini."
            />

            {memuat && (
                <>
                    <Skeleton className="h-48 w-full rounded-2xl" />
                    <Skeleton className="h-24 w-full rounded-2xl" />
                    <Skeleton className="h-24 w-full rounded-2xl" />
                </>
            )}

            {!memuat && error && <ErrorState onRetry={() => setReload((v) => v + 1)}>{error}</ErrorState>}

            {!memuat && !error && (
                <>
                    <Card className="relative overflow-hidden border-0 bg-gradient-to-br from-amber-300 via-amber-400 to-orange-400 text-amber-950 shadow-md">
                        <div className="pointer-events-none absolute -right-10 -top-12 h-40 w-40 rounded-full bg-white/20" aria-hidden="true" />
                        <div className="relative flex items-start justify-between gap-4">
                            <div>
                                <div className="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-[0.18em] opacity-70">
                                    <Star size={13} /> Poin {poin?.periode?.label || ''}
                                </div>
                                <div className="mt-1 flex items-baseline gap-1.5">
                                    <span className="text-[40px] font-black leading-none tracking-tight">{poin ? poin.saldo : '—'}</span>
                                    <span className="text-[12px] font-semibold opacity-70">poin</span>
                                </div>
                                <div className="mt-1 flex items-center gap-1 text-[13px] font-medium opacity-75">
                                    <Trophy size={14} />
                                    {poin ? `Peringkat ${poin.peringkat?.peringkat || '-'} dari ${poin.peringkat?.jumlah_crew || 0} crew` : 'Memuat peringkat…'}
                                </div>
                            </div>
                            <div className="text-right text-[11px] font-medium opacity-70">
                                {poin?.periode?.dari && <div>{poin.periode.dari} — {poin.periode.sampai}</div>}
                                <div>{poin?.periode?.zona || ''}</div>
                            </div>
                        </div>

                        {poin?.rincian?.length > 0 && (
                            <div className="relative mt-4 grid gap-1.5">
                                {poin.rincian.map((r) => (
                                    <div key={r.sumber} className="flex items-center justify-between rounded-xl bg-amber-950/10 px-3 py-2 text-[13px]">
                                        <span className="font-medium">{r.label} <span className="opacity-60">({r.jumlah}×)</span></span>
                                        <span className="font-bold tabular-nums">+{r.total}</span>
                                    </div>
                                ))}
                            </div>
                        )}
                    </Card>

                    <Card className="bg-brand/[0.04] ring-brand/10 dark:bg-brand-2/[0.06] dark:ring-brand-2/15">
                        <div className="flex items-start gap-3">
                            <div className="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-brand/10 text-brand-text dark:bg-brand-2/15">
                                <Info size={17} />
                            </div>
                            <div>
                                <div className="text-[14px] font-semibold text-ink">Cara mendapat poin</div>
                                <p className="mt-0.5 text-[13px] leading-relaxed text-mute-soft">
                                    Piket hadir +2 · Kegiatan hadir +3 · Logbook disetujui +10 · Logbook harian +3.
                                    Poin dihitung per bulan kalender Asia/Jakarta.
                                </p>
                            </div>
                        </div>
                    </Card>

                    <Section
                        title="Riwayat poin bulan ini"
                        action={rataRata ? <span className="text-[12px] font-medium text-mute-faint">Rata-rata nilai {Number(rataRata).toFixed(1)}</span> : null}
                    >
                        {(!poin || poin.riwayat?.length === 0) && (
                            <Empty icon={Star} title="Belum ada mutasi poin">
                                Poin akan muncul setelah absensi atau logbook Anda disetujui.
                            </Empty>
                        )}
                        {(poin?.riwayat || []).map((m) => (
                            <Card key={m.id} className="flex items-center justify-between gap-3 py-3">
                                <div className="min-w-0">
                                    <div className="truncate text-[14px] font-medium text-strong">{m.keterangan || labelSumber(m.sumber)}</div>
                                    <div className="text-[12px] text-mute-faint">{formatDate(m.periode)} · versi {m.versi}</div>
                                </div>
                                <div className={`text-[15px] font-bold tabular-nums ${Number(m.nilai) >= 0 ? 'text-green-700 dark:text-green-400' : 'text-red-600 dark:text-red-400'}`}>
                                    {Number(m.nilai) >= 0 ? '+' : ''}{m.nilai}
                                </div>
                            </Card>
                        ))}
                    </Section>

                    <Section title="Nilai per kegiatan">
                        {nilai.length === 0 && (
                            <Empty icon={Trophy} title="Belum ada nilai kegiatan">
                                Nilai muncul setelah koordinator menilai hasil kerja Anda.
                            </Empty>
                        )}
                        {nilai.map((n) => (
                            <Card key={n.id}>
                                <div className="flex items-start justify-between gap-3">
                                    <div className="min-w-0">
                                        <div className="truncate font-semibold tracking-tight text-ink">{n.kegiatan?.nama}</div>
                                        <div className="mt-1.5 grid grid-cols-2 gap-x-4 gap-y-1 text-[12px] tabular-nums text-mute-soft">
                                            <Kriteria label="Partisipasi" v={n.kriteria?.partisipasi} />
                                            <Kriteria label="Ketepatan waktu" v={n.kriteria?.ketepatan_waktu} />
                                            <Kriteria label="Kualitas tugas" v={n.kriteria?.kualitas_tugas} />
                                            <Kriteria label="Kualitas logbook" v={n.kriteria?.kualitas_logbook} />
                                        </div>
                                        {n.catatan && <div className="mt-2 rounded-xl bg-surface-soft px-3 py-1.5 text-[13px] text-mute">{n.catatan}</div>}
                                    </div>
                                    <div
                                        className={`shrink-0 rounded-xl px-3 py-2 text-[17px] font-bold tabular-nums ${
                                            n.nilai_total >= 80 ? 'bg-green-500/10 text-green-700 dark:text-green-400' : n.nilai_total >= 60 ? 'bg-amber-500/10 text-amber-700 dark:text-amber-300' : 'bg-red-500/10 text-red-600 dark:text-red-400'
                                        }`}
                                    >
                                        {Number(n.nilai_total).toFixed(1)}
                                    </div>
                                </div>
                            </Card>
                        ))}
                    </Section>
                </>
            )}
        </div>
    );
}

function labelSumber(sumber) {
    const labels = {
        piket: 'Piket redaksi',
        kegiatan: 'Kegiatan',
        logbook: 'Logbook penugasan',
        logbook_harian: 'Logbook harian',
    };
    return labels[sumber] || sumber;
}

function Kriteria({ label, v }) {
    return (
        <div className="flex justify-between gap-2">
            <span>{label}</span>
            <span className="font-semibold text-body">{v ?? '-'}</span>
        </div>
    );
}
