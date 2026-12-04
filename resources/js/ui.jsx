import React, { cloneElement, isValidElement, useId } from 'react';
import { AlertTriangle, Paperclip, RefreshCw } from 'lucide-react';

const BUTTON_BASE =
    'inline-flex select-none items-center justify-center gap-2 font-semibold transition duration-200 ease-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus focus-visible:ring-offset-2 focus-visible:ring-offset-page active:scale-[0.985] disabled:cursor-not-allowed disabled:opacity-50';

const BUTTON_VARIANTS = {
    primary: 'bg-brand text-white shadow-sm shadow-brand/20 hover:bg-brand-hover',
    secondary: 'border border-line-strong bg-surface text-body hover:bg-surface-soft',
    ghost: 'text-mute-soft hover:bg-surface-soft hover:text-strong',
    soft: 'bg-brand/[0.09] text-brand-text hover:bg-brand/[0.14] dark:bg-brand-2/15 dark:text-brand-2 dark:hover:bg-brand-2/20',
    danger: 'border border-red-200 bg-surface text-red-600 hover:bg-red-50 dark:border-red-500/25 dark:text-red-400 dark:hover:bg-red-500/10',
    dangerSolid: 'bg-red-600 text-white hover:bg-red-700',
};

const BUTTON_SIZES = {
    sm: 'min-h-10 rounded-xl px-3 text-[13px]',
    md: 'min-h-11 rounded-xl px-4 text-[14px]',
    lg: 'min-h-12 rounded-xl px-5 text-[15px]',
};

export function buttonClass({ variant = 'primary', size = 'md', full = false, className = '' } = {}) {
    return [BUTTON_BASE, BUTTON_VARIANTS[variant], BUTTON_SIZES[size], full ? 'w-full' : '', className]
        .filter(Boolean)
        .join(' ');
}

export function Button({ as: Tag = 'button', variant = 'primary', size = 'md', full = false, className = '', children, ...props }) {
    const isButton = Tag === 'button';
    const { type = 'button', ...rest } = props;

    return (
        <Tag className={buttonClass({ variant, size, full, className })} {...(isButton ? { type } : {})} {...rest}>
            {children}
        </Tag>
    );
}

export const inputCls =
    'w-full rounded-xl border border-line-strong bg-surface px-3.5 py-2.5 text-[15px] text-ink outline-none transition placeholder:text-mute-faint focus:border-brand focus:ring-2 focus:ring-focus/30 dark:focus:border-brand-2 dark:focus:ring-focus/30';

const STATUS_STYLE = {
    hadir: 'bg-green-500/10 text-green-800 dark:text-green-400',
    terlambat: 'bg-amber-500/10 text-amber-800 dark:text-amber-300',
    izin: 'bg-sky-500/10 text-sky-800 dark:text-sky-300',
    sakit: 'bg-sky-500/10 text-sky-800 dark:text-sky-300',
    alpa: 'bg-red-500/10 text-red-700 dark:text-red-400',
    belum_absen: 'bg-surface-soft text-mute-soft',
    pending: 'bg-amber-500/10 text-amber-800 dark:text-amber-300',
    approved: 'bg-green-500/10 text-green-800 dark:text-green-400',
    rejected: 'bg-red-500/10 text-red-700 dark:text-red-400',
    revisi: 'bg-red-500/10 text-red-700 dark:text-red-400',
    draft: 'bg-surface-soft text-mute-soft',
    dikirim: 'bg-amber-500/10 text-amber-800 dark:text-amber-300',
    disetujui: 'bg-green-500/10 text-green-800 dark:text-green-400',
    perlu_revisi: 'bg-red-500/10 text-red-700 dark:text-red-400',
    perlu_logbook: 'bg-amber-500/10 text-amber-800 dark:text-amber-300',
    selesai: 'bg-green-500/10 text-green-800 dark:text-green-400',
};

const STATUS_LABEL = {
    hadir: 'Hadir',
    terlambat: 'Terlambat',
    izin: 'Izin',
    sakit: 'Sakit',
    alpa: 'Alfa',
    belum_absen: 'Belum absen',
    pending: 'Menunggu',
    approved: 'Disetujui',
    rejected: 'Ditolak',
    revisi: 'Perlu revisi',
    draft: 'Draf',
    dikirim: 'Menunggu pemeriksaan',
    disetujui: 'Disetujui',
    perlu_revisi: 'Perlu revisi',
    perlu_logbook: 'Perlu logbook',
    selesai: 'Selesai',
};

