import React, { useEffect, useState } from 'react';
import { CalendarOff, FileText, Info } from 'lucide-react';
import { api } from '../api';
import {
    Card,
    Empty,
    ErrorState,
    Field,
    FileField,
    FormMessage,
    PageHeader,
    Section,
    Segmented,
    Skeleton,
    StatusBadge,
    btnPrimary,
    formatDate,
    formatDateTime,
    inputCls,
} from '../ui.jsx';

export default function Izin() {
    const [piket, setPiket] = useState([]);
    const [kegiatan, setKegiatan] = useState([]);
    const [tipe, setTipe] = useState('piket');
    const [jenis, setJenis] = useState('izin');
    const [referenceId, setReferenceId] = useState('');
    const [keterangan, setKeterangan] = useState('');
    const [bukti, setBukti] = useState(null);
    const [msg, setMsg] = useState('');
    const [error, setError] = useState('');
    const [busy, setBusy] = useState(false);
    const [memuat, setMemuat] = useState(true);
    const [loadError, setLoadError] = useState('');
    const [reload, setReload] = useState(0);
    const [riwayatKey, setRiwayatKey] = useState(0);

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

    function pilihanSesi(t) {
        return (t === 'piket' ? piket : kegiatan).filter((o) => o.can_absen);
    }

    function changeTipe(t) {
        setTipe(t);
        const daftar = pilihanSesi(t);
        setReferenceId(daftar[0] ? String(daftar[0].id) : '');
    }

    async function submit(e) {
        e.preventDefault();
        setBusy(true);
        setError('');
        setMsg('');

        if (!referenceId) {
            setError('Pilih jadwal atau kegiatan terlebih dahulu.');
            setBusy(false);
            return;
        }
        if (keterangan.trim().length < 5) {
            setError('Keterangan wajib diisi minimal 5 karakter.');
            setBusy(false);
            return;
        }
        if (!bukti) {
            setError('Bukti izin atau sakit wajib diunggah.');
            setBusy(false);
            return;
        }

        const form = new FormData();
        form.append('tipe', tipe);
        form.append('reference_id', referenceId);
        form.append('jenis', jenis);
        form.append('keterangan', keterangan);
        form.append('bukti', bukti);

        try {
            const d = await api('/absen/izin', { method: 'POST', body: form, isForm: true });
            setMsg(d.message);
            setKeterangan('');
            setBukti(null);
            setRiwayatKey((v) => v + 1);
        } catch (err) {
            setError(err.message);
        } finally {
            setBusy(false);
        }
    }

    const options = pilihanSesi(tipe);

    return (
        <div className="space-y-6">
            <PageHeader
                eyebrow="Pengajuan"
                title="Izin & Sakit"
                description="Ajukan ketidakhadiran dengan bukti yang jelas agar mudah diperiksa koordinator."
            />

            {loadError && <ErrorState onRetry={() => setReload((v) => v + 1)}>{loadError}</ErrorState>}

            <div className="grid gap-6 lg:grid-cols-5 lg:items-start">
                <div className="lg:col-span-3">
                    <Section title="Formulir pengajuan">
                        <Card>
                            {memuat ? (
                                <div className="space-y-3">
                                    <Skeleton className="h-12 w-full" />
                                    <Skeleton className="h-12 w-full" />
                                    <Skeleton className="h-24 w-full" />
                                    <Skeleton className="h-11 w-full" />
                                </div>
                            ) : (
                                <form onSubmit={submit} className="space-y-4" aria-busy={busy}>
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
                                        hint={options.length === 0 ? 'Belum ada sesi yang bisa diajukan.' : 'Hanya sesi yang sedang dibuka yang bisa diajukan.'}
                                    >
                                        <select
                                            required
                                            value={referenceId}
                                            onChange={(e) => setReferenceId(e.target.value)}
                                            className={inputCls}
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
                                        <div className="flex items-start gap-2 rounded-xl bg-amber-500/10 px-3 py-2.5 text-[13px] leading-relaxed text-amber-800 dark:text-amber-200">
                                            <Info size={15} className="mt-0.5 shrink-0" />
                                            <span>Belum ada jadwal {tipe === 'piket' ? 'piket' : 'kegiatan'} yang dapat diajukan.</span>
                                        </div>
                                    )}

                                    <Field label="Keterangan" hint="Jelaskan alasan secara singkat dan jelas.">
                                        <textarea
                                            required
                                            minLength={5}
                                            rows={3}
                                            value={keterangan}
                                            onChange={(e) => setKeterangan(e.target.value)}
                                            placeholder="Jelaskan alasan izin/sakit…"
                                            className={inputCls}
                                        />
                                    </Field>

                                    <FileField
                                        key={riwayatKey}
                                        label="Bukti (wajib)"
                                        accept="image/*,application/pdf"
                                        onChange={(e) => setBukti(e.target.files?.[0] || null)}
                                        fileName={bukti?.name}
                                        hint="Unggah surat atau foto bukti (maks. 8 MB). Pastikan teks terbaca."
                                    />

                                    <FormMessage type="success">{msg}</FormMessage>
                                    <FormMessage type="error">{error}</FormMessage>

                                    <button
                                        type="submit"
                                        disabled={busy || options.length === 0}
                                        className={`${btnPrimary} w-full`}
                                    >
                                        {busy ? 'Mengirim…' : 'Kirim pengajuan'}
                                    </button>
                                </form>
                            )}
                        </Card>
                    </Section>
                </div>

                <div className="lg:col-span-2">
                    <Section title="Riwayat absensi">
                        <Riwayat refreshKey={riwayatKey} />
                    </Section>
                </div>
            </div>
        </div>
    );
}

function Riwayat({ refreshKey }) {
    const [data, setData] = useState({ piket: [], kegiatan: [] });
    const [memuat, setMemuat] = useState(true);
    const [error, setError] = useState('');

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
    }, [refreshKey]);

    const rows = [
        ...data.piket.map((a) => ({ ...a, _tipe: 'Piket', _slot: formatDate(a.jadwal_piket?.hari) })),
        ...data.kegiatan.map((a) => ({ ...a, _tipe: 'Kegiatan', _slot: a.kegiatan?.nama })),
    ];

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
        <>
            {rows.map((a) => (
                <Card key={`${a._tipe}-${a.id}`}>
                    <div className="flex items-start justify-between gap-2">
                        <div className="min-w-0">
                            <div className="truncate text-[14px] font-semibold text-ink">{a._slot}</div>
                            <div className="mt-0.5 flex items-center gap-1 text-[10px] font-bold uppercase tracking-[0.12em] text-mute-faint">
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
                    </div>
                </Card>
            ))}
        </>
    );
}
