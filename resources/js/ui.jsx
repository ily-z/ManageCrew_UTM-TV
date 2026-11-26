import React, { useId } from 'react';
import { AlertTriangle, Paperclip, RefreshCw } from 'lucide-react';

export const inputCls =
    'w-full rounded-xl border border-line-strong bg-surface px-3.5 py-2.5 text-[15px] text-ink outline-none transition placeholder:text-mute-faint focus:border-brand focus:ring-2 focus:ring-brand/15 dark:focus:border-brand-2 dark:focus:ring-brand-2/25';

export const btnPrimary =
    'inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-brand px-4 text-[15px] font-semibold text-white shadow-sm shadow-brand/20 transition hover:bg-[#1f2a78] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-2/60 focus-visible:ring-offset-2 focus-visible:ring-offset-page active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-50 dark:hover:bg-[#3a4bb8]';

export const btnSecondary =
    'inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-line-strong bg-surface px-4 text-[14px] font-semibold text-body transition hover:bg-surface-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-2/50 focus-visible:ring-offset-2 focus-visible:ring-offset-page active:scale-[0.99] disabled:opacity-50';

const STATUS_STYLE = {
    hadir: 'bg-green-500/10 text-green-700 dark:text-green-400',
    terlambat: 'bg-amber-500/10 text-amber-700 dark:text-amber-300',
    izin: 'bg-sky-500/10 text-sky-700 dark:text-sky-300',
    sakit: 'bg-sky-500/10 text-sky-700 dark:text-sky-300',
    alpa: 'bg-red-500/10 text-red-600 dark:text-red-400',
    belum_absen: 'bg-surface-soft text-mute-soft',
    pending: 'bg-amber-500/10 text-amber-700 dark:text-amber-300',
    approved: 'bg-green-500/10 text-green-700 dark:text-green-400',
    rejected: 'bg-red-500/10 text-red-600 dark:text-red-400',
    revisi: 'bg-red-500/10 text-red-600 dark:text-red-400',
    draft: 'bg-surface-soft text-mute-soft',
    dikirim: 'bg-amber-500/10 text-amber-700 dark:text-amber-300',
    disetujui: 'bg-green-500/10 text-green-700 dark:text-green-400',
    perlu_revisi: 'bg-red-500/10 text-red-600 dark:text-red-400',
};

const STATUS_LABEL = {
    hadir: 'Hadir',
    terlambat: 'Terlambat',
    izin: 'Izin',
    sakit: 'Sakit',
    alpa: 'Alpa',
    belum_absen: 'Belum Absen',
    pending: 'Pending',
    approved: 'Disetujui',
    rejected: 'Ditolak',
    revisi: 'Perlu Revisi',
    draft: 'Draf',
    dikirim: 'Menunggu pemeriksaan',
    disetujui: 'Disetujui',
    perlu_revisi: 'Perlu revisi',
};

export const ROLE_LABEL = {
    super_admin: 'Super Admin',
    admin: 'Admin',
    staff_ahli: 'Staff Ahli',
    staff_muda: 'Staff Muda',
    admin_utama: 'Super Admin',
    pimred: 'Admin',
    redaktur: 'Admin',
    koordinator: 'Staff Ahli',
    crew: 'Staff Muda',
    anggota: 'Staff Muda',
};

export const ROLE_HOME = {
    super_admin: '/superadmin',
    admin_utama: '/superadmin',
    admin: '/admin',
    pimred: '/admin',
    redaktur: '/admin',
    staff_ahli: '/staff-ahli',
    koordinator: '/staff-ahli',
    staff_muda: '/staff-muda',
    crew: '/staff-muda',
    anggota: '/staff-muda',
};

export function homeForRole(role) {
    return ROLE_HOME[role] || '/staff-muda';
}

export function StatusBadge({ status }) {
    const key = STATUS_STYLE[status] ? status : 'belum_absen';
    return (
        <span className={`inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold ${STATUS_STYLE[key]}`}>
            <span className="h-1.5 w-1.5 rounded-full bg-current opacity-70" aria-hidden="true" />
            {STATUS_LABEL[key]}
        </span>
    );
}

