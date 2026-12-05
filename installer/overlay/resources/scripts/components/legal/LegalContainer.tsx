import React from 'react';
import { Link } from 'react-router-dom';
import { useStoreState } from '@/state/hooks';
import { POLICY_TEXT, TOS_TEXT } from './content';

const STYLES = `
.legal{min-height:100vh;background:var(--bg);color:var(--tx);font-family:Inter,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;display:flex;flex-direction:column}
.legal .bar{position:sticky;top:0;z-index:5;display:flex;align-items:center;gap:10px;padding:12px 20px;border-bottom:1px solid var(--bd);background:color-mix(in srgb,var(--bg) 88%,transparent);backdrop-filter:blur(10px)}
.legal .bar a{color:var(--mu);text-decoration:none;font-size:14px;padding:8px 12px;border:1px solid var(--bd);border-radius:8px;background:var(--s2)}
.legal .bar a:hover{color:var(--tx)}
.legal .bar .sp{flex:1}
.legal .bar .nm{font-size:12px;color:var(--mu)}
.legal main{flex:1;width:100%;max-width:760px;margin:0 auto;padding:32px 20px 64px}
.legal .lbl{font-size:11px;letter-spacing:.08em;text-transform:uppercase;color:var(--mu)}
.legal h1{font-size:clamp(22px,4vw,30px);letter-spacing:-.02em;margin:8px 0 18px}
.legal .card{background:var(--s1);border:1px solid var(--bd);border-radius:12px;padding:20px}
.legal .body{white-space:pre-wrap;margin:0;color:var(--mu);line-height:1.7;font-size:14px}
.legal footer{padding:20px;border-top:1px solid var(--bd);color:var(--mu);font-size:12px;text-align:center}
@media(max-width:520px){.legal main{padding:24px 16px 48px}.legal .card{padding:16px}}
`;

interface LegalContainerProps {
    kind: 'tos' | 'policy';
}

const LegalContainer: React.FC<LegalContainerProps> = ({ kind }) => {
    const siteName = useStoreState((state) => state.settings.data?.name) || 'Panel';
    const isTos = kind === 'tos';
    const title = isTos ? 'Syarat & Ketentuan' : 'Kebijakan Privasi';
    const text = isTos ? TOS_TEXT : POLICY_TEXT;

    return (
        <div className="legal">
            <style>{STYLES}</style>
            <div className="bar">
                <Link to="/">&larr; Kembali</Link>
                <span className="sp" />
                <span className="nm">{siteName}</span>
            </div>
            <main>
                <span className="lbl">{isTos ? 'Terms of Service' : 'Kebijakan'}</span>
                <h1>{title}</h1>
                <div className="card">
                    <p className="body">{text}</p>
                </div>
            </main>
            <footer>&copy; 2026 {siteName}</footer>
        </div>
    );
};

export default LegalContainer;