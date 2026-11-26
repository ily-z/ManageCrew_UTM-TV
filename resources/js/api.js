function xsrfToken() {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : null;
}

export async function ensureCsrf() {
    await fetch('/sanctum/csrf-cookie', {
        credentials: 'include',
        headers: { Accept: 'application/json' },
    });
}

export async function api(path, { method = 'GET', body, isForm = false, redirectOn401 = true } = {}) {
    const headers = { Accept: 'application/json' };
    const verb = method.toUpperCase();
    if (body && !isForm) headers['Content-Type'] = 'application/json';

    async function send() {
        if (!['GET', 'HEAD', 'OPTIONS'].includes(verb)) {
            const token = xsrfToken();
            if (token) headers['X-XSRF-TOKEN'] = token;
        }

        return fetch(`/api${path}`, {
            method,
            headers,
            credentials: 'include',
            body: body ? (isForm ? body : JSON.stringify(body)) : undefined,
        });
    }

    let res = await send();

    if (res.status === 419) {
        await ensureCsrf();
        res = await send();
    }

    if (res.status === 401) {
        if (redirectOn401 && !window.location.pathname.startsWith('/login')) {
            window.location.href = '/login';
        }
        throw new Error('Sesi berakhir. Silakan login ulang.');
    }

    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
        const message =
            data.message ||
            Object.values(data.errors || {}).flat().join(', ') ||
            'Terjadi kesalahan.';
        const err = new Error(message);
        err.status = res.status;
        err.errors = data.errors;
        throw err;
    }
    return data;
}
