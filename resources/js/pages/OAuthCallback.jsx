import React, { useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import { api } from '../api';
import { homeForRole } from '../ui.jsx';

export default function OAuthCallback() {
    const navigate = useNavigate();

    useEffect(() => {
        api('/auth/me', { redirectOn401: false })
            .then((d) => navigate(homeForRole(d.user?.role), { replace: true }))
            .catch(() => navigate('/login?error=google', { replace: true }));
    }, []);

    return (
        <div className="flex min-h-screen flex-col items-center justify-center gap-3 bg-page">
            <div className="h-6 w-6 animate-spin rounded-full border-2 border-mute-ghost border-t-amber-500" />
            <p className="text-[13px] text-mute-soft">Menyelesaikan login…</p>
        </div>
    );
}
