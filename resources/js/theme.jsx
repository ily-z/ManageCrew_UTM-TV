import React, { createContext, useCallback, useContext, useEffect, useState } from 'react';
import { Moon, Sun } from 'lucide-react';

const ThemeContext = createContext(null);
const STORAGE_KEY = 'utmtv-theme';

function systemTheme() {
    if (typeof window === 'undefined' || !window.matchMedia) return 'light';
    return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
}

function storedTheme() {
    if (typeof window === 'undefined') return null;
    try {
        const value = localStorage.getItem(STORAGE_KEY);
        return value === 'dark' || value === 'light' ? value : null;
    } catch {
        return null;
    }
}

function applyTheme(theme) {
    const root = document.documentElement;
    root.classList.toggle('dark', theme === 'dark');
    root.dataset.theme = theme;
    root.style.colorScheme = theme;
}

export function ThemeProvider({ children }) {
    const [theme, setThemeState] = useState(() => storedTheme() || systemTheme());

    useEffect(() => {
        applyTheme(theme);
    }, [theme]);

    useEffect(() => {
        if (typeof window === 'undefined' || !window.matchMedia) return undefined;

        const media = window.matchMedia('(prefers-color-scheme: dark)');
        const handler = (event) => {
            if (!storedTheme()) setThemeState(event.matches ? 'dark' : 'light');
        };

        media.addEventListener?.('change', handler);
        return () => media.removeEventListener?.('change', handler);
    }, []);

    const setTheme = useCallback((next) => {
        try {
            localStorage.setItem(STORAGE_KEY, next);
        } catch {}
        setThemeState(next);
    }, []);

    const toggle = useCallback(() => {
        setTheme(theme === 'dark' ? 'light' : 'dark');
    }, [theme, setTheme]);

    return (
        <ThemeContext.Provider value={{ theme, setTheme, toggle }}>
            {children}
        </ThemeContext.Provider>
    );
}

export function useTheme() {
    return useContext(ThemeContext);
}

export function ThemeToggle({ withLabel = false, className = '' }) {
    const { theme, toggle } = useTheme();
    const isDark = theme === 'dark';
    const Icon = isDark ? Sun : Moon;
    const label = isDark ? 'Mode terang' : 'Mode gelap';

    return (
        <button
            type="button"
            onClick={toggle}
            aria-label={label}
            title={label}
            className={`inline-flex min-h-11 items-center gap-2 rounded-xl text-[13px] font-medium text-mute-soft transition hover:bg-surface-soft hover:text-strong focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus focus-visible:ring-offset-2 focus-visible:ring-offset-page ${
                withLabel ? 'w-full px-3' : 'w-11 justify-center px-0'
            } ${className}`}
        >
            <Icon size={17} strokeWidth={1.9} aria-hidden="true" />
            {withLabel && <span>{label}</span>}
        </button>
    );
}
