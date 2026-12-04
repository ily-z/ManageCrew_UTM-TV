import React, { useEffect, useState } from 'react';
import { CheckCircle2, ChevronDown, ChevronLeft, ClipboardCheck, History, NotebookPen, Paperclip } from 'lucide-react';
import { api } from '../api';
import {
    Button,
    Card,
    Empty,
    ErrorState,
    Field,
    FileField,
    FormMessage,
    List,
    ListRow,
    PageHeader,
    Section,
    Segmented,
    Skeleton,
    StatusBadge,
    formatDate,
    formatDateTime,
    inputCls,
    todayWib,
} from '../ui.jsx';

const PERLU_TINDAKAN = ['draft', 'perlu_revisi'];

export default function Logbook() {
    const [kegiatan, setKegiatan] = useState([]);
    const [logbooks, setLogbooks] = useState([]);
    const [harian, setHarian] = useState([]);
    const [memuat, setMemuat] = useState(true);
    const [error, setError] = useState('');
    const [tab, setTab] = useState('tugas');
    const [aktif, setAktif] = useState(null);
    const [pesan, setPesan] = useState('');
    const [reload, setReload] = useState(0);
    const [batasTugas, setBatasTugas] = useState(8);
    const [batasMenunggu, setBatasMenunggu] = useState(8);
    const [batasHarian, setBatasHarian] = useState(8);
    const [batasRiwayat, setBatasRiwayat] = useState(8);

    useEffect(() => {
        let batal = false;
        setMemuat(true);
        setError('');

        Promise.all([
            api('/kegiatan/saya'),
            api('/logbook'),
        ]).then(([k, l]) => {
            if (batal) return;
            setKegiatan(k.kegiatan || []);
            setLogbooks(l.logbook || []);
            setHarian(l.harian || []);
        }).catch((err) => {
            if (!batal) setError(err.message);
        }).finally(() => {
            if (!batal) setMemuat(false);
        });

        return () => { batal = true; };
    }, [reload]);

    useEffect(() => {
        if (!pesan) return undefined;
        const timer = window.setTimeout(() => setPesan(''), 8000);
        return () => window.clearTimeout(timer);
    }, [pesan]);

    function refresh(message) {
        if (message) setPesan(message);
        setAktif(null);
        setReload((v) => v + 1);
    }

    const perluTindakan = kegiatan.filter((k) => !k.logbook || PERLU_TINDAKAN.includes(k.logbook.status));
    const menunggu = kegiatan.filter((k) => k.logbook && ['dikirim', 'disetujui'].includes(k.logbook.status));
    const riwayat = logbooks.filter((l) => !PERLU_TINDAKAN.includes(l.status));
    const tugasAktif = perluTindakan.find((k) => k.id === aktif) || null;

    const header = (
        <PageHeader
            eyebrow="Hasil kerja"
            title="Logbook"
            description="Isi hasil kerja, kirim untuk diperiksa, dan pantau catatan koordinator."
        />
    );

    if (memuat) {
        return (
            <div className="space-y-6">
                {header}
                <Skeleton className="h-12 w-full rounded-xl" />
                {[0, 1].map((i) => (
                    <Card key={i}>
                        <Skeleton className="h-5 w-2/3" />
                        <Skeleton className="mt-2 h-4 w-1/2" />
                        <Skeleton className="mt-4 h-24 w-full" />
                        <Skeleton className="mt-3 h-11 w-full" />
                    </Card>
                ))}
            </div>
        );
    }

    if (error) {
        return (
            <div className="space-y-6">
                {header}
                <ErrorState onRetry={() => setReload((v) => v + 1)}>{error}</ErrorState>
            </div>
        );
    }

    return (
        <div className="space-y-6">
            {header}

            {pesan && <FormMessage type="success">{pesan}</FormMessage>}

            <Segmented
                label="Bagian logbook"
                value={tab}
                onChange={(next) => { setTab(next); setAktif(null); }}
                options={[
                    { value: 'tugas', label: perluTindakan.length ? `Tugas (${perluTindakan.length})` : 'Tugas' },
                    { value: 'harian', label: 'Harian' },
                    { value: 'riwayat', label: riwayat.length ? `Riwayat (${riwayat.length})` : 'Riwayat' },
                ]}
            />

            {tab === 'tugas' && (
                tugasAktif ? (
                    <div className="space-y-4">
                        <button
                            type="button"
                            onClick={() => setAktif(null)}
                            className="inline-flex min-h-10 items-center gap-1 text-sm font-medium text-mute-soft hover:text-body"
                        >
                            <ChevronLeft size={18} /> Kembali ke daftar tugas
                        </button>
                        <LogbookEditForm
                            kegiatan={tugasAktif}
                            existing={tugasAktif.logbook}
                            onSaved={() => refresh('Logbook terkirim. Menunggu pemeriksaan koordinator.')}
                        />
                    </div>
                ) : (
                    <div className="space-y-6">
                        <Section
                            title="Perlu diisi"
                            action={<span className="text-xs font-medium text-mute-faint">{perluTindakan.length} tugas</span>}
                        >
                            {perluTindakan.length === 0 && (
                                <Empty icon={ClipboardCheck} title="Semua logbook sudah terkirim">
                                    Tidak ada tugas yang menunggu diisi. Kiriman baru akan muncul di sini.
                                </Empty>
                            )}
                            {perluTindakan.length > 0 && (
                                <List>
                                    {perluTindakan.slice(0, batasTugas).map((k) => (
                                        <ListRow key={k.id} className="items-center p-0">
                                            <button
                                                type="button"
                                                onClick={() => setAktif(k.id)}
                                                className="flex w-full items-center gap-3 px-4 py-3.5 text-left transition hover:bg-surface-soft"
                                            >
                                                <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-surface-soft text-mute-soft">
                                                    <NotebookPen size={16} strokeWidth={1.9} />
                                                </span>
                                                <span className="min-w-0 flex-1">
                                                    <span className="block truncate text-sm font-semibold text-ink">{k.nama}</span>
                                                    <span className="mt-0.5 block text-xs text-mute-soft">
                                                        {formatDate(k.tanggal)}
                                                        {k.waktu_mulai ? ` · ${String(k.waktu_mulai).slice(0, 5)}` : ''}
                                                        {k.logbook?.status === 'perlu_revisi' ? ' · Perlu revisi' : ''}
                                                    </span>
                                                </span>
                                                <StatusBadge status={k.logbook ? k.logbook.status : 'perlu_logbook'} />
                                                <ChevronDown size={16} className="-rotate-90 text-mute-ghost" />
                                            </button>
                                        </ListRow>
                                    ))}
                                </List>
                            )}
                            {perluTindakan.length > batasTugas && (
                                <div className="mt-3">
                                    <Button type="button" variant="secondary" full onClick={() => setBatasTugas((v) => v + 8)}>
                                        Tampilkan lebih banyak
                                    </Button>
                                </div>
                            )}
                        </Section>

                        {menunggu.length > 0 && (
                            <Section title="Status kiriman">
                                <List>
                                    {menunggu.slice(0, batasMenunggu).map((k) => (
                                        <ListRow key={k.id} className="items-center">
                                            <div className="min-w-0 flex-1">
                                                <div className="truncate text-sm font-semibold tracking-[-0.01em] text-ink">{k.nama}</div>
                                                <div className="mt-0.5 text-xs text-mute-soft">
                                                    {k.logbook.status === 'disetujui'
                                                        ? 'Logbook sudah disetujui.'
                                                        : 'Menunggu pemeriksaan koordinator.'}
                                                </div>
                                            </div>
                                            <StatusBadge status={k.logbook.status} />
                                        </ListRow>
                                    ))}
                                </List>
                                {menunggu.length > batasMenunggu && (
                                    <div className="mt-3">
                                        <Button type="button" variant="secondary" full onClick={() => setBatasMenunggu((v) => v + 8)}>
                                            Tampilkan lebih banyak
                                        </Button>
                                    </div>
                                )}
                            </Section>
                        )}
                    </div>
                )
            )}

            {tab === 'harian' && (
                <div className="space-y-6">
                    <HarianForm onSaved={() => refresh('Logbook harian tersimpan. Poin +3 untuk kiriman pertama hari ini.')} />

                    <Section
                        title="Riwayat harian"
                        action={<span className="text-xs font-medium text-mute-faint">{harian.length} entri</span>}
                    >
                        {harian.length === 0 && (
                            <Empty icon={NotebookPen} title="Belum ada logbook harian">
                                Catat aktivitas hari ini untuk mendapat poin.
                            </Empty>
                        )}
                        {harian.length > 0 && (
                            <List>
                                {harian.slice(0, batasHarian).map((h) => (
                                    <ListRow key={h.id}>
                                        <div className="min-w-0 flex-1">
                                            <div className="flex items-start justify-between gap-3">
                                                <div className="text-sm font-semibold tracking-[-0.01em] text-ink">{formatDate(h.tanggal)}</div>
                                                <span className="inline-flex items-center gap-1 rounded-full bg-green-500/10 px-2.5 py-1 text-xs font-semibold text-green-800 dark:text-green-400">
                                                    <CheckCircle2 size={12} /> Tersimpan
                                                </span>
                                            </div>
                                            <p className="mt-1.5 whitespace-pre-line text-sm leading-relaxed text-mute">{h.uraian}</p>
                                            {h.hasil && (
                                                <div className="mt-2 rounded-xl bg-surface-soft px-3 py-2 text-[13px] text-mute">
                                                    Hasil: {h.hasil}
                                                </div>
                                            )}
                                            {h.file_lampiran && (
                                                <a
                                                    href={`/api/logbook/harian/${h.id}/lampiran`}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    className="mt-2 inline-flex items-center gap-1 text-[13px] font-medium text-brand-text hover:underline dark:text-brand-2"
                                                >
                                                    <Paperclip size={14} /> Lihat lampiran
                                                </a>
                                            )}
                                        </div>
                                    </ListRow>
                                ))}
                            </List>
                        )}
                        {harian.length > batasHarian && (
                            <div className="mt-3">
                                <Button type="button" variant="secondary" full onClick={() => setBatasHarian((v) => v + 8)}>
                                    Tampilkan lebih banyak
                                </Button>
                            </div>
                        )}
                    </Section>
                </div>
            )}

            {tab === 'riwayat' && (
                <Section
                    title="Riwayat pemeriksaan"
                    action={<span className="text-xs font-medium text-mute-faint">{riwayat.length} logbook</span>}
                >
                    {riwayat.length === 0 && (
                        <Empty icon={History} title="Belum ada logbook terkirim">
                            Logbook yang sudah dikirim akan muncul di sini beserta catatan pemeriksa.
                        </Empty>
                    )}
                    {riwayat.length > 0 && (
                        <List>
                            {riwayat.slice(0, batasRiwayat).map((l) => (
                                <ListRow key={l.id}>
                                    <details className="group w-full">
                                        <summary className="flex cursor-pointer list-none items-start justify-between gap-3">
                                            <span className="min-w-0">
                                                <span className="block truncate text-sm font-semibold tracking-[-0.01em] text-ink">
                                                    {l.kegiatan?.nama || 'Kegiatan'}
                                                </span>
                                                <span className="mt-0.5 block text-xs text-mute-faint">
                                                    Versi {l.versi || 1}
                                                    {l.diperiksa_at
                                                        ? ` · Diperiksa ${formatDateTime(l.diperiksa_at)}`
                                                        : l.submitted_at ? ` · Dikirim ${formatDateTime(l.submitted_at)}` : ''}
                                                </span>
                                            </span>
                                            <span className="flex shrink-0 items-center gap-2">
                                                <StatusBadge status={l.status} />
                                                <ChevronDown size={16} className="text-mute-ghost transition group-open:rotate-180" />
                                            </span>
                                        </summary>

                                        <p className="mt-2 whitespace-pre-line text-sm leading-relaxed text-mute">{l.isi}</p>
                                        {l.catatan_admin && (
                                            <div className={`mt-2 rounded-xl px-3 py-2 text-[13px] ${l.status === 'perlu_revisi' ? 'bg-red-500/10 text-red-700 dark:text-red-400' : 'bg-green-500/10 text-green-800 dark:text-green-400'}`}>
                                                Catatan pemeriksa: {l.catatan_admin}
                                            </div>
                                        )}
                                        {l.file_lampiran && (
                                            <a
                                                href={`/api/logbook/${l.id}/lampiran`}
                                                target="_blank"
                                                rel="noreferrer"
                                                className="mt-2 inline-flex items-center gap-1 text-[13px] font-medium text-brand-text hover:underline dark:text-brand-2"
                                            >
                                                <Paperclip size={14} /> Lihat lampiran
                                            </a>
                                        )}
                                    </details>
                                </ListRow>
                            ))}
                        </List>
                    )}
                    {riwayat.length > batasRiwayat && (
                        <div className="mt-3">
                            <Button type="button" variant="secondary" full onClick={() => setBatasRiwayat((v) => v + 8)}>
                                Tampilkan lebih banyak
                            </Button>
                        </div>
                    )}
                </Section>
            )}
        </div>
    );
}

