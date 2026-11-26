import React, { useEffect, useRef, useState } from 'react';
import { Link, useNavigate, useSearchParams } from 'react-router-dom';
import { AlertCircle, Camera, Check, CheckCircle2, ChevronLeft, Loader2, Lock, MapPin, RefreshCw } from 'lucide-react';
import { api } from '../api';
import { Card, Field, FileField, FormMessage, Segmented, StatusBadge, formatDate, formatDateTime, inputCls } from '../ui.jsx';

const STATUS_FINAL = ['hadir', 'terlambat', 'izin', 'sakit'];

async function kompresFoto(file) {
    if (!file || !file.type.startsWith('image/') || file.size < 400 * 1024) return file;
    if (typeof createImageBitmap !== 'function') return file;

    try {
        const bitmap = await createImageBitmap(file);
        const skala = Math.min(1, 1600 / Math.max(bitmap.width, bitmap.height));
        const kanvas = document.createElement('canvas');
        kanvas.width = Math.max(1, Math.round(bitmap.width * skala));
        kanvas.height = Math.max(1, Math.round(bitmap.height * skala));

        const konteks = kanvas.getContext('2d');
        konteks.drawImage(bitmap, 0, 0, kanvas.width, kanvas.height);
        bitmap.close?.();

        const blob = await new Promise((resolve) => kanvas.toBlob(resolve, 'image/jpeg', 0.82));
        if (!blob || blob.size >= file.size) return file;

        const nama = file.name.replace(/\.[^.]+$/, '') || 'foto';
        return new File([blob], `${nama}.jpg`, { type: 'image/jpeg' });
    } catch {
        return file;
    }
}

function kunciPermintaan(tipe, id) {
    const storageKey = `absen-key-${tipe}-${id}`;
    let kunci = sessionStorage.getItem(storageKey);
    if (!kunci) {
        kunci = (typeof crypto !== 'undefined' && crypto.randomUUID)
            ? crypto.randomUUID()
            : `${Date.now()}-${Math.random().toString(16).slice(2)}`;
        sessionStorage.setItem(storageKey, kunci);
    }
    return kunci;
}

