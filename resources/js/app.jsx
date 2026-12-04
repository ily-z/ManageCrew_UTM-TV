import React, { lazy, Suspense, useEffect, useRef, useState } from 'react';
import { createRoot } from 'react-dom/client';
import { BrowserRouter, Link, Navigate, NavLink, Route, Routes, useLocation, useNavigate } from 'react-router-dom';
import { ChevronDown, ChevronLeft, FileText, Home, LogOut, NotebookPen, Star, User } from 'lucide-react';
import { AuthProvider, useAuth } from './auth.jsx';
import { ThemeProvider, ThemeToggle } from './theme.jsx';
import { Avatar, PageFallback, ROLE_LABEL, Spinner, formatDate, homeForRole, isCrewRole, todayWib } from './ui.jsx';
import Login from './pages/Login.jsx';
import OAuthCallback from './pages/OAuthCallback.jsx';

const Dashboard = lazy(() => import('./pages/Dashboard.jsx'));
const Absen = lazy(() => import('./pages/Absen.jsx'));
const Izin = lazy(() => import('./pages/Izin.jsx'));
const Logbook = lazy(() => import('./pages/Logbook.jsx'));
const Nilai = lazy(() => import('./pages/Nilai.jsx'));
const Profil = lazy(() => import('./pages/Profil.jsx'));

const NAV = [
    { to: '/staff-muda', label: 'Beranda', icon: Home },
    { to: '/staff-muda/izin', label: 'Izin', icon: FileText },
    { to: '/staff-muda/logbook', label: 'Logbook', icon: NotebookPen },
    { to: '/staff-muda/nilai', label: 'Poin', icon: Star },
    { to: '/staff-muda/profil', label: 'Profil', icon: User },
];

const SIDEBAR_NAV = NAV.filter((item) => item.to !== '/staff-muda/profil');

function isStaffRole(role) {
    return Boolean(role) && !isCrewRole(role);
}

const PAGE_META = [
    { prefix: '/staff-muda/absen', title: 'Absensi', eyebrow: 'Kehadiran' },
    { prefix: '/staff-muda/izin', title: 'Izin & Sakit', eyebrow: 'Pengajuan' },
    { prefix: '/staff-muda/logbook', title: 'Logbook', eyebrow: 'Hasil kerja' },
    { prefix: '/staff-muda/nilai', title: 'Poin & Nilai', eyebrow: 'Apresiasi' },
    { prefix: '/staff-muda/profil', title: 'Profil', eyebrow: 'Akun' },
    { prefix: '/staff-muda', title: 'Beranda', eyebrow: 'Hari ini' },
];

function metaUntuk(pathname) {
    return PAGE_META.find((m) => pathname === m.prefix || pathname.startsWith(`${m.prefix}/`))
        || { title: 'UTM TV', eyebrow: 'Portal Crew' };
}

function ScrollToTop() {
    const { pathname } = useLocation();

    useEffect(() => {
        window.scrollTo(0, 0);
    }, [pathname]);

    return null;
}

