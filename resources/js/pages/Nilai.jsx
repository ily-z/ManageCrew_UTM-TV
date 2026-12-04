import React, { useEffect, useState } from 'react';
import { Info, Star, Trophy } from 'lucide-react';
import { api } from '../api';
import PoinCard from '../components/PoinCard.jsx';
import { Button, Card, Empty, ErrorState, List, ListRow, PageHeader, Section, Skeleton, formatDate } from '../ui.jsx';

export default function Nilai() {
    const [nilai, setNilai] = useState([]);
    const [rataRata, setRataRata] = useState(0);
    const [poin, setPoin] = useState(null);
    const [memuat, setMemuat] = useState(true);
    const [error, setError] = useState('');
    const [reload, setReload] = useState(0);
    const [batasRiwayat, setBatasRiwayat] = useState(10);
    const [batasNilai, setBatasNilai] = useState(10);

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
                    <Skeleton className="h-52 w-full rounded-2xl" />
                    <Skeleton className="h-24 w-full rounded-2xl" />
                    <Skeleton className="h-24 w-full rounded-2xl" />
                </>
            )}

            {!memuat && error && <ErrorState onRetry={() => setReload((v) => v + 1)}>{error}</ErrorState>}

            {!memuat && !error && (
                <>
                    <PoinCard poin={poin} detailed className="animate-rise" />

                    <Card className="bg-brand/[0.04] ring-brand/10 dark:bg-brand-2/[0.06] dark:ring-brand-2/15">
                        <div className="flex items-start gap-3">
                            <div className="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-brand/10 text-brand-text dark:bg-brand-2/15 dark:text-brand-2">
                                <Info size={17} />
                            </div>
                            <div>
                                <div className="text-sm font-semibold text-ink">Cara mendapat poin</div>
                                <p className="mt-0.5 text-[13px] leading-relaxed text-mute-soft">
                                    Piket hadir +2 · Kegiatan hadir +3 · Logbook disetujui +10 · Logbook harian +3.
                                    Poin dihitung per bulan kalender Asia/Jakarta.
                                </p>
                            </div>
                        </div>
                    </Card>

                    <Section
                        title="Riwayat poin bulan ini"
                        action={rataRata ? <span className="text-xs font-medium text-mute-faint">Rata-rata nilai {Number(rataRata).toFixed(1)}</span> : null}
                    >
                        {(!poin || poin.riwayat?.length === 0) && (
                            <Empty icon={Star} title="Belum ada mutasi poin">
                                Poin akan muncul setelah absensi atau logbook Anda disetujui.
                            </Empty>
                        )}
                        {poin?.riwayat?.length > 0 && (
                            <>
                                <List>
                                    {poin.riwayat.slice(0, batasRiwayat).map((m) => (
                                        <ListRow key={m.id} className="items-center">
                                            <div className="min-w-0 flex-1">
                                                <div className="truncate text-sm font-medium text-strong">{m.keterangan || labelSumber(m.sumber)}</div>
                                                <div className="text-xs text-mute-faint">{formatDate(m.periode)} · versi {m.versi}</div>
                                            </div>
                                            <div className={`text-[15px] font-semibold tabular-nums ${Number(m.nilai) >= 0 ? 'text-green-800 dark:text-green-400' : 'text-red-700 dark:text-red-400'}`}>
                                                {Number(m.nilai) >= 0 ? '+' : ''}{m.nilai}
                                            </div>
                                        </ListRow>
                                    ))}
                                </List>
                                {poin.riwayat.length > batasRiwayat && (
                                    <Button type="button" variant="secondary" full onClick={() => setBatasRiwayat((v) => v + 10)}>
                                        Tampilkan lebih banyak ({poin.riwayat.length - batasRiwayat} lagi)
                                    </Button>
                                )}
                            </>
                        )}
                    </Section>

                    <Section title="Nilai per kegiatan">
                        {nilai.length === 0 && (
                            <Empty icon={Trophy} title="Belum ada nilai kegiatan">
                                Nilai muncul setelah koordinator menilai hasil kerja Anda.
                            </Empty>
                        )}
                        {nilai.length > 0 && (
                            <>
                                <List>
                                    {nilai.slice(0, batasNilai).map((n) => (
                                        <ListRow key={n.id}>
                                            <div className="min-w-0 flex-1">
                                                <div className="truncate text-sm font-semibold tracking-[-0.01em] text-ink">{n.kegiatan?.nama}</div>
                                                <div className="mt-1.5 grid grid-cols-2 gap-x-4 gap-y-1 text-xs tabular-nums text-mute-soft">
                                                    <Kriteria label="Partisipasi" v={n.kriteria?.partisipasi} />
                                                    <Kriteria label="Ketepatan waktu" v={n.kriteria?.ketepatan_waktu} />
                                                    <Kriteria label="Kualitas tugas" v={n.kriteria?.kualitas_tugas} />
                                                    <Kriteria label="Kualitas logbook" v={n.kriteria?.kualitas_logbook} />
                                                </div>
                                                {n.catatan && <div className="mt-2 rounded-xl bg-surface-soft px-3 py-1.5 text-[13px] text-mute">{n.catatan}</div>}
                                            </div>
                                            <div
                                                className={`shrink-0 rounded-xl px-3 py-2 text-lg font-semibold tabular-nums ${
                                                    n.nilai_total >= 80 ? 'bg-green-500/10 text-green-800 dark:text-green-400' : n.nilai_total >= 60 ? 'bg-amber-500/10 text-amber-800 dark:text-amber-300' : 'bg-red-500/10 text-red-700 dark:text-red-400'
                                                }`}
                                            >
                                                {Number(n.nilai_total).toFixed(1)}
                                            </div>
                                        </ListRow>
                                    ))}
                                </List>
                                {nilai.length > batasNilai && (
                                    <Button type="button" variant="secondary" full onClick={() => setBatasNilai((v) => v + 10)}>
                                        Tampilkan lebih banyak ({nilai.length - batasNilai} lagi)
                                    </Button>
                                )}
                            </>
                        )}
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