export const ROLE_LABEL = {
    super_admin: 'Admin Utama',
    admin_utama: 'Admin Utama',
    admin: 'Admin',
    pimred: 'Pimred',
    redaktur: 'Redaktur',
    staff_ahli: 'Koordinator',
    koordinator: 'Koordinator',
    staff_muda: 'Crew',
    crew: 'Crew',
    anggota: 'Crew',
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

const CREW_ROLES = ['staff_muda', 'crew', 'anggota'];

export function isCrewRole(role) {
    return CREW_ROLES.includes(role);
}

export function homeForRole(role) {
    return ROLE_HOME[role] || '/staff-muda';
}

export function isCrewHome(path) {
    return Boolean(path) && (path === '/staff-muda' || path.startsWith('/staff-muda/'));
}

function humanizeStatus(status) {
    return String(status || 'belum_absen').replace(/_/g, ' ');
}

export function StatusBadge({ status }) {
    const key = status && STATUS_STYLE[status] ? status : null;
    const label = key ? STATUS_LABEL[key] : humanizeStatus(status);
    const style = key ? STATUS_STYLE[key] : STATUS_STYLE.belum_absen;

    return (
        <span className={`inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold capitalize ${style}`}>
            <span className="h-1.5 w-1.5 rounded-full bg-current opacity-70" aria-hidden="true" />
            {label}
        </span>
    );
}

export function Spinner({ className = '' }) {
    return (
        <span role="status" aria-label="Memuat" className={`inline-block h-6 w-6 animate-spin rounded-full border-2 border-line-strong border-t-brand dark:border-t-brand-2 ${className}`} />
    );
}

export function PageFallback() {
    return (
        <div className="space-y-4" role="status" aria-live="polite">
            <span className="sr-only">Memuat halaman…</span>
            <Skeleton className="h-8 w-40" />
            <Skeleton className="h-24 w-full rounded-2xl" />
            <Skeleton className="h-24 w-full rounded-2xl" />
        </div>
    );
}

export function Card({ className = '', children }) {
    return (
        <div className={`rounded-2xl bg-surface p-4 shadow-card ring-1 ring-line ${className}`}>
            {children}
        </div>
    );
}

export function List({ children, className = '' }) {
    return (
        <div className={`divide-y divide-line overflow-hidden rounded-2xl bg-surface shadow-card ring-1 ring-line ${className}`}>
            {children}
        </div>
    );
}

export function ListRow({ children, className = '', as: Tag = 'div', ...props }) {
    return (
        <Tag className={`flex items-start gap-3 px-4 py-3.5 ${className}`} {...props}>
            {children}
        </Tag>
    );
}

export function Section({ title, action, children, className = '' }) {
    return (
        <section className={className}>
            {(title || action) && (
                <div className="mb-2.5 flex items-center justify-between gap-2 px-1">
                    {title && (
                        <h2 className="text-[13px] font-semibold tracking-[-0.01em] text-mute">
                            {title}
                        </h2>
                    )}
                    {action}
                </div>
            )}
            <div className="space-y-2.5">{children}</div>
        </section>
    );
}

export function Empty({ icon: Icon, title, children, action }) {
    return (
        <div className="rounded-2xl bg-surface p-7 text-center shadow-card ring-1 ring-line">
            {Icon && (
                <div className="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-xl bg-surface-soft text-mute-soft">
                    <Icon size={21} strokeWidth={1.8} />
                </div>
            )}
            {title && <p className="text-[15px] font-semibold text-strong">{title}</p>}
            <div className={`mx-auto max-w-sm text-sm leading-relaxed text-mute-soft ${title ? 'mt-1' : ''}`}>{children}</div>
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
                    <p className="text-sm font-semibold text-red-800 dark:text-red-200">Gagal memuat data</p>
                    <p className="mt-0.5 text-[13px] leading-relaxed text-red-700/90 dark:text-red-200/85">{children}</p>
                    {onRetry && (
                        <button type="button" onClick={onRetry} className="mt-2 inline-flex min-h-10 items-center gap-1.5 text-[13px] font-semibold text-red-700 underline-offset-2 hover:underline dark:text-red-300">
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
                    <p className="text-[11px] font-semibold uppercase tracking-[0.14em] text-mute-faint">{eyebrow}</p>
                )}
                <h1 className="mt-1 text-3xl font-semibold leading-[1.08] tracking-[-0.03em] text-ink">{title}</h1>
                {description && (
                    <p className="mt-1.5 max-w-2xl text-sm leading-relaxed text-mute-soft">{description}</p>
                )}
            </div>
            {action && <div className="shrink-0">{action}</div>}
        </header>
    );
}

export function Avatar({ user, size = 'md', className = '' }) {
    const sizes = {
        sm: 'h-9 w-9 text-xs',
        md: 'h-10 w-10 text-[13px]',
        lg: 'h-16 w-16 text-xl',
    };
    const src = user?.foto ? (user.foto.startsWith('http') ? user.foto : `/storage/${user.foto}`) : null;
    const initial = user?.name?.trim()?.[0]?.toUpperCase() || '?';

    if (src) {
        return <img src={src} alt={user?.name ? `Foto ${user.name}` : 'Foto profil'} className={`shrink-0 rounded-full object-cover ${sizes[size]} ${className}`} />;
    }

    return (
        <span
            aria-hidden="true"
            className={`flex shrink-0 items-center justify-center rounded-full bg-brand font-semibold text-white ${sizes[size]} ${className}`}
        >
            {initial}
        </span>
    );
}

export function Segmented({ value, onChange, options, label }) {
    const name = useId();

    return (
        <div role="radiogroup" aria-label={label} className="grid auto-cols-fr grid-flow-col gap-1 rounded-xl bg-surface-soft p-1">
            {options.map((o) => {
                const checked = value === o.value;

                return (
                    <label
                        key={o.value}
                        className={`relative flex min-h-11 cursor-pointer select-none items-center justify-center rounded-lg px-3 text-[13px] font-semibold transition duration-200 ease-soft focus-within:ring-2 focus-within:ring-focus focus-within:ring-offset-2 focus-within:ring-offset-page ${
                            checked
                                ? 'bg-surface text-ink shadow-sm ring-1 ring-line dark:bg-white/[0.12] dark:text-white dark:ring-white/10'
                                : 'text-mute-soft hover:text-body'
                        }`}
                    >
                        <input
                            type="radio"
                            name={name}
                            value={o.value}
                            checked={checked}
                            onChange={() => onChange(o.value)}
                            className="sr-only"
                        />
                        <span>{o.label}</span>
                    </label>
                );
            })}
        </div>
    );
}

export function Field({ label, children, hint, error, as: Tag = 'label', ...props }) {
    const descId = useId();
    const hasDescription = Boolean(hint || error);
    let control = children;

    if (hasDescription && isValidElement(children) && !Array.isArray(children)) {
        const childProps = children.props || {};
        control = cloneElement(children, {
            'aria-describedby': [childProps['aria-describedby'], descId].filter(Boolean).join(' '),
            ...(error ? { 'aria-invalid': childProps['aria-invalid'] ?? true } : {}),
        });
    }

    return (
        <Tag className="block" {...props}>
            <span className="mb-1.5 block px-0.5 text-[13px] font-medium text-mute-soft">{label}</span>
            {control}
            {hasDescription && (
                <span
                    id={descId}
                    className={`mt-1 block px-0.5 text-xs leading-relaxed ${error ? 'text-red-600 dark:text-red-400' : 'text-mute-faint'}`}
                >
                    {error || hint}
                </span>
            )}
        </Tag>
    );
}

export function FileField({ label, hint, accept, name, onChange, fileName, required = false, capture }) {
    const id = useId();
    const hintId = `${id}-hint`;

    return (
        <Field label={label} as="div">
            <label
                htmlFor={id}
                className="flex min-h-12 cursor-pointer items-center justify-center gap-2 rounded-xl border border-dashed border-line-strong bg-surface-soft px-4 text-sm font-medium text-mute transition hover:bg-line focus-within:ring-2 focus-within:ring-focus focus-within:ring-offset-2 focus-within:ring-offset-page"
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
                    aria-describedby={hint ? hintId : undefined}
                    className="sr-only"
                />
            </label>
            {hint && <p id={hintId} className="mt-1 px-0.5 text-xs leading-relaxed text-mute-faint">{hint}</p>}
        </Field>
    );
}

export function FormMessage({ type = 'error', children }) {
    if (!children) return null;
    const cls = type === 'success'
        ? 'bg-green-500/10 text-green-800 dark:text-green-400'
        : 'bg-red-500/10 text-red-700 dark:text-red-400';

    return (
        <div role={type === 'success' ? 'status' : 'alert'} className={`rounded-xl px-3.5 py-2.5 text-sm leading-relaxed ${cls}`}>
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