function Shell({ children }) {
    const { user, logout } = useAuth();
    const navigate = useNavigate();
    const location = useLocation();
    const meta = metaUntuk(location.pathname);
    const modeFokus = location.pathname.startsWith('/staff-muda/absen');
    const [accountOpen, setAccountOpen] = useState(false);
    const accountRef = useRef(null);
    const accountButtonRef = useRef(null);
    const mainRef = useRef(null);
    const previousPath = useRef(location.pathname);
    const isHome = location.pathname === '/staff-muda';

    useEffect(() => {
        setAccountOpen(false);
    }, [location.pathname]);

    useEffect(() => {
        if (previousPath.current === location.pathname) return;
        previousPath.current = location.pathname;
        mainRef.current?.focus({ preventScroll: true });
    }, [location.pathname]);

    useEffect(() => {
        if (!accountOpen) return undefined;

        function handlePointer(event) {
            if (accountRef.current && !accountRef.current.contains(event.target)) {
                setAccountOpen(false);
            }
        }

        function handleKey(event) {
            if (event.key === 'Escape') {
                setAccountOpen(false);
                accountButtonRef.current?.focus();
            }
        }

        document.addEventListener('pointerdown', handlePointer);
        document.addEventListener('keydown', handleKey);

        return () => {
            document.removeEventListener('pointerdown', handlePointer);
            document.removeEventListener('keydown', handleKey);
        };
    }, [accountOpen]);

    async function handleLogout() {
        setAccountOpen(false);
        await logout();
        navigate('/login');
    }

    function kembali() {
        if (location.key === 'default') {
            navigate('/staff-muda');
        } else {
            navigate(-1);
        }
    }

    return (
        <div className="min-h-dvh bg-page text-body antialiased">
            <a
                href="#konten"
                className="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-xl focus:bg-surface focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-brand-text focus:shadow-lg"
            >
                Lewati ke konten
            </a>

            {!modeFokus && (
                <aside className="fixed inset-y-0 left-0 z-30 hidden w-64 flex-col border-r border-line bg-surface-glass backdrop-blur-xl md:flex">
                    <Link to="/staff-muda" className="flex items-center gap-3 px-5 py-6">
                        <span className="flex h-10 w-10 items-center justify-center rounded-xl bg-white ring-1 ring-line">
                            <img src="/img/logo-utmtv.png" alt="" className="h-6 w-auto" />
                        </span>
                        <span className="min-w-0">
                            <span className="block text-[15px] font-bold tracking-tight text-ink">UTM TV</span>
                            <span className="block text-[11px] font-medium text-mute-faint">Portal Crew</span>
                        </span>
                    </Link>

                    <nav className="flex-1 space-y-1 overflow-y-auto px-3 pb-4" aria-label="Navigasi utama">
                        {SIDEBAR_NAV.map((n) => {
                            const Icon = n.icon;
                            return (
                                <NavLink
                                    key={n.to}
                                    to={n.to}
                                    end={n.to === '/staff-muda'}
                                    className={({ isActive }) =>
                                        `flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition duration-200 ease-soft ${
                                            isActive
                                                ? 'bg-brand/[0.09] text-brand-text dark:bg-brand-2/15 dark:text-brand-2'
                                                : 'text-mute-soft hover:bg-surface-soft hover:text-ink'
                                        }`
                                    }
                                >
                                    {({ isActive }) => (
                                        <>
                                            <Icon size={18} strokeWidth={isActive ? 2.2 : 1.9} />
                                            {n.label}
                                            {isActive && <span className="ml-auto h-1.5 w-1.5 rounded-full bg-brand dark:bg-brand-2" aria-hidden="true" />}
                                        </>
                                    )}
                                </NavLink>
                            );
                        })}
                    </nav>
                </aside>
            )}

            {!modeFokus && (
                <header
                    className="sticky top-0 z-20 border-b border-line bg-page-glass backdrop-blur-xl md:hidden"
                    style={{ paddingTop: 'env(safe-area-inset-top, 0px)' }}
                >
                    <div className="mx-auto flex max-w-3xl items-center justify-between gap-3 px-4 py-2.5">
                        {isHome ? (
                            <Link to="/staff-muda" className="flex min-w-0 items-center gap-2.5">
                                <img src="/img/logo-utmtv.png" alt="" className="h-8 w-auto" />
                                <span className="min-w-0">
                                    <span className="block text-[11px] font-bold uppercase tracking-[0.16em] text-mute-faint">
                                        Portal Crew
                                    </span>
                                    <span className="block truncate text-[15px] font-semibold leading-tight text-ink">
                                        UTM TV
                                    </span>
                                </span>
                            </Link>
                        ) : (
                            <div className="flex min-w-0 items-center gap-1.5">
                                <button
                                    type="button"
                                    onClick={kembali}
                                    aria-label="Kembali"
                                    className="-ml-1.5 flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-mute-soft transition hover:bg-surface-soft hover:text-strong"
                                >
                                    <ChevronLeft size={20} />
                                </button>
                                <div className="min-w-0">
                                    <span className="block text-[11px] font-semibold uppercase tracking-[0.14em] text-mute-faint">
                                        {meta.eyebrow}
                                    </span>
                                    <span className="block truncate text-[15px] font-semibold leading-tight tracking-[-0.01em] text-ink">
                                        {meta.title}
                                    </span>
                                </div>
                            </div>
                        )}
                        <div className="flex shrink-0 items-center gap-1">
                            <ThemeToggle />
                            <Link
                                to="/staff-muda/profil"
                                aria-label="Buka profil"
                                className="rounded-full ring-2 ring-white transition hover:ring-brand-2/40 active:scale-95 dark:ring-page"
                            >
                                <Avatar user={user} size="sm" />
                            </Link>
                        </div>
                    </div>
                </header>
            )}

            <div className={modeFokus ? '' : 'md:pl-64'}>
                {!modeFokus && (
                    <header className="sticky top-0 z-20 hidden border-b border-line bg-page-glass backdrop-blur-xl md:block">
                        <div className="mx-auto flex max-w-5xl items-center justify-between gap-4 px-8 py-2.5">
                            <div className="min-w-0">
                                <p className="text-[11px] font-semibold uppercase tracking-[0.14em] text-mute-faint">{meta.eyebrow}</p>
                                <p className="truncate text-sm font-semibold leading-tight text-strong">{meta.title}</p>
                            </div>

                            <div className="flex shrink-0 items-center gap-2">
                                <span className="hidden text-xs font-medium text-mute-faint lg:inline">
                                    {formatDate(todayWib())}
                                </span>
                                <ThemeToggle />
                                <span className="mx-1 hidden h-6 w-px bg-line sm:block" aria-hidden="true" />
                                <div className="relative" ref={accountRef}>
                                    <button
                                        type="button"
                                        ref={accountButtonRef}
                                        onClick={() => setAccountOpen((v) => !v)}
                                        aria-expanded={accountOpen}
                                        aria-controls="akun-menu"
                                        className="flex items-center gap-2.5 rounded-xl px-2 py-1.5 transition hover:bg-surface-soft"
                                    >
                                        <Avatar user={user} size="sm" />
                                        <span className="hidden min-w-0 text-left sm:block">
                                            <span className="block max-w-[160px] truncate text-[13px] font-semibold text-strong">
                                                {user?.name}
                                            </span>
                                            <span className="block max-w-[160px] truncate text-[11px] text-mute-faint">
                                                {user?.divisiRelasi?.nama || user?.divisi || ROLE_LABEL[user?.role] || user?.role}
                                            </span>
                                        </span>
                                        <ChevronDown
                                            size={15}
                                            className={`hidden text-mute-ghost transition-transform sm:block ${accountOpen ? 'rotate-180' : ''}`}
                                            aria-hidden="true"
                                        />
                                    </button>

                                    {accountOpen && (
                                        <nav
                                            id="akun-menu"
                                            aria-label="Menu akun"
                                            className="absolute right-0 mt-2 w-60 rounded-2xl border border-line bg-surface p-1.5 shadow-float ring-1 ring-line"
                                        >
                                            <div className="px-3 py-2">
                                                <p className="truncate text-[13px] font-semibold text-strong">{user?.name}</p>
                                                <p className="truncate text-[11px] text-mute-faint">{user?.email}</p>
                                            </div>
                                            <div className="my-1 h-px bg-line" aria-hidden="true" />
                                            <Link
                                                to="/staff-muda/profil"
                                                className="flex min-h-11 items-center gap-2.5 rounded-xl px-3 text-[13px] font-medium text-mute transition hover:bg-surface-soft hover:text-strong"
                                            >
                                                <User size={16} /> Profil saya
                                            </Link>
                                            <button
                                                type="button"
                                                onClick={handleLogout}
                                                className="flex min-h-11 w-full items-center gap-2.5 rounded-xl px-3 text-[13px] font-medium text-red-600 transition hover:bg-red-500/10 dark:text-red-400"
                                            >
                                                <LogOut size={16} /> Keluar
                                            </button>
                                        </nav>
                                    )}
                                </div>
                            </div>
                        </div>
                    </header>
                )}

                <main
                    id="konten"
                    ref={mainRef}
                    tabIndex={-1}
                    className={`mx-auto max-w-3xl px-4 pt-5 md:max-w-5xl md:px-8 md:pb-12 md:pt-8 ${modeFokus ? 'pb-12 pt-[calc(env(safe-area-inset-top,0px)+1.25rem)]' : 'pb-32'} focus:outline-none`}
                >
                    {children}
                </main>
            </div>

            {!modeFokus && (
                <nav
                    className="fixed inset-x-0 bottom-0 z-20 border-t border-line bg-surface-glass backdrop-blur-xl md:hidden"
                    style={{ paddingBottom: 'env(safe-area-inset-bottom, 0px)' }}
                    aria-label="Navigasi bawah"
                >
                    <div className="mx-auto grid max-w-3xl grid-cols-5 gap-1 px-2 py-1.5">
                        {NAV.map((n) => {
                            const Icon = n.icon;
                            return (
                                <NavLink
                                    key={n.to}
                                    to={n.to}
                                    end={n.to === '/staff-muda'}
                                    className={({ isActive }) =>
                                        `flex min-h-12 flex-col items-center justify-center gap-1 text-[11px] font-semibold leading-none transition duration-200 ease-soft ${
                                            isActive ? 'text-brand-text dark:text-brand-2' : 'text-mute-faint hover:text-mute'
                                        }`
                                    }
                                >
                                    {({ isActive }) => (
                                        <>
                                            <span className={`flex h-7 w-12 items-center justify-center rounded-full transition duration-200 ease-soft ${isActive ? 'bg-brand/[0.09] dark:bg-brand-2/15' : ''}`}>
                                                <Icon size={20} strokeWidth={isActive ? 2.2 : 1.7} />
                                            </span>
                                            {n.label}
                                        </>
                                    )}
                                </NavLink>
                            );
                        })}
                    </div>
                </nav>
            )}
        </div>
    );
}

