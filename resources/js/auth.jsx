import React, { createContext, useContext, useEffect, useState } from 'react';
import { api, ensureCsrf } from './api';

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
    const [user, setUser] = useState(null);
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        api('/auth/me', { redirectOn401: false })
            .then((d) => setUser(d.user))
            .catch(() => {})
            .finally(() => setLoading(false));
    }, []);

    async function loginWithPassword(email, password) {
        await ensureCsrf();
        const d = await api('/auth/login', { method: 'POST', body: { email, password } });
        setUser(d.user);
        return d;
    }

    async function refreshUser() {
        const d = await api('/auth/me', { redirectOn401: false });
        setUser(d.user);
        return d.user;
    }

    async function logout() {
        try {
            await api('/auth/logout', { method: 'POST' });
        } catch {
            /* abaikan */
        }
        try {
            sessionStorage.clear();
        } catch {
            /* abaikan */
        }
        setUser(null);
    }

    return (
        <AuthContext.Provider value={{ user, setUser, loading, loginWithPassword, refreshUser, logout }}>
            {children}
        </AuthContext.Provider>
    );
}

export function useAuth() {
    return useContext(AuthContext);
}
