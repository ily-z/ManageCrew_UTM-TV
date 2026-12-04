import React, { useEffect, useMemo, useState } from 'react';
import { Link } from 'react-router-dom';
import { CalendarOff, ChevronRight, FileText, Info } from 'lucide-react';
import { api } from '../api';
import {
    Button,
    Card,
    Empty,
    ErrorState,
    Field,
    List,
    ListRow,
    PageHeader,
    Section,
    Segmented,
    Skeleton,
    StatusBadge,
    formatDate,
    formatDateTime,
} from '../ui.jsx';

export default function Izin() {
    const [piket, setPiket] = useState([]);
    const [kegiatan, setKegiatan] = useState([]);
    const [tipe, setTipe] = useState('piket');
    const [jenis, setJenis] = useState('izin');
    const [referenceId, setReferenceId] = useState('');
    const [memuat, setMemuat] = useState(true);
    const [loadError, setLoadError] = useState('');
    const [reload, setReload] = useState(0);

    useEffect(() => {
        let batal = false;
        setMemuat(true);
        setLoadError('');

        Promise.all([
            api('/piket/saya'),
            api('/kegiatan/saya'),
        ]).then(([p, k]) => {
            if (batal) return;
            setPiket(p.jadwal_piket || []);
            setKegiatan(k.kegiatan || []);
            const piketTersedia = (p.jadwal_piket || []).find((o) => o.can_absen);
            const kegiatanTersedia = (k.kegiatan || []).find((o) => o.can_absen);
            if (piketTersedia) {
                setReferenceId(String(piketTersedia.id));
            } else if (kegiatanTersedia) {
                setTipe('kegiatan');
                setReferenceId(String(kegiatanTersedia.id));
            }
        }).catch((err) => {
            if (!batal) setLoadError(err.message);
        }).finally(() => {
            if (!batal) setMemuat(false);
        });

        return () => { batal = true; };
    }, [reload]);

    const options = useMemo(
        () => (tipe === 'piket' ? piket : kegiatan).filter((o) => o.can_absen),
        [tipe, piket, kegiatan],
    );

    function changeTipe(next) {
        setTipe(next);
        const daftar = (next === 'piket' ? piket : kegiatan).filter((o) => o.can_absen);
        setReferenceId(daftar[0] ? String(daftar[0].id) : '');
    }

    const tujuan = referenceId
        ? `/staff-muda/absen?tipe=${tipe}&id=${referenceId}&status=${jenis}`
        : null;

    return (
        <div className="space-y-6 pb-4">
            <PageHeader
                eyebrow="Pengajuan"
                title="Izin & Sakit"
                description="Pilih sesi yang sedang dibuka, lalu lengkapi keterangan dan bukti pada formulir absensi."
            />

            {loadError && <ErrorState onRetry={() => setReload((v) => v + 1)}>{loadError}</ErrorState>}

            <div className="grid gap-6 lg:grid-cols-5 lg:items-start">
                <div className="lg:col-span-3">
                    <Section title="Ajukan ketidakhadiran">
                        <Card>
                            {memuat ? (
                                <div className="space-y-3">
                                    <Skeleton className="h-12 w-full" />
                                    <Skeleton className="h-12 w-full" />
                                    <Skeleton className="h-11 w-full" />
                                </div>
                            ) : (
                                <div className="space-y-4">
                                    <div className="grid gap-3 sm:grid-cols-2">
                                        <Field as="div" label="Untuk">
                                            <Segmented
                                                label="Jenis sesi"
                                                value={tipe}
                                                onChange={changeTipe}
                                                options={[{ value: 'piket', label: 'Piket' }, { value: 'kegiatan', label: 'Kegiatan' }]}
                                            />
                                        </Field>
                                        <Field as="div" label="Jenis">
                                            <Segmented
                                                label="Jenis ketidakhadiran"
                                                value={jenis}
                                                onChange={setJenis}
                                                options={[{ value: 'izin', label: 'Izin' }, { value: 'sakit', label: 'Sakit' }]}
                                            />
                                        </Field>
                                    </div>

                                    <Field
                                        label={tipe === 'piket' ? 'Jadwal piket' : 'Kegiatan'}
                                        hint={options.length === 0 ? 'Belum ada sesi yang bisa diajukan saat ini.' : 'Hanya sesi yang sedang dibuka yang dapat diajukan.'}
                                    >
                                        <select
                                            value={referenceId}
                                            onChange={(e) => setReferenceId(e.target.value)}
                                            className="w-full rounded-xl border border-line-strong bg-surface px-3.5 py-2.5 text-[15px] text-ink outline-none transition focus:border-brand focus:ring-2 focus:ring-focus/30"
                                        >
                                            <option value="">— pilih —</option>
                                            {options.map((o) => (
                                                <option key={o.id} value={o.id}>
                                                    {formatDate(o.hari || o.tanggal)}{o.nama ? ` · ${o.nama}` : ''}
                                                </option>
                                            ))}
                                        </select>
                                    </Field>

                                    {options.length === 0 && (
                                        <div className="flex items-start gap-2 rounded-xl bg-amber-500/10 px-3 py-2.5 text-[13px] leading-relaxed text-amber-900 dark:text-amber-200">
                                            <Info size={15} className="mt-0.5 shrink-0" />
                                            <span>Belum ada jadwal {tipe === 'piket' ? 'piket' : 'kegiatan'} yang dapat diajukan.</span>
                                        </div>
                                    )}

                                    {tujuan ? (
                                        <Button as={Link} to={tujuan} full size="lg">
                                            Lanjut isi pengajuan <ChevronRight size={17} />
                                        </Button>
                                    ) : (
                                        <Button type="button" full size="lg" disabled>
                                            Lanjut isi pengajuan <ChevronRight size={17} />
                                        </Button>
                                    )}

                                    <p className="text-xs leading-relaxed text-mute-faint">
                                        Keterangan, lampiran bukti, dan pengiriman diselesaikan pada satu formulir absensi. Kamu bisa kembali ke halaman ini untuk melihat status.
                                    </p>
                                </div>
                            )}
                        </Card>
                    </Section>
                </div>

                <div className="lg:col-span-2">
                    <Section title="Riwayat absensi">
                        <Riwayat />
                    </Section>
                </div>
            </div>
        </div>
    );
}

