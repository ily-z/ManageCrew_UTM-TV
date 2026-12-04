<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
    <meta name="theme-color" media="(prefers-color-scheme: light)" content="#f5f5f7" />
    <meta name="theme-color" media="(prefers-color-scheme: dark)" content="#0b0e24" />
    <meta name="color-scheme" content="light dark" />
    <meta
      name="description"
      content="Portal crew UTM TV untuk absensi piket, logbook, dan poin redaksi."
    />
    <title>UTM TV — Portal Crew</title>
    <script>
      (function () {
        var dark = window.matchMedia("(prefers-color-scheme: dark)").matches;
        try {
          var stored = localStorage.getItem("utmtv-theme");
          if (stored) dark = stored === "dark";
        } catch (error) {}
        document.documentElement.setAttribute("data-theme", dark ? "dark" : "light");
        document.documentElement.style.colorScheme = dark ? "dark" : "light";
      })();
    </script>
    <link rel="icon" href="/img/logo-utmtv.png" />
    <link rel="apple-touch-icon" href="/img/logo-utmtv.png" />
    <style>
      :root {
        --bg: #f5f5f7;
        --surface: #ffffff;
        --surface-soft: rgba(15, 19, 48, 0.045);
        --ink: #0f1330;
        --body: #334155;
        --mute: #52607a;
        --mute-faint: #5c6880;
        --line: rgba(15, 19, 48, 0.09);
        --line-strong: rgba(15, 19, 48, 0.16);
        --brand: #283593;
        --brand-hover: #1f2a78;
        --brand-2: #0077c8;
        --accent: #ffd400;
        --focus: #0b5cab;
        --shadow: 0 1px 2px rgba(15, 19, 48, 0.04), 0 18px 44px -26px rgba(15, 19, 48, 0.35);
        color-scheme: light;
      }

      :root[data-theme="dark"] {
        --bg: #0b0e24;
        --surface: #141836;
        --surface-soft: rgba(255, 255, 255, 0.05);
        --ink: #f2f4ff;
        --body: #d5dbec;
        --mute: #a7b3cd;
        --mute-faint: #93a0bd;
        --line: rgba(255, 255, 255, 0.09);
        --line-strong: rgba(255, 255, 255, 0.16);
        --brand: #3a4bb8;
        --brand-hover: #4a5ccc;
        --brand-2: #6cb6ff;
        --focus: #7cb8ff;
        --shadow: 0 1px 2px rgba(0, 0, 0, 0.32), 0 24px 64px -28px rgba(0, 0, 0, 0.8);
        color-scheme: dark;
      }

      * {
        box-sizing: border-box;
      }

      html {
        scroll-behavior: smooth;
      }

      body {
        margin: 0;
        min-height: 100vh;
        background: var(--bg);
        color: var(--body);
        font:
          16px/1.6 -apple-system,
          BlinkMacSystemFont,
          "Segoe UI",
          system-ui,
          sans-serif;
        -webkit-font-smoothing: antialiased;
        padding-top: env(safe-area-inset-top, 0px);
        padding-bottom: env(safe-area-inset-bottom, 0px);
      }

      a {
        color: inherit;
        font: inherit;
        text-decoration: none;
      }

      :focus-visible {
        outline: 2px solid var(--focus);
        outline-offset: 2px;
        border-radius: 10px;
      }

      h1,
      h2,
      h3 {
        margin: 0;
        color: var(--ink);
        letter-spacing: -0.03em;
        line-height: 1.1;
        text-wrap: balance;
      }

      p {
        margin: 0;
        text-wrap: pretty;
      }

      .shell {
        width: min(1120px, 100% - 40px);
        margin-inline: auto;
      }

      .site-header {
        position: sticky;
        top: 0;
        z-index: 30;
        border-bottom: 1px solid var(--line);
        background: color-mix(in srgb, var(--bg) 86%, transparent);
        backdrop-filter: blur(18px);
      }

      .site-header .shell {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        min-height: 68px;
      }

      .brand {
        display: inline-flex;
        align-items: center;
        gap: 12px;
        min-height: 44px;
      }

      .brand img {
        display: block;
        width: 36px;
        height: 36px;
        object-fit: contain;
        border-radius: 10px;
        background: #fff;
        padding: 4px;
        box-shadow: 0 0 0 1px var(--line);
      }

      .brand strong {
        display: block;
        font-size: 15px;
        color: var(--ink);
        letter-spacing: -0.01em;
      }

      .brand span {
        display: block;
        font-size: 11px;
        font-weight: 600;
        letter-spacing: 0.14em;
        text-transform: uppercase;
        color: var(--mute-faint);
      }

      .header-nav {
        display: flex;
        align-items: center;
        gap: 4px;
      }

      .header-nav a {
        display: inline-flex;
        align-items: center;
        min-height: 44px;
        padding: 0 12px;
        border-radius: 10px;
        font-size: 13px;
        font-weight: 600;
        color: var(--mute);
        transition: background 0.15s, color 0.15s;
      }

      .header-nav a:hover {
        color: var(--ink);
        background: var(--surface-soft);
      }

      .header-actions {
        display: flex;
        align-items: center;
        gap: 8px;
      }

      .icon-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 44px;
        height: 44px;
        border: 1px solid var(--line);
        border-radius: 12px;
        background: var(--surface);
        color: var(--ink);
        cursor: pointer;
        transition: background 0.15s, transform 0.15s;
      }

      .icon-button:hover {
        transform: translateY(-1px);
        background: var(--surface-soft);
      }

      .icon-button .sun {
        display: none;
      }

      :root[data-theme="dark"] .icon-button .sun {
        display: block;
      }

      :root[data-theme="dark"] .icon-button .moon {
        display: none;
      }

      .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 44px;
        padding: 0 20px;
        border: 0;
        border-radius: 12px;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.15s, transform 0.15s, box-shadow 0.15s;
      }

      .btn-primary {
        background: var(--brand);
        color: #fff;
        box-shadow: 0 10px 26px -14px var(--brand);
      }

      .btn-primary:hover {
        background: var(--brand-hover);
        transform: translateY(-1px);
      }

      .btn-secondary {
        border: 1px solid var(--line-strong);
        background: var(--surface);
        color: var(--ink);
      }

      .btn-secondary:hover {
        background: var(--surface-soft);
      }

      .hero {
        display: grid;
        grid-template-columns: 1.05fr 0.95fr;
        align-items: center;
        gap: 56px;
        min-height: calc(100dvh - 68px);
        padding-block: 56px 72px;
      }

      .eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 16px;
        padding: 6px 12px;
        border: 1px solid var(--line);
        border-radius: 999px;
        background: var(--surface);
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.12em;
        text-transform: uppercase;
        color: var(--mute);
      }

      .eyebrow::before {
        content: "";
        width: 6px;
        height: 6px;
        border-radius: 999px;
        background: var(--brand-2);
      }

      .hero h1 {
        font-size: clamp(2.4rem, 5vw, 4rem);
        font-weight: 800;
      }

      .hero h1 span {
        color: var(--brand);
      }

      :root[data-theme="dark"] .hero h1 span {
        color: var(--brand-2);
      }

      .hero-copy > p {
        max-width: 48ch;
        margin-top: 18px;
        color: var(--mute);
        font-size: 1.05rem;
      }

      .cta-row {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 28px;
      }

      .hero-note {
        margin-top: 18px;
        color: var(--mute-faint);
        font-size: 12px;
      }

      .preview {
        position: relative;
      }

      .preview::before {
        content: "";
        position: absolute;
        inset: 12% -6% -8% 10%;
        border-radius: 40px;
        background: radial-gradient(closest-side, rgba(0, 160, 227, 0.16), transparent);
        filter: blur(6px);
        z-index: -1;
      }

      .session-card {
        border-radius: 24px;
        background: var(--brand);
        color: #fff;
        padding: 22px;
        box-shadow: var(--shadow);
      }

      .session-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
      }

      .live {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 10px;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.14);
        font-size: 10px;
        font-weight: 800;
        letter-spacing: 0.12em;
        text-transform: uppercase;
      }

      .live::before {
        content: "";
        width: 6px;
        height: 6px;
        border-radius: 999px;
        background: #6ee7b7;
      }

      .session-tag {
        font-size: 10px;
        font-weight: 800;
        letter-spacing: 0.12em;
        text-transform: uppercase;
        color: rgba(255, 255, 255, 0.78);
      }

      .session-time {
        display: flex;
        align-items: baseline;
        gap: 10px;
        margin-top: 18px;
      }

      .session-time strong {
        font-size: 42px;
        font-weight: 700;
        letter-spacing: -0.05em;
        font-variant-numeric: tabular-nums;
        line-height: 1;
      }

      .session-time span {
        font-size: 13px;
        color: rgba(255, 255, 255, 0.78);
      }

      .session-title {
        margin-top: 8px;
        font-size: 17px;
        font-weight: 700;
      }

      .session-meta {
        margin-top: 4px;
        font-size: 12px;
        color: rgba(255, 255, 255, 0.8);
      }

      .session-cta:focus-visible {
        outline-color: #fff;
      }

      .session-cta {
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: 48px;
        margin-top: 18px;
        border-radius: 12px;
        background: #fff;
        color: var(--brand);
        font-size: 15px;
        font-weight: 700;
      }

      :root[data-theme="dark"] .session-cta {
        color: #1f2a78;
      }

      .mini-card {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-top: 12px;
        padding: 14px 16px;
        border: 1px solid var(--line);
        border-radius: 16px;
        background: var(--surface);
        box-shadow: var(--shadow);
      }

      .mini-left {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
      }

      .mini-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 34px;
        height: 34px;
        border-radius: 10px;
        background: var(--surface-soft);
        color: var(--mute);
        flex: none;
      }

      .mini-label {
        font-size: 10px;
        font-weight: 700;
        letter-spacing: 0.12em;
        text-transform: uppercase;
        color: var(--mute-faint);
      }

      .mini-value {
        font-size: 14px;
        font-weight: 600;
        color: var(--ink);
      }

      .mini-meta {
        font-size: 11px;
        color: var(--mute-faint);
      }

      .pill {
        flex: none;
        padding: 5px 10px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
      }

      .pill-green {
        background: rgba(34, 197, 94, 0.12);
        color: #166534;
      }

      :root[data-theme="dark"] .pill-green {
        color: #4ade80;
      }

      .pill-amber {
        background: rgba(245, 158, 11, 0.14);
        color: #92400e;
      }

      :root[data-theme="dark"] .pill-amber {
        color: #fbbf24;
      }

      .section {
        padding-block: 72px;
        border-top: 1px solid var(--line);
      }

      .section-head {
        max-width: 56ch;
        margin-bottom: 32px;
      }

      .section-head h2 {
        font-size: clamp(1.7rem, 3.2vw, 2.4rem);
        font-weight: 800;
      }

      .section-head p {
        margin-top: 10px;
        color: var(--mute);
      }

      .steps {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 16px;
      }

      .step {
        padding: 22px;
        border: 1px solid var(--line);
        border-radius: 18px;
        background: var(--surface);
      }

      .step-number {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 30px;
        height: 30px;
        border-radius: 9px;
        background: var(--brand);
        color: #fff;
        font-size: 13px;
        font-weight: 700;
      }

      .step h3 {
        margin-top: 14px;
        font-size: 16px;
        font-weight: 700;
      }

      .step p {
        margin-top: 6px;
        font-size: 14px;
        color: var(--mute);
      }

      .chips {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
      }

      .chip {
        padding: 8px 13px;
        border: 1px solid var(--line);
        border-radius: 999px;
        background: var(--surface);
        font-size: 13px;
        font-weight: 500;
        color: var(--body);
      }

      .site-footer {
        border-top: 1px solid var(--line);
        padding-block: 32px;
      }

      .site-footer .shell {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
      }

      .site-footer p {
        font-size: 13px;
        color: var(--mute-faint);
      }

      .footer-links {
        display: flex;
        gap: 18px;
        font-size: 13px;
        font-weight: 600;
        color: var(--mute);
      }

      .footer-links a:hover {
        color: var(--ink);
      }

      @media (max-width: 900px) {
        .hero {
          grid-template-columns: 1fr;
          gap: 40px;
          min-height: auto;
          padding-block: 40px 56px;
        }

        .preview {
          max-width: 440px;
        }

        .steps {
          grid-template-columns: 1fr;
        }
      }

      @media (max-width: 720px) {
        .header-nav {
          display: none;
        }
      }

      @media (max-width: 560px) {
        .shell {
          width: min(1120px, 100% - 28px);
        }

        .brand span {
          display: none;
        }

        .session-time strong {
          font-size: 36px;
        }
      }

      @media (prefers-reduced-motion: reduce) {
        html {
          scroll-behavior: auto;
        }

        *,
        *::before,
        *::after {
          animation-duration: 0.01ms !important;
          animation-iteration-count: 1 !important;
          transition-duration: 0.01ms !important;
        }
      }
    </style>
  </head>
  <body>
    <header class="site-header">
      <div class="shell">
        <a class="brand" href="/" aria-label="UTM TV, kembali ke atas">
          <img src="/img/logo-utmtv.png" alt="" width="36" height="36" />
          <span>
            <strong>UTM TV</strong>
            <span>Portal Crew</span>
          </span>
        </a>

        <nav class="header-nav" aria-label="Navigasi utama">
          <a href="#alur">Alur kerja</a>
          <a href="#divisi">Divisi</a>
        </nav>

        <div class="header-actions">
          <button class="icon-button" type="button" id="themeToggle" aria-label="Ubah mode terang atau gelap" title="Ubah mode terang atau gelap">
            <svg class="moon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M20 14.5A8.5 8.5 0 1 1 9.5 4 7 7 0 0 0 20 14.5Z" />
            </svg>
            <svg class="sun" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <circle cx="12" cy="12" r="4" />
              <path d="M12 2v2m0 16v2M4.9 4.9l1.4 1.4m11.4 11.4 1.4 1.4M2 12h2m16 0h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4" />
            </svg>
          </button>
          <a class="btn btn-primary" href="/login">Masuk</a>
        </div>
      </div>
    </header>

    <main>
      <section class="shell hero" id="atas">
        <div class="hero-copy">
          <span class="eyebrow">Sistem Administrasi Crew</span>
          <h1>Absen, logbook, dan poin di <span>satu tempat.</span></h1>
          <p>
            Portal crew UTM TV membantu anggota redaksi menyelesaikan pekerjaan harian:
            cek sesi piket, kirim absensi, isi logbook, dan pantau poin tanpa berpindah aplikasi.
          </p>
          <div class="cta-row">
            <a class="btn btn-primary" href="/login">Masuk ke Portal</a>
            <a class="btn btn-secondary" href="#alur">Lihat alur kerja</a>
          </div>
          <p class="hero-note">Gunakan akun redaksi yang diberikan admin. Butuh akses? Hubungi koordinator divisi.</p>
        </div>

        <div class="preview" role="group" aria-label="Pratinjau beranda crew">
          <div class="session-card">
            <div class="session-top">
              <span class="live">Sedang dibuka</span>
              <span class="session-tag">Piket</span>
            </div>
            <div class="session-time">
              <strong>15:30</strong>
              <span>s.d. 17:00</span>
            </div>
            <div class="session-title">Piket Redaksi</div>
            <div class="session-meta">Senin, 3 Des 2026 · Tutup 17:00</div>
            <a class="session-cta" href="/login">Absen piket</a>
          </div>

          <div class="mini-card">
            <div class="mini-left">
              <span class="mini-icon" aria-hidden="true">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="m12 3 2.9 5.9 6.5.9-4.7 4.6 1.1 6.5L12 17.8 6.2 20.9l1.1-6.5L2.6 9.8l6.5-.9L12 3Z" />
                </svg>
              </span>
              <div>
                <div class="mini-label">Poin bulan ini</div>
                <div class="mini-value">42 poin <span class="mini-meta">· peringkat 7 dari 38</span></div>
              </div>
            </div>
            <span class="pill pill-amber">+2 hari ini</span>
          </div>

          <div class="mini-card">
            <div class="mini-left">
              <span class="mini-icon" aria-hidden="true">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" />
                  <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z" />
                </svg>
              </span>
              <div>
                <div class="mini-label">Tugas terdekat</div>
                <div class="mini-value">Liputan HUT Kampus</div>
                <div class="mini-meta">Rabu, 5 Des · 09:00 · Reporter</div>
              </div>
            </div>
            <span class="pill pill-green">Perlu logbook</span>
          </div>
        </div>
      </section>

      <section class="section" id="alur">
        <div class="shell">
          <div class="section-head">
            <h2>Alur kerja yang singkat</h2>
            <p>Dirancang untuk dipakai dari ponsel saat crew sedang di lapangan.</p>
          </div>

          <div class="steps">
            <article class="step">
              <span class="step-number">1</span>
              <h3>Absen dua langkah</h3>
              <p>Buka sesi hari ini, pilih Hadir, Izin, atau Sakit, lalu kirim. Hadir meminta foto dan lokasi; Izin atau Sakit meminta keterangan dan bukti.</p>
            </article>
            <article class="step">
              <span class="step-number">2</span>
              <h3>Logbook terpusat</h3>
              <p>Draf logbook sudah terisi nama kegiatan dan jobdesk. Kirim untuk diperiksa, perbaiki bila diminta revisi, dan pantau catatan koordinator.</p>
            </article>
            <article class="step">
              <span class="step-number">3</span>
              <h3>Poin transparan</h3>
              <p>Setiap absensi dan logbook yang disetujui tercatat sebagai mutasi poin. Lihat sumber poin, saldo bulan ini, dan peringkat Anda.</p>
            </article>
          </div>
        </div>
      </section>

      <section class="section" id="divisi">
        <div class="shell">
          <div class="section-head">
            <h2>Sembilan bagian redaksi</h2>
            <p>Jadwal, tugas, dan evaluasi mengikuti divisi tempat Anda terdaftar.</p>
          </div>
          <div class="chips">
            <span class="chip">Administrasi &amp; Kerjasama</span>
            <span class="chip">Media Sosial</span>
            <span class="chip">Host</span>
            <span class="chip">Content Creator</span>
            <span class="chip">Desain Grafis</span>
            <span class="chip">Campers</span>
            <span class="chip">Editor</span>
            <span class="chip">Web &amp; IT</span>
            <span class="chip">Reporter</span>
          </div>
        </div>
      </section>
    </main>

    <footer class="site-footer">
      <div class="shell">
        <p>UTM TV · Universitas Trunojoyo Madura · di bawah naungan BAKK</p>
        <nav class="footer-links" aria-label="Tautan footer">
          <a href="#alur">Alur kerja</a>
          <a href="#divisi">Divisi</a>
          <a href="/login">Masuk</a>
        </nav>
      </div>
    </footer>

    <script>
      (function () {
        var button = document.getElementById("themeToggle");
        if (!button) return;

        button.addEventListener("click", function () {
          var current = document.documentElement.getAttribute("data-theme");
          if (!current) {
            current = window.matchMedia("(prefers-color-scheme: dark)").matches ? "dark" : "light";
          }

          var next = current === "dark" ? "light" : "dark";
          document.documentElement.setAttribute("data-theme", next);
          document.documentElement.style.colorScheme = next;

          try {
            localStorage.setItem("utmtv-theme", next);
          } catch (error) {}
        });
      })();
    </script>
  </body>
</html>