function PanelRedirect({ to }) {
    useEffect(() => {
        window.location.replace(to);
    }, [to]);

    return (
        <div className="flex min-h-dvh items-center justify-center bg-page">
            <Spinner />
        </div>
    );
}

function Protected({ children }) {
    const { user, loading } = useAuth();
    if (loading) {
        return (
            <div className="flex min-h-dvh items-center justify-center bg-page">
                <Spinner />
            </div>
        );
    }
    if (!user) return <Navigate to="/login" replace />;
    if (isStaffRole(user.role)) return <PanelRedirect to={homeForRole(user.role)} />;
    return (
        <Shell>
            <Suspense fallback={<PageFallback />}>{children}</Suspense>
        </Shell>
    );
}

export default function App() {
    return (
        <>
            <ScrollToTop />
            <Routes>
            <Route path="/login" element={<Login />} />
            <Route path="/oauth/callback" element={<OAuthCallback />} />
            <Route path="/staff-muda" element={<Protected><Dashboard /></Protected>} />
            <Route path="/staff-muda/absen" element={<Protected><Absen /></Protected>} />
            <Route path="/staff-muda/izin" element={<Protected><Izin /></Protected>} />
            <Route path="/staff-muda/logbook" element={<Protected><Logbook /></Protected>} />
            <Route path="/staff-muda/nilai" element={<Protected><Nilai /></Protected>} />
            <Route path="/staff-muda/profil" element={<Protected><Profil /></Protected>} />
            <Route path="/beranda" element={<Navigate to="/staff-muda" replace />} />
            <Route path="/absen" element={<Navigate to="/staff-muda/absen" replace />} />
            <Route path="/izin" element={<Navigate to="/staff-muda/izin" replace />} />
            <Route path="/logbook" element={<Navigate to="/staff-muda/logbook" replace />} />
            <Route path="/nilai" element={<Navigate to="/staff-muda/nilai" replace />} />
            <Route path="/profil" element={<Navigate to="/staff-muda/profil" replace />} />
            <Route path="*" element={<Navigate to="/staff-muda" replace />} />
            </Routes>
        </>
    );
}

createRoot(document.getElementById('root')).render(
    <React.StrictMode>
        <ThemeProvider>
            <BrowserRouter>
                <AuthProvider>
                    <App />
                </AuthProvider>
            </BrowserRouter>
        </ThemeProvider>
    </React.StrictMode>,
);
