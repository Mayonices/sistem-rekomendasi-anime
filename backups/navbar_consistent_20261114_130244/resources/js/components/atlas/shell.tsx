import React, { PropsWithChildren, useState } from 'react';
import { Head, Link, usePage } from '@inertiajs/react';
import '../../../css/atlas.css';
import '../../../css/nocturne-refresh.css';

type Shared = { auth?: { user?: { id:number;name:string;role?:string } | null }; flash?:{success?:string} };
export default function Shell({ children, title='Discover your next story', mode='public' }:PropsWithChildren<{title?:string;mode?:'public'|'admin'}>) {
    const page = usePage();
    const shared = page.props as Shared;
    const user = shared.auth?.user;
    const [open,setOpen]=useState(false);
    const dashboardUrl = user?.role === 'admin' ? '/admin' : user?.role === 'user' ? '/user/dashboard' : '/login';
    const dashboardLabel = user?.role === 'admin' ? 'Console' : 'Dashboard';
    return <div className="atlas-app">
        <Head title={`${title} — NOCTURNE`} />
        <div className="atlas-noise" aria-hidden="true" />
        <header className="atlas-header">
            <div className="atlas-container header-content">
                <Link href="/" className="atlas-brand"><span className="brand-mark">N<span>·</span></span><span>NOCTURNE<span className="brand-caption">ANIME INDEX</span></span></Link>
                <button className="nav-toggle" onClick={()=>setOpen(!open)} aria-label="Toggle navigasi">☰</button>
                <nav className={`atlas-nav ${open?'is-open':''}`} aria-label="Navigasi utama">
                    <Link href="/" className={page.url==='/'?'active':''}>Beranda</Link>
                    <Link href="/anime" className={page.url.startsWith('/anime')?'active':''}>Jelajahi</Link>
                    {user?.role==='user' && <><Link href="/me/recommendations" className={page.url.includes('recommendations')?'active':''}>Rekomendasi</Link><Link href="/me" className={page.url==='/me'?'active':''}>Koleksi</Link></>}
                    {user && <Link href={dashboardUrl} className={page.url.startsWith('/admin') || page.url.startsWith('/user') ? 'active' : ''}>{dashboardLabel}</Link>}
                </nav>
                <div className="header-actions">
                    {user?<><span className="user-name">{user.name}</span><Link href="/logout" method="post" as="button" className="quiet-link">Keluar</Link></>
                        : <><Link href="/login" className="quiet-link">Masuk</Link><Link href="/register" className="atlas-button atlas-button-small">Buat akun <span>↗</span></Link></>}
                </div>
            </div>
        </header>
        {shared.flash?.success && <div className="atlas-container"><p className="flash-banner" role="status">{shared.flash.success}</p></div>}
        <main>{children}</main>
        <footer className="atlas-footer"><div className="atlas-container footer-content"><div><strong>NOCTURNE</strong><span className="muted">A curated universe for anime discovery.</span></div><div className="footer-right"><span>Built with Laravel × Hybrid Filtering</span><span>© 2026 · An original study project</span></div></div></footer>
    </div>;
}
