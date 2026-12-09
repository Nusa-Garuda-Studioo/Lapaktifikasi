<style id="critical-above-the-fold">
@font-face {
    font-family: 'Plus Jakarta Sans Fallback';
    src: local('Arial'), local('Helvetica');
    ascent-override: 95%;
    descent-override: 25%;
    line-gap-override: 0%;
    size-adjust: 102%;
}
@font-face {
    font-family: 'Space Grotesk Fallback';
    src: local('Arial Black'), local('Trebuchet MS');
    ascent-override: 90%;
    descent-override: 22%;
    line-gap-override: 0%;
    size-adjust: 100%;
}

:root {
    --primary: #111827;
    --accent: #5417D7;
    --accent-soft: #F3EEFF;
    --surface-canvas: #F8FAFC;
    --surface-card: #FFFFFF;
    --glass-bg: #FFFFFF;
    --glass-border: #E5E7EB;
    --text-main: #111827;
    --text-muted: #4B5563;
    --text-dim: #4B5563;
    --radius-sm: 10px;
    --radius-md: 14px;
    --radius-lg: 18px;
    --radius-xl: 24px;
    --shadow-sm: 0 1px 3px rgba(17, 24, 39, 0.05);
}

*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
html { scroll-behavior: smooth; overflow-x: clip; -webkit-text-size-adjust: 100%; }
body {
    font-family: 'Plus Jakarta Sans', 'Plus Jakarta Sans Fallback', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    background-color: #F8FAFC;
    color: #111827;
    overflow-x: clip;
    line-height: 1.6;
    min-height: 100vh;
}
img { max-width: 100%; height: auto; display: block; }
a { color: inherit; text-decoration: none; }
.skip-link { position: absolute; left: -9999px; top: 8px; }

