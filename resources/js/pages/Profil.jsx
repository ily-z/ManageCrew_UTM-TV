import React, { useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { LogOut, ShieldCheck } from 'lucide-react';
import { api } from '../api';
import { useAuth } from '../auth.jsx';
import {
    Avatar,
    Button,
    Card,
    Empty,
    Field,
    FileField,
    FormMessage,
    List,
    ListRow,
    PageHeader,
    ROLE_LABEL,
    Section,
    Skeleton,
    formatDate,
    inputCls,
    isCrewRole,
} from '../ui.jsx';

export default function Profil() {
    const { user, setUser, logout } = useAuth();
    const navigate = useNavigate();
    const [noHp, setNoHp] = useState(user.no_hp || '');
    const [angkatan, setAngkatan] = useState(user.angkatan || '');
    const [foto, setFoto] = useState(null);
    const [fotoKey, setFotoKey] = useState(0);
    const [msg, setMsg] = useState('');
    const [error, setError] = useState('');
    const [busy, setBusy] = useState(false);
    const [evaluasi, setEvaluasi] = useState([]);
    const [memuatEvaluasi, setMemuatEvaluasi] = useState(isCrewRole(user.role));

    useEffect(() => {
        if (!isCrewRole(user.role)) return;

        let batal = false;
        setMemuatEvaluasi(true);
        api('/evaluasi/saya')
            .then((d) => {
                if (!batal) setEvaluasi(d.evaluasi || []);
            })
            .catch(() => {})
            .finally(() => {
                if (!batal) setMemuatEvaluasi(false);
            });

        return () => { batal = true; };
    }, [user.role]);

    async function submit(e) {
        e.preventDefault();
        setMsg('');
        setError('');
        setBusy(true);

        const form = new FormData();
        form.append('no_hp', noHp);
        form.append('angkatan', angkatan);
        if (foto) form.append('foto', foto);

        try {
            const d = await api('/me', { method: 'PUT', body: form, isForm: true });
            setUser(d.user);
            setMsg(d.message);
            setFoto(null);
            setFotoKey((v) => v + 1);
        } catch (err) {
            setError(err.message);
        } finally {
            setBusy(false);
        }
    }

    async function handleLogout() {
        await logout();
        navigate('/login');
    }

    const divisiTampil = user.divisiRelasi?.nama || user.divisi || '-';

    return (
        <div className="space-y-6">
            <PageHeader
                eyebrow="Akun"
                title="Profil"
                description="Perbarui kontak dan lihat evaluasi bulanan Anda."
            />

            <div className="grid gap-6 lg:grid-cols-5 lg:items-start">
                <div className="lg:sticky lg:top-8 lg:col-span-2">
                    <Card>
                        <div className="flex items-center gap-4">
                            <Avatar user={user} size="lg" />
                            <div className="min-w-0">
                                <div className="truncate text-base font-semibold text-ink">{user.name}</div>
                                <div className="truncate text-sm text-mute-soft">{user.email}</div>
                                <div className="mt-1.5 flex flex-wrap gap-1.5 text-[11px]">
                                    <span className="rounded-full bg-amber-100 px-2 py-0.5 font-semibold text-amber-800 dark:bg-amber-500/15 dark:text-amber-300">
                                        {ROLE_LABEL[user.role] || user.role}
                                    </span>
                                    <span className={`inline-flex items-center gap-1 rounded-full px-2 py-0.5 font-semibold ${user.status_aktif ? 'bg-green-100 text-green-800 dark:bg-green-500/15 dark:text-green-400' : 'bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-400'}`}>
                                        <ShieldCheck size={11} />
                                        {user.status_aktif ? 'Aktif' : 'Nonaktif'}
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div className="mt-4 border-t border-line pt-3 text-[13px] text-mute-soft">
                            Divisi: <span className="font-medium text-body">{divisiTampil}</span>
                        </div>
                    </Card>
                </div>

                <div className="lg:col-span-3">
                    <Card>
                        <form onSubmit={submit} className="space-y-3" aria-busy={busy}>
                            <Field label="No. HP" hint="Dipakai admin untuk menghubungi Anda terkait jadwal.">
                                <input name="no_hp" value={noHp} onChange={(e) => setNoHp(e.target.value)} className={inputCls} inputMode="tel" autoComplete="tel" />
                            </Field>

                            <Field as="div" label="Divisi" hint="Divisi ditetapkan admin. Hubungi koordinator bila perlu perubahan.">
                                <div className="flex min-h-11 items-center rounded-xl bg-surface-soft px-3.5 text-sm font-medium text-body" aria-readonly="true">
                                    {divisiTampil}
                                </div>
                            </Field>

                            <Field label="Angkatan">
                                <input value={angkatan} onChange={(e) => setAngkatan(e.target.value)} className={inputCls} />
                            </Field>

                            <FileField
                                key={fotoKey}
                                label="Ganti foto profil"
                                accept="image/*"
                                onChange={(e) => setFoto(e.target.files?.[0] || null)}
                                fileName={foto?.name}
                                hint="Gunakan foto wajah yang jelas. Maksimal 2 MB."
                            />

                            <p className="text-xs leading-relaxed text-mute-faint">
                                Nama dan email berasal dari akun login dan tidak bisa diubah manual.
                            </p>

                            <FormMessage type="success">{msg}</FormMessage>
                            <FormMessage type="error">{error}</FormMessage>

                            <Button type="submit" full size="lg" disabled={busy}>
                                {busy ? 'Menyimpan…' : 'Simpan perubahan'}
                            </Button>
                        </form>
                    </Card>

                    {isCrewRole(user.role) && (
                        <Section title="Evaluasi bulanan" className="mt-6">
                            {memuatEvaluasi && (
                                <div className="space-y-2">
                                    <Skeleton className="h-24 w-full rounded-2xl" />
                                    <Skeleton className="h-24 w-full rounded-2xl" />
                                </div>
                            )}
                            {!memuatEvaluasi && evaluasi.length === 0 && (
                                <Empty title="Belum ada evaluasi bulanan">
                                    Catatan dari koordinator akan muncul di sini.
                                </Empty>
                            )}
                            {evaluasi.length > 0 && (
                                <List>
                                    {evaluasi.map((e) => (
                                        <ListRow key={e.id}>
                                            <div className="min-w-0 flex-1">
                                                <div className="flex items-center justify-between gap-2">
                                                    <span className="text-[13px] font-semibold text-strong">{e.bulan_label}</span>
                                                    {e.penilai && <span className="text-xs text-mute-faint">oleh {e.penilai}</span>}
                                                </div>
                                                <p className="mt-2 whitespace-pre-wrap text-sm leading-relaxed text-mute">{e.catatan}</p>
                                                {e.diubah_at && (
                                                    <div className="mt-2 border-t border-line pt-2 text-[11px] text-mute-faint">
                                                        Diperbarui {formatDate(e.diubah_at)}
                                                    </div>
                                                )}
                                            </div>
                                        </ListRow>
                                    ))}
                                </List>
                            )}
                        </Section>
                    )}
                </div>
            </div>

            <Card>
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <div className="text-sm font-semibold text-ink">Keluar dari akun</div>
                        <p className="mt-0.5 text-xs leading-relaxed text-mute-soft">
                            Gunakan saat memakai perangkat bersama agar data absensi tidak terlihat akun lain.
                        </p>
                    </div>
                    <Button type="button" variant="danger" onClick={handleLogout}>
                        <LogOut size={16} /> Keluar
                    </Button>
                </div>
            </Card>
        </div>
    );
}
