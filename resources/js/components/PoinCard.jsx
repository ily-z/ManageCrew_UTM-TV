import React from 'react';
import { Link } from 'react-router-dom';
import { ChevronRight, Star, Trophy } from 'lucide-react';
import { Button } from '../ui.jsx';

export default function PoinCard({ poin, memuat = false, detailed = false, subtle = false, error = '', onRetry, className = '' }) {
    const saldo = poin ? poin.saldo : null;
    const rincian = poin?.rincian || [];
    const peringkat = poin?.peringkat;

    if (subtle) {
        return (
            <div className={`rounded-2xl bg-surface p-4 shadow-card ring-1 ring-line ${className}`}>
                <div className="flex items-center justify-between gap-3">
                    <div className="flex min-w-0 items-center gap-3">
                        <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-500/10 text-amber-700 dark:text-amber-300">
                            <Star size={17} strokeWidth={2.1} />
                        </span>
                        <div className="min-w-0">
                            <div className="text-[11px] font-semibold uppercase tracking-[0.12em] text-mute-faint">Poin</div>
                            <div className="flex items-baseline gap-1.5">
                                <span className="text-2xl font-semibold leading-none tracking-[-0.04em] text-ink tabular-nums">
                                    {saldo ?? '—'}
                                </span>
                                <span className="text-xs font-medium text-mute-soft">poin</span>
                                {peringkat?.jumlah_crew ? (
                                    <span className="ml-1 inline-flex items-center gap-1 text-xs text-mute-soft">
                                        <Trophy size={12} className="text-amber-600 dark:text-amber-300" />
                                        #{peringkat.peringkat || '-'} dari {peringkat.jumlah_crew}
                                    </span>
                                ) : null}
                            </div>
                        </div>
                    </div>

                    <Button as={Link} to="/staff-muda/nilai" variant="soft" size="sm" className="shrink-0">
                        Rincian <ChevronRight size={14} />
                    </Button>
                </div>

                {error && (
                    <div className="mt-2 flex items-center justify-between gap-2 border-t border-line pt-2 text-xs text-mute-soft">
                        <span>{error}</span>
                        {onRetry && (
                            <button type="button" onClick={onRetry} className="font-semibold text-brand-text hover:underline dark:text-brand-2">
                                Coba lagi
                            </button>
                        )}
                    </div>
                )}

                {!error && rincian.length > 0 && (
                    <div className="mt-2.5 flex flex-wrap gap-1.5">
                        {rincian.map((r) => (
                            <span key={r.sumber} className="rounded-full bg-surface-soft px-2.5 py-1 text-[11px] font-semibold text-mute-soft">
                                {r.label} <span className="text-ink">+{r.total}</span>
                            </span>
                        ))}
                    </div>
                )}
            </div>
        );
    }

    return (
        <div className={`relative overflow-hidden rounded-2xl bg-surface shadow-card ring-1 ring-line ${className}`}>
            <div className="absolute inset-x-0 top-0 h-1 bg-amber-400" aria-hidden="true" />

            <div className="p-5">
                <div className="flex items-start justify-between gap-3">
                    <div className="flex items-center gap-2.5">
                        <span className="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-500/10 text-amber-700 dark:text-amber-300">
                            <Star size={17} strokeWidth={2.1} />
                        </span>
                        <div>
                            <div className="text-[11px] font-semibold uppercase tracking-[0.12em] text-mute-faint">Poin</div>
                            <div className="text-xs font-medium text-mute-soft">{poin?.periode?.label || 'Periode ini'}</div>
                        </div>
                    </div>

                    {!detailed && (
                        <Button as={Link} to="/staff-muda/nilai" variant="soft" size="sm" className="shrink-0">
                            Rincian <ChevronRight size={14} />
                        </Button>
                    )}
                </div>

                <div className="mt-4 flex items-end justify-between gap-3">
                    <div className="min-w-0">
                        <div className="flex items-baseline gap-1.5">
                            <span className="text-4xl font-semibold leading-none tracking-[-0.05em] text-ink tabular-nums">
                                {saldo ?? '—'}
                            </span>
                            <span className="text-[13px] font-medium text-mute-soft">poin</span>
                        </div>
                        <div className="mt-1.5 flex items-center gap-1.5 text-xs text-mute-soft">
                            <Trophy size={13} className="text-amber-600 dark:text-amber-300" />
                            {peringkat?.jumlah_crew
                                ? `Peringkat ${peringkat.peringkat || '-'} dari ${peringkat.jumlah_crew} crew`
                                : memuat ? 'Memuat peringkat…' : 'Peringkat belum tersedia'}
                        </div>
                    </div>

                    {detailed && poin?.periode?.dari && (
                        <div className="shrink-0 text-right text-[11px] leading-relaxed text-mute-faint">
                            <div>{poin.periode.dari}</div>
                            <div>— {poin.periode.sampai}</div>
                        </div>
                    )}
                </div>

                {rincian.length > 0 && (
                    detailed ? (
                        <div className="mt-4 grid gap-1.5 sm:grid-cols-2">
                            {rincian.map((r) => (
                                <div key={r.sumber} className="flex items-center justify-between rounded-xl bg-surface-soft px-3 py-2 text-[13px]">
                                    <span className="text-mute-soft">
                                        {r.label}
                                        {r.jumlah ? <span className="text-mute-faint"> ({r.jumlah}×)</span> : null}
                                    </span>
                                    <span className="font-semibold text-ink tabular-nums">+{r.total}</span>
                                </div>
                            ))}
                        </div>
                    ) : (
                        <div className="mt-4 flex flex-wrap gap-1.5">
                            {rincian.map((r) => (
                                <span key={r.sumber} className="rounded-full bg-surface-soft px-2.5 py-1 text-[11px] font-semibold text-mute-soft">
                                    {r.label} <span className="text-ink">+{r.total}</span>
                                </span>
                            ))}
                        </div>
                    )
                )}
            </div>
        </div>
    );
}
