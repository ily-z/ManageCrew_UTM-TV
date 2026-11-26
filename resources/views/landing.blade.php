<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta
      name="viewport"
      content="width=device-width, initial-scale=1, viewport-fit=cover"
    />
    <title>UTM TV – Sistem Administrasi Crew</title>
    <script>
      (function () {
        try {
          var stored = localStorage.getItem("utmtv-theme");
          if (stored === "dark" || stored === "light") {
            document.documentElement.setAttribute("data-theme", stored);
          }
        } catch (error) {}
      })();
    </script>
    <link rel="icon" href="/img/logo-utmtv.png" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link
      href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,800&family=Figtree:wght@400;500;600&display=swap"
      rel="stylesheet"
    />
    <style>
      :root {
        --bg: #f7f7f7;
        --surface: #fff;
        --ink: #0f1330;
        --mute: #5b6080;
        --line: #e3e5ef;
        --blue: #00a0e3;
        --indigo: #283593;
        --yellow: #ffd400;
        --orange: #ff4500;
        --glow: rgba(0, 160, 227, 0.16);
        color-scheme: light;
        padding-top: env(safe-area-inset-top, 0px);
        padding-bottom: env(safe-area-inset-bottom, 0px);
      }
      @media (prefers-color-scheme: dark) {
        :root:not([data-theme="light"]) {
          --bg: #0b0e24;
          --surface: #141836;
          --ink: #f2f4ff;
          --mute: #9aa0c8;
          --line: #262b55;
          --glow: rgba(255, 100, 0, 0.14);
          color-scheme: dark;
        }
      }
      :root[data-theme="dark"] {
        --bg: #0b0e24;
        --surface: #141836;
        --ink: #f2f4ff;
        --mute: #9aa0c8;
        --line: #262b55;
        --glow: rgba(255, 100, 0, 0.14);
        color-scheme: dark;
      }
      * {
        box-sizing: border-box;
      }
      body {
        margin: 0;
        background: var(--bg);
        color: var(--ink);
        font:
          16px/1.6 Figtree,
          system-ui,
          sans-serif;
        min-height: 100vh;
        overflow-x: hidden;
      }
      h1 {
        font-family: "Bricolage Grotesque", Figtree, system-ui, sans-serif;
        line-height: 1.05;
        margin: 0;
      }
      .grad {
        background: linear-gradient(
          90deg,
          var(--blue),
          var(--indigo) 30%,
          var(--yellow) 55%,
          var(--orange)
        );
        -webkit-background-clip: text;
        background-clip: text;
        color: transparent;
      }
      .logo-card img {
        display: block;
        width: 100%;
        height: auto;
      }
      :root[data-theme="dark"] .wm {
        filter: invert(1);
      }
      @media (prefers-color-scheme: dark) {
        :root:not([data-theme="light"]) .wm {
          filter: invert(1);
        }
      }
      a {
        font: inherit;
      }
      :focus-visible {
        outline: 3px solid var(--blue);
        outline-offset: 3px;
        border-radius: 10px;
      }
      /* hero */
      .hero {
        position: relative;
        min-height: 100vh;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 24px 22px 90px;
        overflow: hidden;
        background:
          radial-gradient(900px 500px at 15% 0, var(--glow), transparent 60%),
          radial-gradient(900px 500px at 90% 100%, var(--glow), transparent 60%);
      }
      .pillars {
        position: absolute;
        inset: auto 0 0 0;
        height: 24%;
        display: flex;
        gap: 2.2vw;
        justify-content: center;
        align-items: flex-end;
        pointer-events: none;
        opacity: 0.35;
        z-index: 0;
      }
      .pillars i {
        width: min(9vw, 84px);
        border-radius: 999px 999px 0 0;
        transform-origin: bottom;
        animation: rise 1.1s cubic-bezier(0.2, 0.9, 0.2, 1) both;
      }
      .pillars i:nth-child(1) {
        height: 55%;
        background: linear-gradient(90deg, var(--blue), var(--indigo));
      }
      .pillars i:nth-child(2) {
        height: 38%;
        background: linear-gradient(90deg, var(--blue), var(--indigo));
        animation-delay: 0.08s;
      }
      .pillars i:nth-child(3) {
        height: 80%;
        background: linear-gradient(90deg, var(--yellow), #ffa000);
        animation-delay: 0.16s;
      }
      .pillars i:nth-child(4) {
        height: 62%;
        background: linear-gradient(90deg, #ffa000, var(--orange));
        animation-delay: 0.24s;
      }
      .pillars i:nth-child(5) {
        height: 45%;
        background: linear-gradient(90deg, var(--yellow), var(--orange));
        animation-delay: 0.32s;
      }
      @keyframes rise {
        from {
          transform: scaleY(0);
        }
      }
      .hero > *:not(.pillars) {
        position: relative;
        z-index: 1;
      }
      .logo-card {
        width: min(210px, 26vh);
      }
      .badge {
        margin-top: 16px;
        padding: 8px 20px;
        border: 1px solid var(--line);
        border-radius: 999px;
        background: var(--surface);
        font-weight: 600;
        font-size: 0.9rem;
        color: var(--indigo);
      }
      :root[data-theme="dark"] .badge {
        color: var(--blue);
      }
      @media (prefers-color-scheme: dark) {
        :root:not([data-theme="light"]) .badge {
          color: var(--blue);
        }
      }
      .hero h1 {
        font-size: clamp(2.2rem, 5.2vw, 4.4rem);
        font-weight: 800;
        letter-spacing: -0.035em;
        margin-top: 16px;
        max-width: 15ch;
      }
      .hero p {
        max-width: 68ch;
        color: var(--mute);
        font-size: 1.05rem;
        margin: 14px 0 24px;
      }
      .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        border: 0;
        cursor: pointer;
        border-radius: 999px;
        padding: 16px 34px;
        font-weight: 600;
        font-size: 1.05rem;
        text-decoration: none;
        transition:
          transform 0.15s,
          box-shadow 0.15s;
      }
      .btn.main {
        color: #fff;
        background: linear-gradient(90deg, var(--blue), var(--indigo));
        box-shadow: 0 12px 30px -10px var(--indigo);
      }
      .btn.main:hover {
        transform: translateY(-2px);
      }
      .cta {
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
        justify-content: center;
      }
      .hero > .theme-toggle {
        position: absolute;
        top: 20px;
        right: 20px;
        z-index: 2;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 44px;
        height: 44px;
        border-radius: 999px;
        border: 1px solid var(--line);
        background: var(--surface);
        color: var(--ink);
        cursor: pointer;
        transition: background 0.15s, transform 0.15s;
      }
      .hero > .theme-toggle:hover {
        transform: translateY(-1px);
      }
      .theme-toggle .sun {
        display: none;
      }
      .theme-toggle .moon {
        display: block;
      }
      :root[data-theme="dark"] .theme-toggle .sun {
        display: block;
      }
      :root[data-theme="dark"] .theme-toggle .moon {
        display: none;
      }
      @media (prefers-color-scheme: dark) {
        :root:not([data-theme="light"]) .theme-toggle .sun {
          display: block;
        }
        :root:not([data-theme="light"]) .theme-toggle .moon {
          display: none;
        }
      }
      @media (max-width: 760px) {
        .pillars i:nth-child(n + 5) {
          display: none;
        }
      }
      @media (prefers-reduced-motion: reduce) {
        * {
          animation: none !important;
          transition: none !important;
        }
      }
    </style>
  </head>
  <body>
    <main>
      <section class="hero">
        <button class="theme-toggle" type="button" id="themeToggle" aria-label="Ubah mode terang atau gelap" title="Ubah mode terang atau gelap">
          <svg class="moon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M20 14.5A8.5 8.5 0 1 1 9.5 4 7 7 0 0 0 20 14.5Z" />
          </svg>
          <svg class="sun" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="4" />
            <path d="M12 2v2m0 16v2M4.9 4.9l1.4 1.4m11.4 11.4 1.4 1.4M2 12h2m16 0h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4" />
          </svg>
        </button>
        <div class="logo-card">
          <img
            src="/img/logo-utmtv.png"
            alt="Logo UTM TV"
            width="420"
            height="322"
          /><img
            class="wm"
            src="/img/wordmark.png"
            alt="Integritas Terpercaya"
            width="420"
            height="140"
          />
        </div>
        <div class="badge">Sistem Administrasi Crew</div>
        <h1><span class="grad">Media Penyiaran Terpercaya.</span></h1>
        <p>
          UTM TV merupakan media resmi kampus Universitas Trunodjoyo Madura
          dibawah naungan BAKK. Yang bergerak dibidang penyiaran, jurnalistik,
          dan media kreatif untuk informasi, edukasi, dan publikasi kegiatan
          kampus
        </p>
        <div class="cta">
          <a class="btn main" href="/login">Login ke Dashboard</a>
        </div>
        <div class="pillars" aria-hidden="true">
          <i></i><i></i><i></i><i></i><i></i>
        </div>
      </section>
    </main>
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

          try {
            localStorage.setItem("utmtv-theme", next);
          } catch (error) {}
        });
      })();
    </script>
  </body>
</html>