#navbar {
    position: fixed; top: 0; left: 0; right: 0; margin: 0 auto; width: 100%; z-index: 1000;
    padding: 12px 20px; background: rgba(248, 250, 252, 0.96); border-bottom: 1px solid transparent;
    display: flex; align-items: center; justify-content: space-between; gap: 12px;
}
.nav-logo { display: inline-flex; align-items: center; gap: 10px; min-height: 44px; flex-shrink: 0; }
.nav-logo img { max-height: 36px; width: auto; object-fit: contain; }
.nav-logo-icon { width: 36px; height: 36px; background: #111827; color: #fff; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 1.1rem; }
.nav-logo-text { font-family: 'Space Grotesk', 'Space Grotesk Fallback', sans-serif; font-size: 1.2rem; font-weight: 700; color: #111827; white-space: nowrap; }
.nav-links { display: flex; align-items: center; list-style: none; gap: clamp(4px, 1vw, 14px); }
.nav-links a { color: #374151; font-size: 0.9rem; font-weight: 600; padding: 8px 12px; border-radius: 10px; white-space: nowrap; }
.nav-links a.active { color: #5417D7; background: #F3EEFF; font-weight: 700; }
.nav-actions { display: flex; align-items: center; gap: 8px; }
.btn-nav-login { padding: 9px 16px; min-height: 42px; border-radius: 10px; font-size: 0.875rem; font-weight: 700; color: #111827; background: #fff; border: 1.5px solid #D1D5DB; display: inline-flex; align-items: center; }
.btn-nav-signup { padding: 9px 18px; min-height: 42px; border-radius: 10px; font-size: 0.875rem; font-weight: 700; color: #fff; background: #111827; border: 1.5px solid #111827; display: inline-flex; align-items: center; gap: 6px; }
.nav-toggle { display: none; background: #fff; border: 1.5px solid #D1D5DB; font-size: 0.875rem; font-weight: 700; color: #111827; min-width: 44px; min-height: 44px; padding: 0 14px; border-radius: 10px; align-items: center; gap: 6px; cursor: pointer; }
.mobile-menu-overlay { position: fixed; inset: 0; opacity: 0; pointer-events: none; z-index: 9998; }
.mobile-menu { position: fixed; top: 0; right: 0; width: min(320px, 86vw); height: 100dvh; background: #fff; z-index: 9999; transform: translateX(100%); }

.btn-primary { display: inline-flex; align-items: center; justify-content: center; gap: 8px; min-height: 48px; padding: 12px 24px; border-radius: 14px; font-size: 0.95rem; font-weight: 700; color: #fff; background: #111827; border: 1.5px solid #111827; }
.btn-secondary { display: inline-flex; align-items: center; justify-content: center; gap: 8px; min-height: 48px; padding: 12px 24px; border-radius: 14px; font-size: 0.95rem; font-weight: 700; color: #111827; background: #fff; border: 1.5px solid #111827; }

#hero { display: flex; align-items: center; padding: 96px 20px 44px; position: relative; z-index: 1; }
.hero-inner { display: flex; align-items: center; justify-content: space-between; gap: 40px; max-width: 1160px; margin: 0 auto; width: 100%; }
.hero-content { flex: 1 1 540px; max-width: 580px; min-width: 0; }
.hero-title { font-family: 'Space Grotesk', 'Space Grotesk Fallback', sans-serif; font-size: clamp(1.75rem, 3.6vw, 2.75rem); font-weight: 700; line-height: 1.18; margin-bottom: 18px; color: #111827; letter-spacing: -0.025em; }
.grad-text { color: #5417D7; font-weight: 800; }
.hero-desc { font-size: clamp(0.95rem, 1.4vw, 1.0625rem); color: #4B5563; line-height: 1.7; margin-bottom: 28px; max-width: 520px; }
.hero-cta { display: flex; align-items: center; flex-wrap: wrap; gap: 12px; }
#hero .hero-visual { flex: 0 0 auto; display: flex; align-items: center; justify-content: center; width: 100%; max-width: 440px; margin: 0; }
.hero-img-wrapper { position: relative; width: 100%; max-width: 430px; aspect-ratio: 4 / 5; display: flex; align-items: center; justify-content: center; margin: 0 auto; }
.hero-img-wrapper picture { display: contents; }
.hero-banner-img { width: 100%; max-width: 430px; height: auto; aspect-ratio: 4 / 5; object-fit: contain; display: block; }

#stats { padding: 0 20px 56px; }
.stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; max-width: 1200px; margin: 0 auto; }
.glass-card { background: #fff; border: 1px solid #E5E7EB; border-radius: 18px; box-shadow: 0 1px 3px rgba(17, 24, 39, 0.05); }
.stat-card { padding: 24px 20px; text-align: center; }
.stat-icon { width: 46px; height: 46px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.25rem; margin: 0 auto 12px; background: #F3EEFF; color: #5417D7; }
.stat-num { font-family: 'Space Grotesk', 'Space Grotesk Fallback', sans-serif; font-size: clamp(1.5rem, 2.5vw, 2.1rem); font-weight: 700; color: #111827; line-height: 1.1; margin-bottom: 6px; }
.stat-label { font-size: 0.85rem; color: #4B5563; font-weight: 500; }

@media (max-width: 1040px) {
    .nav-links, .nav-actions { display: none !important; }
    .nav-toggle { display: inline-flex !important; }
}
@media (max-width: 1023px) {
    #hero { padding: 86px 20px 36px; }
    .hero-inner { flex-direction: column; text-align: center; gap: 28px; }
    .hero-content { flex: 1 1 auto; max-width: 640px; }
    .hero-desc { margin-left: auto; margin-right: auto; }
    .hero-cta { justify-content: center; }
    #hero .hero-visual, .hero-img-wrapper { max-width: 340px; }
    .stats-grid { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 639px) {
    #hero { padding: 82px 16px 28px; }
    #stats { padding: 0 16px 40px; }
    .hero-cta { flex-direction: column; width: 100%; }
    .hero-cta .btn-primary, .hero-cta .btn-secondary { width: 100%; }
    #hero .hero-visual, .hero-img-wrapper { max-width: 260px; }
    .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 10px; }
    .stat-card { padding: 16px 12px; }
}

#mitra-industri, #fitur, #visimisi, #cara-kerja, #produk, #etalase, #jasa-website, #testimoni, #join-partner-promo, #faq, #cta, footer.footer {
    content-visibility: auto;
    contain-intrinsic-size: 1px 550px;
}
</style>