function Riwayat() {
    const [data, setData] = useState({ piket: [], kegiatan: [] });
    const [memuat, setMemuat] = useState(true);
    const [error, setError] = useState('');
    const [batas, setBatas] = useState(8);

    useEffect(() => {
        let batal = false;
        setMemuat(true);
        setError('');

        api('/absen/riwayat').then((d) => {
            if (!batal) setData({ piket: d.piket || [], kegiatan: d.kegiatan || [] });
        }).catch((err) => {
            if (!batal) setError(err.message);
        }).finally(() => {
            if (!batal) setMemuat(false);
        });

        return () => { batal = true; };
    }, []);

    const rows = useMemo(() => [
        ...data.piket.map((a) => ({ ...a, _tipe: 'Piket', _slot: formatDate(a.jadwal_piket?.hari) })),
        ...data.kegiatan.map((a) => ({ ...a, _tipe: 'Kegiatan', _slot: a.kegiatan?.nama })),
    ].sort((a, b) => new Date(b.waktu_terima || b.waktu_scan || 0) - new Date(a.waktu_terima || a.waktu_scan || 0)), [data]);

    if (memuat) {
        return (
            <div className="space-y-2">
                {[0, 1].map((i) => <Skeleton key={i} className="h-20 w-full rounded-2xl" />)}
            </div>
        );
    }

    if (error) return <ErrorState>{error}</ErrorState>;
    if (rows.length === 0) {
        return (
            <Empty icon={CalendarOff} title="Belum ada riwayat">
                Absensi dan pengajuan izin Anda akan tampil di sini.
            </Empty>
        );
    }

    return (
        <div className="space-y-3">
            <List>
                {rows.slice(0, batas).map((a) => (
                    <ListRow key={`${a._tipe}-${a.id}`}>
                        <div className="min-w-0 flex-1">
                            <div className="truncate text-sm font-semibold text-ink">{a._slot}</div>
                            <div className="mt-0.5 flex items-center gap-1 text-[11px] font-semibold uppercase tracking-[0.12em] text-mute-faint">
                                <FileText size={12} /> {a._tipe}
                            </div>
                            {a.keterangan && <div className="mt-1 text-[13px] leading-relaxed text-mute-soft">{a.keterangan}</div>}
                            {(a.waktu_terima || a.waktu_scan) && (
                                <div className="mt-1 text-[11px] text-mute-faint">
                                    {formatDateTime(a.waktu_terima || a.waktu_scan)}
                                </div>
                            )}
                        </div>
                        <div className="flex shrink-0 flex-col items-end gap-1.5">
                            <StatusBadge status={a.status} />
                            {a.status_approval_izin && ['izin', 'sakit'].includes(a.status) && (
                                <StatusBadge status={a.status_approval_izin} />
                            )}
                        </div>
                    </ListRow>
                ))}
            </List>

            {rows.length > batas && (
                <Button type="button" variant="secondary" full onClick={() => setBatas((v) => v + 8)}>
                    Tampilkan lebih banyak ({rows.length - batas} lagi)
                </Button>
            )}
        </div>
    );
}
