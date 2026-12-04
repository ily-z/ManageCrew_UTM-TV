import React, { useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import { api } from '../api';
import { Spinner, homeForRole, isCrewHome } from '../ui.jsx';

export default function OAuthCallback() {
    const navigate = useNavigate();

    useEffect(() => {
        api('/auth/me', { redirectOn401: false })
            .then((d) => {
                const tujuan = homeForRole(d.user?.role);

                if (isCrewHome(tujuan)) {
                    navigate(tujuan, { replace: true });
                } else {
                    window.location.replace(tujuan);
                }
            })
            .catch(() => navigate('/login?error=google', { replace: true }));
    }, []);

    return (
        <div className="flex min-h-dvh flex-col items-center justify-center gap-3 bg-page">
            <Spinner />
            <p className="text-[13px] text-mute-soft">Menyelesaikan login…</p>
        </div>
    );
}