function LogbookEditForm({ kegiatan, existing, onSaved }) {
    const [error, setError] = useState('');
    const [busy, setBusy] = useState(false);

    async function submit(e) {
        e.preventDefault();
        const formEl = e.target;
        const isi = formEl.isi.value;
        if (!isi || isi.length < 10) {
            setError('Logbook minimal 10 karakter.');
            return;
        }
        setBusy(true);
        setError('');

        const form = new FormData();
        form.append('isi', isi);
        form.append('versi', String(existing?.versi || 1));
        if (formEl.lampiran.files[0]) form.append('lampiran', formEl.lampiran.files[0]);

        try {
            if (existing) {
                await api(`/logbook/${existing.id}`, { method: 'PUT', body: form, isForm: true });
            } else {
                form.append('kegiatan_id', kegiatan.id);
                await api('/logbook', { method: 'POST', body: form, isForm: true });
            }
            onSaved();
        } catch (err) {
            setError(err.message);
        } finally {
            setBusy(false);
        }
    }

    return (
        <Card>
            <div className="mb-2 flex flex-wrap items-start justify-between gap-2">
                <div className="min-w-0">
                    <div className="text-base font-semibold tracking-tight text-ink">{kegiatan.nama}</div>
                    <div className="mt-0.5 text-xs text-mute-faint">
                        {existing?.status === 'perlu_revisi' ? 'Perbaiki sesuai catatan pemeriksa.' : 'Tulis hasil kerja Anda pada kegiatan ini.'}
                    </div>
                </div>
                {existing?.status === 'perlu_revisi' && <StatusBadge status="perlu_revisi" />}
            </div>

            {existing?.catatan_admin && (
                <div className="mb-2 rounded-xl bg-red-500/10 px-3 py-2 text-[13px] leading-relaxed text-red-700 dark:text-red-400">
                    Catatan pemeriksa: {existing.catatan_admin}
                </div>
            )}

            {existing?.file_lampiran && (
                <a
                    href={`/api/logbook/${existing.id}/lampiran`}
                    target="_blank"
                    rel="noreferrer"
                    className="mb-2 inline-flex items-center gap-1 text-xs font-medium text-brand-text hover:underline dark:text-brand-2"
                >
                    <Paperclip size={13} /> Lihat lampiran saat ini
                </a>
            )}

            <form onSubmit={submit} className="space-y-3" aria-busy={busy}>
                <Field label="Hasil kerja">
                    <textarea
                        name="isi"
                        rows={5}
                        defaultValue={existing?.isi || ''}
                        placeholder="Ceritakan hasil kerja pada kegiatan ini…"
                        className={inputCls}
                        required
                        minLength={10}
                    />
                </Field>
                <FileField
                    label="Lampiran (opsional)"
                    name="lampiran"
                    accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.xls,.xlsx,.zip"
                    hint="Foto atau dokumen hasil kerja, maksimal 10 MB. Berkas disimpan privat."
                />
                <FormMessage type="error">{error}</FormMessage>
                <Button type="submit" full size="lg" disabled={busy}>
                    {busy ? 'Mengirim…' : existing ? 'Kirim ulang logbook' : 'Kirim logbook'}
                </Button>
            </form>
        </Card>
    );
}

