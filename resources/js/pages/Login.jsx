import React, { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { ArrowLeft, Eye, EyeOff } from 'lucide-react';
import { useAuth } from '../auth.jsx';
import { ThemeToggle } from '../theme.jsx';
import { Button, Field, FormMessage, inputCls, isCrewHome } from '../ui.jsx';

function GoogleIcon() {
    return (
        <svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true">
            <path fill="#FFC107" d="M43.6 20.1H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.9 1.2 8 3l5.7-5.7C33.9 6.1 29.2 4 24 4 13 4 4 13 4 24s9 20 20 20 20-9 20-20c0-1.3-.1-2.6-.4-3.9z" />
            <path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.9 18.9 12 24 12c3.1 0 5.9 1.2 8 3l5.7-5.7C33.9 6.1 29.2 4 24 4 16.3 4 9.7 8.4 6.3 14.7z" />
            <path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-8.1l-6.5 5C9.5 39.6 16.2 44 24 44z" />
            <path fill="#1976D2" d="M43.6 20.1H42V20H24v8h11.3c-.8 2.3-2.3 4.3-4.1 6l6.2 5.2C36.9 39.2 44 34 44 24c0-1.3-.1-2.6-.4-3.9z" />
        </svg>
    );
}

export default function Login() {
    const { loginWithPassword } = useAuth();
    const navigate = useNavigate();
    const [email, setEmail] = useState('');
    const [password, setPassword] = useState('');
    const [showPassword, setShowPassword] = useState(false);
    const [error, setError] = useState('');
    const [busy, setBusy] = useState(false);

    const params = new URLSearchParams(window.location.search);
    const googleError = params.get('error');

    async function submit(e) {
        e.preventDefault();
        setBusy(true);
        setError('');
        try {
            const data = await loginWithPassword(email, password);
            const tujuan = data?.redirect || '/staff-muda';

            if (isCrewHome(tujuan)) {
                navigate(tujuan);
            } else {
                window.location.replace(tujuan);
            }
        } catch (err) {
            setError(err.message);
        } finally {
            setBusy(false);
        }
    }

    return (
        <div className="flex min-h-dvh items-center justify-center bg-page p-4">
            <div className="w-full max-w-[420px]">
                <div className="mb-4 flex items-center justify-between gap-2">
                    <Link to="/" className="inline-flex min-h-10 items-center gap-1.5 text-[13px] font-medium text-mute-soft hover:text-body">
                        <ArrowLeft size={16} /> Kembali ke halaman utama
                    </Link>
                    <ThemeToggle />
                </div>

                <div className="rounded-3xl bg-surface p-6 shadow-card ring-1 ring-line sm:p-8">
                    <div className="mb-6 text-center">
                        <div className="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-white p-2 shadow-sm ring-1 ring-line">
                            <img src="/img/logo-utmtv.png" alt="Logo UTM TV" className="h-full w-full object-contain" />
                        </div>
                        <h1 className="text-2xl font-bold tracking-tight text-ink">Portal Crew UTM TV</h1>
                        <p className="mt-1 text-sm leading-relaxed text-mute-soft">
                            Masuk untuk absen piket, mengisi logbook, dan melihat poin.
                        </p>
                    </div>

                    {googleError === 'nonaktif' && <div className="mb-3"><FormMessage>Akun Anda dinonaktifkan admin.</FormMessage></div>}
                    {googleError === 'google' && <div className="mb-3"><FormMessage>Login Google gagal. Coba lagi.</FormMessage></div>}

                    <Button as="a" href="/api/auth/google/redirect" variant="secondary" full size="lg">
                        <GoogleIcon /> Masuk dengan Google
                    </Button>

                    <div className="my-5 flex items-center gap-3 text-[11px] font-medium uppercase tracking-wider text-mute-faint">
                        <span className="h-px flex-1 bg-line" /> atau <span className="h-px flex-1 bg-line" />
                    </div>

                    {error && <div className="mb-3"><FormMessage>{error}</FormMessage></div>}

                    <form onSubmit={submit} className="space-y-3">
                        <Field label="Email">
                            <input
                                type="email"
                                name="email"
                                required
                                autoComplete="email"
                                placeholder="nama@utmtv.ac.id"
                                value={email}
                                onChange={(e) => setEmail(e.target.value)}
                                className={inputCls}
                            />
                        </Field>

                        <Field label="Password">
                            <div className="relative">
                                <input
                                    type={showPassword ? 'text' : 'password'}
                                    name="password"
                                    required
                                    autoComplete="current-password"
                                    placeholder="Masukkan password"
                                    value={password}
                                    onChange={(e) => setPassword(e.target.value)}
                                    className={`${inputCls} pr-12`}
                                />
                                <button
                                    type="button"
                                    onClick={() => setShowPassword((v) => !v)}
                                    aria-label={showPassword ? 'Sembunyikan password' : 'Tampilkan password'}
                                    className="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-xl text-mute-faint hover:text-mute"
                                >
                                    {showPassword ? <EyeOff size={18} /> : <Eye size={18} />}
                                </button>
                            </div>
                        </Field>

                        <Button type="submit" full size="lg" disabled={busy}>
                            {busy ? 'Memproses…' : 'Masuk'}
                        </Button>
                    </form>

                    <p className="mt-5 text-center text-[11px] leading-relaxed text-mute-faint">
                        Belum punya akses? Hubungi admin redaksi.
                    </p>
                </div>
            </div>
        </div>
    );
}