export default function Absen() {
    const [params] = useSearchParams();
    const navigate = useNavigate();
    const tipe = params.get('tipe') === 'kegiatan' ? 'kegiatan' : 'piket';
    const id = Number(params.get('id'));

    const [sesi, setSesi] = useState(null);
    const [memuat, setMemuat] = useState(true);
    const [status, setStatus] = useState('hadir');
    const [keterangan, setKeterangan] = useState('');
    const [foto, setFoto] = useState(null);
    const [preview, setPreview] = useState('');
    const [memprosesFoto, setMemprosesFoto] = useState(false);
    const [bukti, setBukti] = useState(null);
    const [lokasi, setLokasi] = useState(null);
    const [lokasiError, setLokasiError] = useState('');
    const [mencariLokasi, setMencariLokasi] = useState(false);
    const [busy, setBusy] = useState(false);
    const [hasil, setHasil] = useState(null);
    const [error, setError] = useState('');
    const fotoInput = useRef(null);

    const kunci = kunciPermintaan(tipe, id);

    useEffect(() => {
        let batal = false;

        api(tipe === 'piket' ? '/piket/saya' : '/kegiatan/saya')
            .then((d) => {
                if (batal) return;
                const daftar = tipe === 'piket' ? d.jadwal_piket : d.kegiatan;
                const item = daftar.find((s) => Number(s.id) === id) || null;
                setSesi(item);

                const absensi = item?.absensi;
                if (absensi && STATUS_FINAL.includes(absensi.status)) {
                    setHasil({
                        status: absensi.status,
                        waktu_terima: absensi.waktu_terima || absensi.waktu_scan,
                        tersimpan: true,
                    });
                }
            })
            .catch((err) => setError(err.message))
            .finally(() => !batal && setMemuat(false));

        return () => { batal = true; };
    }, [tipe, id]);

    useEffect(() => () => {
        if (preview) URL.revokeObjectURL(preview);
    }, [preview]);

    async function pilihFoto(e) {
        const file = e.target.files?.[0];
        if (!file) return;

        setMemprosesFoto(true);
        const siap = await kompresFoto(file);
        if (preview) URL.revokeObjectURL(preview);
        setFoto(siap);
        setPreview(URL.createObjectURL(siap));
        setError('');
        setMemprosesFoto(false);
    }

    function ambilLokasi() {
        return new Promise((resolve) => {
            if (!navigator.geolocation) {
                setLokasiError('Perangkat tidak mendukung lokasi. Coba dari ponsel lain.');
                resolve(null);
                return;
            }

            setMencariLokasi(true);
            setLokasiError('');

            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    const data = {
                        lat: pos.coords.latitude,
                        lng: pos.coords.longitude,
                        akurasi: pos.coords.accuracy,
                    };
                    setLokasi(data);
                    setMencariLokasi(false);
                    resolve(data);
                },
                () => {
                    setLokasiError('Lokasi belum tersedia. Aktifkan izin lokasi lalu coba lagi.');
                    setMencariLokasi(false);
                    resolve(null);
                },
                { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 },
            );
        });
    }

    async function submit(e) {
        e.preventDefault();
        setError('');

        if (status === 'hadir') {
            if (!foto) {
                setError('Foto kehadiran wajib diambil.');
                return;
            }
            let posisi = lokasi;
            if (!posisi) {
                posisi = await ambilLokasi();
            }
            if (!posisi) {
                setError('Lokasi belum tersedia. Absensi belum terkirim.');
                return;
            }
        } else {
            if (keterangan.trim().length < 3) {
                setError('Keterangan wajib diisi.');
                return;
            }
            if (!bukti) {
                setError('Bukti izin atau sakit wajib diunggah.');
                return;
            }
        }

        setBusy(true);

        const form = new FormData();
        form.append('tipe', tipe);
        form.append('reference_id', String(id));
        form.append('status', status);
        form.append('kunci_permintaan', kunci);
        if (keterangan) form.append('keterangan', keterangan);
        if (foto) form.append('foto', foto);
        if (bukti) form.append('bukti', bukti);
        if (lokasi) {
            form.append('lokasi_lat', String(lokasi.lat));
            form.append('lokasi_lng', String(lokasi.lng));
        }

        try {
            const d = await api('/absen/kirim', { method: 'POST', body: form, isForm: true });
            setHasil(d);
            sessionStorage.removeItem(`absen-key-${tipe}-${id}`);
        } catch (err) {
            setError(`${err.message} Isian tetap tersimpan. Tekan kirim lagi untuk mencoba.`);
        } finally {
            setBusy(false);
        }
    }

    if (memuat) {
        return (
            <div className="flex min-h-[60vh] items-center justify-center">
                <div className="h-6 w-6 animate-spin rounded-full border-2 border-mute-ghost border-t-amber-500" />
            </div>
        );
    }

    if (!sesi) {
        return (
            <div className="mx-auto max-w-md space-y-4">
                <Link to="/staff-muda" className="inline-flex items-center gap-1 text-sm font-medium text-mute-soft">
                    <ChevronLeft size={18} /> Kembali ke Hari ini
                </Link>
                <Card>
                    <p className="text-[15px] text-mute">Sesi absensi tidak ditemukan atau bukan milik Anda.</p>
                </Card>
            </div>
        );
    }

    const tanggal = sesi.hari || sesi.tanggal;
    const nama = sesi.nama || 'Piket Redaksi';
    const jam = `${String(sesi.jam_mulai || sesi.waktu_mulai || '').slice(0, 5)} – ${String(sesi.jam_selesai || sesi.waktu_selesai || '').slice(0, 5)}`;
    const sudahLewat = sesi.can_absen === false;

    if (hasil) {
        return (
            <div className="mx-auto max-w-md space-y-4">
                <Link to="/staff-muda" className="inline-flex items-center gap-1 text-sm font-medium text-mute-soft">
                    <ChevronLeft size={18} /> Kembali ke Hari ini
                </Link>

                <Card className="text-center">
                    <div className="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-green-500/10">
                        <Check size={32} className="text-green-600 dark:text-green-400" strokeWidth={2.5} />
                    </div>
                    <div className="mt-3 text-[19px] font-bold tracking-tight text-ink">
                        Absensi tersimpan
                    </div>
                    <div className="mt-1 text-[14px] text-mute-soft">{nama}</div>
                    <div className="mt-1 text-[13px] text-mute-soft">{formatDate(tanggal)} · {jam}</div>

                    <div className="mt-4 flex flex-wrap items-center justify-center gap-2">
                        <StatusBadge status={hasil.status} />
                        {hasil.tersimpan && <span className="text-[12px] font-medium text-green-700 dark:text-green-400">Sudah tercatat sebelumnya</span>}
                    </div>

                    <div className="mt-3 rounded-xl bg-surface-soft px-3 py-2 text-[13px] text-mute" aria-live="polite">
                        Diterima {formatDateTime(hasil.waktu_terima || hasil.waktu_scan)}
                    </div>

                    <Link
                        to="/staff-muda"
                        className="mt-5 flex min-h-11 w-full items-center justify-center rounded-xl bg-brand px-4 text-[15px] font-semibold text-white shadow-sm shadow-brand/20"
                    >
                        Kembali ke beranda
                    </Link>
                    <Link to="/staff-muda/izin" className="mt-2 flex min-h-11 w-full items-center justify-center rounded-xl text-[13px] font-semibold text-mute-soft hover:bg-surface-soft">
                        Lihat riwayat absensi
                    </Link>
                </Card>
            </div>
        );
    }

    if (sudahLewat) {
        return (
            <div className="mx-auto max-w-md space-y-4">
                <Link to="/staff-muda" className="inline-flex items-center gap-1 text-sm font-medium text-mute-soft">
                    <ChevronLeft size={18} /> Kembali ke Hari ini
                </Link>

                <Card className="text-center">
                    <div className="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-surface-soft text-mute-soft">
                        <Lock size={28} />
                    </div>
                    <div className="mt-3 text-[19px] font-bold tracking-tight text-ink">Sesi belum bisa diabsen</div>
                    <div className="mt-1 text-[14px] text-mute-soft">{nama}</div>
                    <div className="mt-1 text-[13px] text-mute-soft">{formatDate(tanggal)} · {jam}</div>
                    <p className="mx-auto mt-3 max-w-xs text-[13px] leading-relaxed text-mute-soft">
                        {sesi.sedang_terbuka
                            ? 'Anda tidak terdaftar pada sesi ini.'
                            : 'Waktu absensi sesi ini sudah lewat.'}
                        {' '}Hubungi koordinator bila perlu koreksi.
                    </p>
                    <Link
                        to="/staff-muda"
                        className="mt-5 flex min-h-11 w-full items-center justify-center rounded-xl bg-brand px-4 text-[15px] font-semibold text-white"
                    >
                        Kembali ke beranda
                    </Link>
                </Card>
            </div>
        );
    }

    return (
        <div className="mx-auto max-w-md space-y-4 pb-36 md:pb-24">
            <Link to="/staff-muda" className="inline-flex items-center gap-1 text-sm font-medium text-mute-soft">
                <ChevronLeft size={18} /> Kembali ke Hari ini
            </Link>

            <div>
                <h1 className="text-[24px] font-bold tracking-tight text-ink">Absen {tipe === 'piket' ? 'Piket' : 'Kegiatan'}</h1>
                <div className="mt-1 text-[14px] font-medium text-mute">{nama}</div>
                <div className="text-[13px] text-mute-soft">{formatDate(tanggal)} · {jam}</div>
            </div>

            <div className="flex items-center gap-2 text-[10px] font-bold uppercase tracking-[0.14em] text-mute-faint">
                <span className="flex h-6 w-6 items-center justify-center rounded-full bg-brand text-[11px] text-white">1</span>
                <span>Status</span>
                <span className="h-px flex-1 bg-line" aria-hidden="true" />
                <span className="flex h-6 w-6 items-center justify-center rounded-full bg-brand/10 text-[11px] text-brand-text dark:bg-brand-2/15">2</span>
                <span>{status === 'hadir' ? 'Foto & lokasi' : 'Keterangan & bukti'}</span>
            </div>

            <Card>
                <form id="absen-form" onSubmit={submit} className="space-y-4" aria-busy={busy}>
                    <Field
                        as="div"
                        label="Status"
                        hint={status === 'hadir' ? 'Hadir memerlukan foto dan lokasi.' : 'Izin atau sakit memerlukan keterangan dan bukti.'}
                    >
                        <Segmented
                            label="Status absensi"
                            value={status}
                            onChange={(v) => { setStatus(v); setError(''); }}
                            options={[
                                { value: 'hadir', label: 'Hadir' },
                                { value: 'izin', label: 'Izin' },
                                { value: 'sakit', label: 'Sakit' },
                            ]}
                        />
                    </Field>

                    {status === 'hadir' ? (
                        <>
                            <div className="rounded-xl bg-amber-500/10 px-3.5 py-2.5 text-[13px] leading-relaxed text-amber-800 dark:text-amber-200">
                                Siapkan foto wajah di lokasi {tipe === 'piket' ? 'piket' : 'kegiatan'}. Foto dan lokasi hanya dipakai untuk verifikasi dan disimpan privat.
                            </div>

                            <Field as="div" label="Foto kehadiran" hint="Foto wajah di lokasi, maksimal 8 MB. Foto besar diperkecil otomatis agar hemat kuota.">
                                <input
                                    ref={fotoInput}
                                    type="file"
                                    accept="image/*"
                                    onChange={pilihFoto}
                                    className="sr-only"
                                />
                                {preview ? (
                                    <div className="space-y-2">
                                        <img src={preview} alt="Pratinjau foto kehadiran" className="w-full rounded-xl object-cover" style={{ aspectRatio: '4 / 3' }} />
                                        <button
                                            type="button"
                                            onClick={() => fotoInput.current?.click()}
                                            className="flex min-h-11 w-full items-center justify-center gap-2 rounded-xl border border-line-strong bg-surface px-4 text-[14px] font-semibold text-body transition hover:bg-surface-soft"
                                        >
                                            <RefreshCw size={16} /> Ganti foto
                                        </button>
                                    </div>
                                ) : (
                                    <button
                                        type="button"
                                        onClick={() => fotoInput.current?.click()}
                                        disabled={memprosesFoto}
                                        aria-busy={memprosesFoto}
                                        className="flex min-h-24 w-full flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed border-line-strong bg-surface-soft px-4 text-[14px] font-semibold text-mute transition hover:bg-surface-soft disabled:opacity-60"
                                    >
                                        <Camera size={24} /> {memprosesFoto ? 'Menyiapkan foto…' : 'Ambil atau pilih foto'}
                                    </button>
                                )}
                            </Field>

                            <Field as="div" label="Lokasi" hint="Lokasi hanya dipakai untuk verifikasi kehadiran dan tidak ditampilkan di laporan.">
                                <div className="space-y-2">
                                    <button
                                        type="button"
                                        onClick={ambilLokasi}
                                        disabled={mencariLokasi}
                                        aria-busy={mencariLokasi}
                                        className={`flex min-h-11 w-full items-center justify-center gap-2 rounded-xl border px-4 text-[14px] font-semibold transition disabled:opacity-60 ${
                                            lokasi
                                                ? 'border-green-200 bg-green-50 text-green-700 dark:border-green-500/30 dark:bg-green-500/10 dark:text-green-400'
                                                : 'border-line-strong bg-surface text-body hover:bg-surface-soft'
                                        }`}
                                    >
                                        {lokasi ? <CheckCircle2 size={16} /> : <MapPin size={16} />}
                                        {mencariLokasi ? 'Mencari lokasi…' : lokasi ? 'Perbarui lokasi' : 'Aktifkan lokasi'}
                                    </button>
                                    <div
                                        className={`flex items-start gap-1.5 text-[12px] leading-relaxed ${lokasiError ? 'text-red-600 dark:text-red-400' : 'text-mute-soft'}`}
                                        aria-live="polite"
                                    >
                                        {lokasiError
                                            ? <AlertCircle size={14} className="mt-0.5 shrink-0" />
                                            : <MapPin size={14} className="mt-0.5 shrink-0" />}
                                        <span>
                                            {lokasi
                                                ? `Lokasi siap (akurasi ±${Math.round(lokasi.akurasi || 0)} m)`
                                                : lokasiError || 'Lokasi belum tersedia.'}
                                        </span>
                                    </div>
                                </div>
                            </Field>
                        </>
                    ) : (
                        <>
                            <Field label="Keterangan" hint="Jelaskan alasan secara singkat agar koordinator mudah memeriksa.">
                                <textarea
                                    required
                                    minLength={5}
                                    rows={3}
                                    value={keterangan}
                                    onChange={(e) => setKeterangan(e.target.value)}
                                    placeholder="Jelaskan alasan izin atau sakit…"
                                    className={inputCls}
                                />
                            </Field>

                            <FileField
                                label="Bukti (wajib)"
                                accept="image/*,application/pdf"
                                onChange={(e) => setBukti(e.target.files?.[0] || null)}
                                fileName={bukti?.name}
                                hint="Unggah surat atau foto bukti (maks. 8 MB). Pastikan teks terbaca."
                            />
                        </>
                    )}

                    <FormMessage type="error">{error}</FormMessage>
                </form>
            </Card>

            <div
                className="fixed inset-x-0 bottom-0 z-10 border-t border-line bg-page-glass px-4 pt-3 backdrop-blur-xl md:bottom-6 md:left-1/2 md:w-full md:max-w-md md:-translate-x-1/2 md:rounded-2xl md:border md:border-line md:shadow-xl"
                style={{ paddingBottom: 'calc(env(safe-area-inset-bottom, 0px) + 0.75rem)' }}
            >
                <button
                    form="absen-form"
                    type="submit"
                    disabled={busy || memprosesFoto}
                    aria-busy={busy}
                    className="flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-brand px-4 py-3 text-[16px] font-bold text-white shadow-sm shadow-brand/20 transition hover:bg-[#1f2a78] active:scale-[0.99] disabled:opacity-50 dark:hover:bg-[#3a4bb8]"
                >
                    {busy ? <><Loader2 size={18} className="animate-spin" /> Mengirim…</> : memprosesFoto ? 'Menyiapkan foto…' : 'Kirim absensi'}
                </button>
                <p className="mt-1 text-center text-[10px] text-mute-faint">
                    Isian tetap tersimpan bila jaringan terputus. Kirim ulang memakai kunci yang sama.
                </p>
            </div>
        </div>
    );
}