function HarianForm({ onSaved }) {
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');
    const [namaBerkas, setNamaBerkas] = useState('');
    const hariIni = todayWib();

    async function submit(e) {
        e.preventDefault();
        const formEl = e.target;
        setBusy(true);
        setError('');

        const form = new FormData();
        form.append('tanggal', formEl.tanggal.value);
        form.append('uraian', formEl.uraian.value);
        form.append('hasil', formEl.hasil.value);
        if (formEl.lampiran.files[0]) form.append('lampiran', formEl.lampiran.files[0]);

        try {
            await api('/logbook/harian', { method: 'POST', body: form, isForm: true });
            formEl.reset();
            formEl.tanggal.value = hariIni;
            setNamaBerkas('');
            onSaved();
        } catch (err) {
            setError(err.message);
        } finally {
            setBusy(false);
        }
    }

    return (
        <Card>
            <div className="mb-3">
                <div className="text-base font-semibold tracking-tight text-ink">Tulis logbook harian</div>
                <p className="mt-0.5 text-xs leading-relaxed text-mute-soft">
                    Satu entri per hari. Poin +3 diberikan untuk kiriman pertama; revisi tidak menambah poin.
                </p>
            </div>
            <form onSubmit={submit} className="space-y-3" aria-busy={busy}>
                <Field label="Tanggal">
                    <input type="date" name="tanggal" defaultValue={hariIni} max={hariIni} className={inputCls} required />
                </Field>
                <Field label="Uraian aktivitas">
                    <textarea name="uraian" rows={3} minLength={10} required placeholder="Apa yang Anda kerjakan hari ini?" className={inputCls} />
                </Field>
                <Field label="Hasil (opsional)">
                    <textarea name="hasil" rows={2} placeholder="Hasil atau capaian…" className={inputCls} />
                </Field>
                <FileField
                    label="Lampiran (opsional)"
                    name="lampiran"
                    accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.xls,.xlsx,.zip"
                    onChange={(e) => setNamaBerkas(e.target.files?.[0]?.name || '')}
                    fileName={namaBerkas}
                    hint="Foto atau dokumen pendukung, maksimal 10 MB."
                />
                <FormMessage type="error">{error}</FormMessage>
                <Button type="submit" full size="lg" disabled={busy}>
                    {busy ? 'Menyimpan…' : 'Simpan logbook harian'}
                </Button>
            </form>
        </Card>
    );
}