export function Card({ className = '', children }) {
    return (
        <div className={`rounded-2xl bg-surface p-4 shadow-sm ring-1 ring-line ${className}`}>
            {children}
        </div>
    );
}

export function Section({ title, action, children, className = '' }) {
    return (
        <section className={className}>
            {(title || action) && (
                <div className="mb-2 flex items-center justify-between gap-2 px-1">
                    {title && (
                        <h2 className="text-[12px] font-bold uppercase tracking-[0.16em] text-mute-faint">
                            {title}
                        </h2>
                    )}
                    {action}
                </div>
            )}
            <div className="space-y-2">{children}</div>
        </section>
    );
}

export function Empty({ icon: Icon, title, children, action }) {
    return (
        <div className="rounded-2xl bg-surface p-6 text-center ring-1 ring-line">
            {Icon && (
                <div className="mx-auto mb-3 flex h-11 w-11 items-center justify-center rounded-2xl bg-brand/[0.06] text-brand-text dark:bg-brand-2/10">
                    <Icon size={20} strokeWidth={1.9} />
                </div>
            )}
            {title && <p className="text-[15px] font-semibold text-body">{title}</p>}
            <div className={`text-[14px] leading-relaxed text-mute-soft ${title ? 'mt-1' : ''}`}>{children}</div>
            {action && <div className="mt-3">{action}</div>}
        </div>
    );
}

export function ErrorState({ children, onRetry }) {
    return (
        <Card className="border border-red-100 bg-red-50/60 dark:border-red-500/25 dark:bg-red-500/10">
            <div className="flex items-start gap-3">
                <div className="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-red-100 text-red-600 dark:bg-red-500/15 dark:text-red-400">
                    <AlertTriangle size={18} />
                </div>
                <div className="min-w-0 flex-1">
                    <p className="text-[14px] font-semibold text-red-800 dark:text-red-200">Gagal memuat data</p>
                    <p className="mt-0.5 text-[13px] leading-relaxed text-red-700/80 dark:text-red-200/80">{children}</p>
                    {onRetry && (
                        <button type="button" onClick={onRetry} className="mt-2 inline-flex items-center gap-1.5 text-[13px] font-semibold text-red-700 underline-offset-2 hover:underline dark:text-red-300">
                            <RefreshCw size={14} /> Coba lagi
                        </button>
                    )}
                </div>
            </div>
        </Card>
    );
}

export function Skeleton({ className = '' }) {
    return <div aria-hidden="true" className={`animate-pulse rounded-xl bg-surface-soft ${className}`} />;
}

export function PageHeader({ eyebrow, title, description, action }) {
    return (
        <header className="flex flex-wrap items-end justify-between gap-3">
            <div className="min-w-0">
                {eyebrow && (
                    <p className="text-[11px] font-bold uppercase tracking-[0.18em] text-mute-faint">{eyebrow}</p>
                )}
                <h1 className="mt-1 text-[26px] font-bold tracking-tight text-ink md:text-[30px]">{title}</h1>
                {description && (
                    <p className="mt-1 max-w-2xl text-[14px] leading-relaxed text-mute-soft">{description}</p>
                )}
            </div>
            {action && <div className="shrink-0">{action}</div>}
        </header>
    );
}

export function Avatar({ user, size = 'md', className = '' }) {
    const sizes = {
        sm: 'h-9 w-9 text-[12px]',
        md: 'h-10 w-10 text-[13px]',
        lg: 'h-16 w-16 text-[20px]',
    };
    const src = user?.foto ? (user.foto.startsWith('http') ? user.foto : `/storage/${user.foto}`) : null;
    const initial = user?.name?.trim()?.[0]?.toUpperCase() || '?';

    if (src) {
        return <img src={src} alt={user?.name ? `Foto ${user.name}` : 'Foto profil'} className={`shrink-0 rounded-full object-cover ${sizes[size]} ${className}`} />;
    }

    return (
        <span
            aria-hidden="true"
            className={`flex shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-brand to-brand-2 font-bold text-white ${sizes[size]} ${className}`}
        >
            {initial}
        </span>
    );
}

