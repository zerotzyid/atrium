import React, { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { useStoreState } from '@/state/hooks';
import { getPublicPackages, PublicPackage } from '@/api/public/getPublicPackages';
import { getPublicContent } from '@/api/public/getPublicContent';
import { formatIdr } from '@/utils/currency';

const FALLBACK_PACKAGES: PublicPackage[] = [
    { id: -1, name: 'Starter', description: 'Untuk bot & proyek kecil', price: 25000, period: 'bulan', memory: 1024, cpu: 100, disk: 10240, allocations: 1 },
    { id: -2, name: 'Pro', description: 'Paling banyak dipilih', price: 50000, period: 'bulan', memory: 2048, cpu: 200, disk: 25600, allocations: 1, backups: 1 },
    { id: -3, name: 'Business', description: 'Beban kerja produksi', price: 120000, period: 'bulan', memory: 6144, cpu: 400, disk: 81920, allocations: 1, backups: 1 },
];

const packageFeatures = (pkg: PublicPackage): string[] => {
    const features = [`${pkg.cpu / 100} vCPU`, `${pkg.memory} MB RAM`, `${Math.round(pkg.disk / 1024)} GB NVMe`];
    if (pkg.allocations) features.push(`${pkg.allocations} alokasi`);
    if (pkg.backups) features.push('Backup');

    return features;
};

const css = `
:root{--bg:#09090b;--s1:#101013;--s2:#17171b;--bd:#26262c;--tx:#f4f4f5;--mu:#8b8b96;--ac:#f4f4f5;--acx:#09090b;--ok:#4ade80;--er:#f87171;--wr:#fbbf24;--grid:rgba(255,255,255,.035);color-scheme:dark}
@media (prefers-color-scheme:light){:root:not([data-theme=dark]){--bg:#f6f6f7;--s1:#fff;--s2:#f0f0f2;--bd:#e2e2e6;--tx:#111114;--mu:#6b6b76;--ac:#111114;--acx:#fff;--grid:rgba(0,0,0,.04);color-scheme:light}}
:root[data-theme=light]{--bg:#f6f6f7;--s1:#fff;--s2:#f0f0f2;--bd:#e2e2e6;--tx:#111114;--mu:#6b6b76;--ac:#111114;--acx:#fff;--grid:rgba(0,0,0,.04);color-scheme:light}
.landing *, .landing *::before, .landing *::after{box-sizing:border-box}
.landing{scroll-behavior:smooth;scroll-padding-top:72px;-webkit-text-size-adjust:100%;margin:0;background:var(--bg);color:var(--tx);font:15px/1.6 Inter,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background-image:linear-gradient(var(--grid) 1px,transparent 1px),linear-gradient(90deg,var(--grid) 1px,transparent 1px);background-size:32px 32px;padding-bottom:env(safe-area-inset-bottom,0px);overflow-x:hidden}
.landing img,.landing svg{max-width:100%;display:block}
.landing a{color:inherit;text-decoration:none}
.landing .mono{font-family:"JetBrains Mono",ui-monospace,Menlo,Consolas,monospace}
.landing .mu{color:var(--mu)}
.landing .wrap{width:100%;max-width:1120px;margin:0 auto;padding:0 20px}
.landing .lbl{font-size:11px;letter-spacing:.08em;text-transform:uppercase;color:var(--mu)}
.landing .chip{display:inline-flex;align-items:center;gap:6px;font-size:12px;padding:3px 10px;border:1px solid var(--bd);border-radius:999px;color:var(--mu);background:var(--s2)}
.landing .dot{width:6px;height:6px;border-radius:50%;background:var(--ok)}
.landing .btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:11px 18px;border-radius:8px;font:500 14px Inter,sans-serif;border:1px solid var(--bd);background:var(--s2);color:var(--tx);cursor:pointer;min-height:44px;transition:border-color .2s,opacity .2s}
.landing .btn:hover{border-color:var(--mu)}
.landing .btn.pri{background:var(--ac);color:var(--acx);border-color:var(--ac)}.landing .btn.pri:hover{opacity:.88}
.landing :focus-visible{outline:2px solid var(--tx);outline-offset:2px}
.landing .card{background:var(--s1);border:1px solid var(--bd);border-radius:12px}
.landing header{position:sticky;top:0;z-index:20;padding-top:env(safe-area-inset-top,0px);background:color-mix(in srgb,var(--bg) 88%,transparent);backdrop-filter:blur(10px);border-bottom:1px solid var(--bd)}
.landing .nav{display:flex;align-items:center;height:60px;gap:24px}
.landing .logo{display:flex;align-items:center;gap:10px;font-weight:700;letter-spacing:-.01em}
.landing .logo i{width:28px;height:28px;border-radius:8px;background:var(--ac);display:grid;place-items:center}
.landing .logo svg{width:16px;height:16px;stroke:var(--acx)}
.landing .links{display:flex;gap:4px;margin-left:12px}.landing .links a{padding:8px 12px;border-radius:8px;color:var(--mu);font-size:14px}.landing .links a:hover{color:var(--tx);background:var(--s2)}
.landing .sp{flex:1}
.landing #menu{display:none;width:44px;padding:0}
.landing section{padding:72px 0}
.landing h1{font-size:clamp(34px,6vw,58px);line-height:1.05;letter-spacing:-.035em;margin:16px 0;font-weight:700}
.landing h2{font-size:clamp(26px,4vw,36px);line-height:1.15;letter-spacing:-.025em;margin:8px 0 12px;font-weight:700}
.landing .hero{display:grid;grid-template-columns:1.05fr .95fr;gap:40px;align-items:center;padding-top:64px}
.landing .hero p.lead{font-size:17px;color:var(--mu);max-width:520px;margin:0 0 24px}
.landing .cta{display:flex;gap:10px;flex-wrap:wrap}
.landing .meta{display:flex;gap:18px;flex-wrap:wrap;margin-top:22px;font-size:13px;color:var(--mu)}
.landing .mock{overflow:hidden}
.landing .mock .bar{display:flex;gap:6px;padding:12px 14px;border-bottom:1px solid var(--bd)}.landing .mock .bar i{width:9px;height:9px;border-radius:50%;background:var(--bd)}
.landing .mock .body{padding:16px}
.landing .srow{display:flex;align-items:center;gap:12px;padding:12px;border:1px solid var(--bd);border-radius:10px;margin-bottom:10px;background:var(--s2)}
.landing .ico{width:34px;height:34px;border-radius:8px;border:1px solid var(--bd);background:var(--s1);display:grid;place-items:center;flex:none}
.landing .ico svg{width:16px;height:16px;stroke:var(--tx)}
.landing .prog{height:4px;background:var(--bd);border-radius:4px;overflow:hidden;margin-top:6px}.landing .prog i{display:block;height:100%;background:var(--tx)}
.landing .term{font-size:12px;background:var(--bg);border:1px solid var(--bd);border-radius:10px;padding:12px;line-height:1.7}
.landing .stats{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;padding:0}
.landing .stat{padding:18px}.landing .stat b{display:block;font-size:24px;letter-spacing:-.02em}
.landing .grid3{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-top:32px}
.landing .feat{padding:22px}.landing .feat h3{margin:14px 0 6px;font-size:16px}.landing .feat p{margin:0;color:var(--mu);font-size:14px}
.landing .steps{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-top:32px}
.landing .step{padding:22px}.landing .step .n{font-size:13px;color:var(--mu)}
.landing .plan{padding:24px;display:flex;flex-direction:column;position:relative}
.landing .plan.feat1{border-color:var(--tx)}
.landing .plan .tag{position:absolute;top:-11px;right:18px;background:var(--ac);color:var(--acx);font-size:11px;padding:2px 10px;border-radius:999px;font-weight:600}
.landing .price{font-size:32px;font-weight:700;letter-spacing:-.02em;margin:14px 0}.landing .price small{font-size:13px;font-weight:400;color:var(--mu)}
.landing .plan ul{list-style:none;padding:0;margin:0 0 20px;display:grid;gap:8px;font-size:14px;flex:1}
.landing .plan li{display:flex;gap:10px}.landing .plan li svg{width:16px;height:16px;margin-top:4px;flex:none;stroke:var(--tx)}
.landing details{border:1px solid var(--bd);border-radius:12px;background:var(--s1);padding:0 18px;margin-bottom:10px}
.landing summary{cursor:pointer;padding:16px 0;font-weight:500;list-style:none;display:flex;justify-content:space-between;gap:12px;min-height:44px}
.landing summary::-webkit-details-marker{display:none}.landing summary::after{content:"+";color:var(--mu);font-size:20px;line-height:1}
.landing details[open] summary::after{content:"–"}.landing details p{margin:0 0 16px;color:var(--mu)}
.landing .final{padding:40px;text-align:center}
.landing footer{border-top:1px solid var(--bd);padding:32px 0;color:var(--mu);font-size:13px}
.landing .foot{display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap}
@media(max-width:900px){.landing .hero{grid-template-columns:1fr;padding-top:40px}.landing .stats{grid-template-columns:repeat(2,1fr)}.landing .grid3,.landing .steps{grid-template-columns:1fr}.landing section{padding:52px 0}.landing .hero p.lead{max-width:none}}
@media(max-width:760px){.landing .links{display:none;position:absolute;left:0;right:0;top:100%;flex-direction:column;background:var(--s1);border-bottom:1px solid var(--bd);padding:10px 16px;margin:0}.landing .links.open{display:flex}.landing .links a{padding:12px}.landing #menu{display:inline-flex}.landing .nav .btn.pri{display:none}.landing .final{padding:28px 18px}.landing .btn{flex:1 1 auto}}
@media(prefers-reduced-motion:reduce){.landing{scroll-behavior:auto}.landing *{transition:none!important}}
`;

const Check: React.FC = () => (
    <svg viewBox="0 0 24 24" fill="none" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
        <path d="m5 12 5 5 9-10" />
    </svg>
);

const LandingContainer: React.FC = () => {
    const [open, setOpen] = useState(false);
    const storeName = useStoreState((state) => state.settings.data?.name);
    const [siteName, setSiteName] = useState(storeName || 'smasnug.cloud');
    const [packages, setPackages] = useState<PublicPackage[]>(FALLBACK_PACKAGES);

    useEffect(() => {
        let active = true;
        getPublicPackages()
            .then((list) => {
                if (active && Array.isArray(list) && list.length > 0) setPackages(list);
            })
            .catch(() => {
                /* keep fallback */
            });
        getPublicContent()
            .then((c) => {
                if (active && c.name) setSiteName(c.name);
            })
            .catch(() => {
                /* ignore */
            });
        return () => {
            active = false;
        };
    }, []);

    return (
        <div className="landing">
            <style>{css}</style>

            <header>
                <div className="wrap nav">
                    <a href="#top" className="logo">
                        <i>
                            <svg viewBox="0 0 24 24" fill="none" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                                <path d="M21 16V8l-9-5-9 5v8l9 5 9-5z" />
                            </svg>
                        </i>
                        {siteName}
                    </a>
                    <nav className={`links${open ? ' open' : ''}`} id="links" aria-label="Navigasi utama">
                        <a href="#fitur">Fitur</a>
                        <a href="#paket">Paket</a>
                        <a href="#alur">Cara Order</a>
                        <a href="#faq">FAQ</a>
                    </nav>
                    <span className="sp" />
                    <Link className="btn" to="/auth/login">
                        Masuk
                    </Link>
                    <a className="btn pri" href="#paket">
                        Lihat Paket
                    </a>
                    <button
                        className="btn"
                        id="menu"
                        aria-label="Buka menu"
                        aria-expanded={open}
                        onClick={() => setOpen((o) => !o)}
                    >
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round">
                            <path d="M4 7h16M4 12h16M4 17h16" />
                        </svg>
                    </button>
                </div>
            </header>

            <main id="top">
                <section className="wrap hero" style={{ paddingBottom: 40 }}>
                    <div>
                        <h1>Server game dan bot, siap dalam hitungan menit.</h1>
                        <p className="lead">
                            Kelola server lewat panel Pterodactyl, bayar dengan QRIS, dan pantau semuanya dari satu dashboard
                            berbahasa Indonesia.
                        </p>
                        <div className="cta">
                            <a className="btn pri" href="#paket">
                                Pilih paket
                            </a>
                            <a className="btn" href="#fitur">
                                Lihat fitur
                            </a>
                        </div>
                        <div className="meta">
                            <span>Pembayaran QRIS</span>
                            <span>Panel Pterodactyl</span>
                            <span>Support via tiket</span>
                        </div>
                    </div>
                    <div className="card mock" aria-hidden="true">
                        <div className="bar">
                            <i />
                            <i />
                            <i />
                        </div>
                        <div className="body">
                            <div className="srow">
                                <div className="ico">
                                    <svg viewBox="0 0 24 24" fill="none" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                                        <rect x="3" y="4" width="18" height="6" rx="1" />
                                        <rect x="3" y="14" width="18" height="6" rx="1" />
                                    </svg>
                                </div>
                                <div style={{ flex: 1 }}>
                                    <div style={{ fontWeight: 500 }}>Bot Telegram</div>
                                    <div className="mono mu" style={{ fontSize: 12 }}>
                                        SINGAPORE · :2000
                                    </div>
                                </div>
                                <span className="chip">
                                    <span className="dot" />
                                    Online
                                </span>
                            </div>
                            <div className="srow">
                                <div style={{ flex: 1 }}>
                                    <div className="lbl">CPU</div>
                                    <div className="prog">
                                        <i style={{ width: '34%' }} />
                                    </div>
                                </div>
                                <div style={{ flex: 1 }}>
                                    <div className="lbl">RAM</div>
                                    <div className="prog">
                                        <i style={{ width: '62%' }} />
                                    </div>
                                </div>
                            </div>
                            <div className="term mono">
                                <span style={{ color: 'var(--wr)' }}>container@pterodactyl~</span> Server marked as running
                                <br />
                                <span className="mu">[info] Bot terhubung</span>
                                <br />
                                <span className="mu">&gt; _</span>
                            </div>
                        </div>
                    </div>
                </section>

                <section className="wrap" style={{ paddingTop: 0 }}>
                    <div className="stats">
                        <div className="card stat">
                            <span className="lbl">Lokasi</span>
                            <b>Singapore</b>
                        </div>
                        <div className="card stat">
                            <span className="lbl">Pembayaran</span>
                            <b>QRIS</b>
                        </div>
                        <div className="card stat">
                            <span className="lbl">Panel</span>
                            <b>Pterodactyl</b>
                        </div>
                        <div className="card stat">
                            <span className="lbl">Bahasa</span>
                            <b>Indonesia</b>
                        </div>
                    </div>
                </section>

                <section id="fitur" className="wrap">
                    <span className="lbl">Fitur</span>
                    <h2>Semua yang dibutuhkan untuk menjalankan server.</h2>
                    <div className="grid3">
                        <div className="card feat">
                            <div className="ico">
                                <svg viewBox="0 0 24 24" fill="none" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                                    <path d="m4 17 6-6-6-6M12 19h8" />
                                </svg>
                            </div>
                            <h3>Console real-time</h3>
                            <p>Jalankan perintah dan lihat log langsung dari browser.</p>
                        </div>
                        <div className="card feat">
                            <div className="ico">
                                <svg viewBox="0 0 24 24" fill="none" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                                    <path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />
                                </svg>
                            </div>
                            <h3>File manager</h3>
                            <p>Edit, unggah, dan kelola berkas tanpa klien tambahan.</p>
                        </div>
                        <div className="card feat">
                            <div className="ico">
                                <svg viewBox="0 0 24 24" fill="none" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                                    <rect x="3" y="5" width="18" height="14" rx="2" />
                                    <path d="M3 10h18" />
                                </svg>
                            </div>
                            <h3>Billing terintegrasi</h3>
                            <p>Topup saldo, beli paket, dan lihat riwayat invoice di panel.</p>
                        </div>
                        <div className="card feat">
                            <div className="ico">
                                <svg viewBox="0 0 24 24" fill="none" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                                    <path d="M12 8v4l3 2M3 12a9 9 0 1 0 3-6.7M3 4v5h5" />
                                </svg>
                            </div>
                            <h3>Backup &amp; jadwal</h3>
                            <p>Atur backup dan tugas terjadwal sesuai kuota paket.</p>
                        </div>
                        <div className="card feat">
                            <div className="ico">
                                <svg viewBox="0 0 24 24" fill="none" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
                                </svg>
                            </div>
                            <h3>Tiket support</h3>
                            <p>Laporkan kendala langsung dari dashboard dan pantau balasannya.</p>
                        </div>
                        <div className="card feat">
                            <div className="ico">
                                <svg viewBox="0 0 24 24" fill="none" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                                    <circle cx="8" cy="15" r="4" />
                                    <path d="m10.8 12.2 9.2-9.2M16 7l3 3" />
                                </svg>
                            </div>
                            <h3>API Keys</h3>
                            <p>Buat kunci akses untuk bot atau skrip otomatisasi Anda.</p>
                        </div>
                    </div>
                </section>

                <section id="alur" className="wrap">
                    <span className="lbl">Cara order</span>
                    <h2>Tiga langkah sampai server berjalan.</h2>
                    <div className="steps">
                        <div className="card step">
                            <span className="n mono">01</span>
                            <h3>Daftar &amp; masuk</h3>
                            <p className="mu" style={{ margin: 0 }}>
                                Buat akun lalu buka dashboard.
                            </p>
                        </div>
                        <div className="card step">
                            <span className="n mono">02</span>
                            <h3>Pilih paket &amp; bayar</h3>
                            <p className="mu" style={{ margin: 0 }}>
                                Checkout dan scan QRIS.
                            </p>
                        </div>
                        <div className="card step">
                            <span className="n mono">03</span>
                            <h3>Kelola server</h3>
                            <p className="mu" style={{ margin: 0 }}>
                                Setelah pembayaran terkonfirmasi, server muncul di dashboard.
                            </p>
                        </div>
                    </div>
                </section>

                <section id="paket" className="wrap">
                    <span className="lbl">Paket</span>
                    <h2>Harga jelas, tanpa biaya tersembunyi.</h2>
                    <div className="grid3" style={{ marginTop: 36 }}>
                        {packages.map((pkg, index) => {
                            const featured = index === 1;
                            const periodMap: Record<string, string> = { monthly: 'bulan', yearly: 'tahun', weekly: 'minggu', daily: 'hari' };
                            const period = periodMap[pkg.period || ''] || pkg.period || 'bulan';

                            return (
                                <div key={pkg.id} className={`card plan${featured ? ' feat1' : ''}`}>
                                    {featured && <span className="tag">Populer</span>}
                                    <b>{pkg.name}</b>
                                    {pkg.description && (
                                        <span className="mu" style={{ fontSize: 14 }}>
                                            {pkg.description}
                                        </span>
                                    )}
                                    <div className="price mono">
                                        {formatIdr(pkg.price)}
                                        <small> / {period}</small>
                                    </div>
                                    <ul>
                                        {packageFeatures(pkg).map((feature) => (
                                            <li key={feature}>
                                                <Check />
                                                {feature}
                                            </li>
                                        ))}
                                    </ul>
                                    <Link className={`btn${featured ? ' pri' : ''}`} to="/auth/register">
                                        Pilih {pkg.name}
                                    </Link>
                                </div>
                            );
                        })}
                    </div>
                </section>

                <section id="faq" className="wrap" style={{ maxWidth: 760 }}>
                    <span className="lbl">FAQ</span>
                    <h2>Pertanyaan umum</h2>
                    <div style={{ marginTop: 24 }}>
                        <details>
                            <summary>Metode pembayaran apa yang tersedia?</summary>
                            <p>Pembayaran memakai QRIS. Scan dari e-wallet atau m-banking, lalu cek status di halaman pembayaran.</p>
                        </details>
                        <details>
                            <summary>Kapan server aktif?</summary>
                            <p>Setelah pembayaran terkonfirmasi, server muncul di dashboard Anda.</p>
                        </details>
                        <details>
                            <summary>Di mana lokasi server?</summary>
                            <p>Saat ini node tersedia di Singapore.</p>
                        </details>
                        <details>
                            <summary>Bagaimana jika ada kendala?</summary>
                            <p>Buat tiket dari dashboard. Tim support akan membalas di sana.</p>
                        </details>
                    </div>
                </section>

                <section id="masuk" className="wrap">
                    <div className="card final">
                        <h2>Siap menjalankan server Anda?</h2>
                        <p className="mu" style={{ margin: '0 auto 22px', maxWidth: 460 }}>
                            Masuk ke dashboard, pilih paket, dan mulai dalam beberapa menit.
                        </p>
                        <div className="cta" style={{ justifyContent: 'center' }}>
                            <Link className="btn pri" to="/auth/login">
                                Masuk ke Dashboard
                            </Link>
                            <a className="btn" href="#paket">
                                Lihat paket
                            </a>
                        </div>
                    </div>
                </section>
            </main>

            <footer>
                <div className="wrap foot">
                    <span>© 2026 {siteName}</span>
                    <nav style={{ display: 'flex', gap: 16, flexWrap: 'wrap' }}>
                        <Link to="/tos">TOS</Link>
                        <Link to="/policy">Kebijakan</Link>
                    </nav>
                    <span>Ditenagai Pterodactyl®</span>
                    <span>© {new Date().getFullYear()} {siteName} · Zerotzy</span>
                </div>
            </footer>
        </div>
    );
};

export default LandingContainer;