export function Segmented({ value, onChange, options, label }) {
    return (
        <div role="radiogroup" aria-label={label} className="flex rounded-xl bg-surface-soft p-1">
            {options.map((o) => (
                <button
                    key={o.value}
                    type="button"
                    role="radio"
                    aria-checked={value === o.value}
                    onClick={() => onChange(o.value)}
                    className={`min-h-11 flex-1 rounded-lg px-3 py-2 text-[13px] font-semibold transition sm:text-[14px] ${
                        value === o.value
                            ? 'bg-surface text-brand-text shadow-sm ring-1 ring-line dark:bg-white/[0.12] dark:text-white dark:ring-white/10'
                            : 'text-mute-soft hover:text-body'
                    }`}
                >
                    {o.label}
                </button>
            ))}
        </div>
    );
}

export function Field({ label, children, hint, as: Tag = 'label' }) {
    return (
        <Tag className="block">
            <span className="mb-1.5 block px-0.5 text-[13px] font-medium text-mute-soft">{label}</span>
            {children}
            {hint && <span className="mt-1 block px-0.5 text-[12px] leading-relaxed text-mute-faint">{hint}</span>}
        </Tag>
    );
}

export function FileField({ label, hint, accept, name, onChange, fileName, required = false, capture }) {
    const id = useId();

    return (
        <Field label={label} as="div">
            <label
                htmlFor={id}
                className="flex min-h-12 cursor-pointer items-center justify-center gap-2 rounded-xl border border-dashed border-line-strong bg-surface-soft px-4 text-[14px] font-medium text-mute transition hover:bg-line focus-within:ring-2 focus-within:ring-brand/20 dark:focus-within:ring-brand-2/25"
            >
                <Paperclip size={16} className="shrink-0" />
                <span className="truncate">{fileName || 'Pilih berkas'}</span>
                <input
                    id={id}
                    name={name}
                    type="file"
                    accept={accept}
                    capture={capture}
                    required={required}
                    onChange={onChange}
                    className="sr-only"
                />
            </label>
            {hint && <p className="mt-1 px-0.5 text-[12px] leading-relaxed text-mute-faint">{hint}</p>}
        </Field>
    );
}

export function FormMessage({ type = 'error', children }) {
    if (!children) return null;
    const cls = type === 'success'
        ? 'bg-green-500/10 text-green-700 dark:text-green-400'
        : 'bg-red-500/10 text-red-600 dark:text-red-400';
    return (
        <div role="alert" className={`rounded-xl px-3.5 py-2.5 text-[14px] leading-relaxed ${cls}`}>
            {children}
        </div>
    );
}

export function todayWib() {
    return new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Jakarta' }).format(new Date());
}

export function sapaan() {
    const jam = Number(
        new Intl.DateTimeFormat('en-GB', { hour: 'numeric', hourCycle: 'h23', timeZone: 'Asia/Jakarta' }).format(new Date()),
    );

    if (jam < 11) return 'Selamat pagi';
    if (jam < 15) return 'Selamat siang';
    if (jam < 18) return 'Selamat sore';
    return 'Selamat malam';
}

export function formatDate(iso) {
    if (!iso) return '-';
    const d = /^\d{4}-\d{2}-\d{2}$/.test(iso) ? new Date(`${iso}T00:00:00`) : new Date(iso);
    return d.toLocaleDateString('id-ID', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' });
}

export function formatTime(iso) {
    if (!iso) return '-';
    return new Date(iso).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', timeZone: 'Asia/Jakarta' });
}

export function formatDateTime(iso) {
    if (!iso) return '-';
    const d = new Date(iso);
    return d.toLocaleString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        timeZone: 'Asia/Jakarta',
    });
}
