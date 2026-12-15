import React, { PropsWithChildren, useState } from 'react';
import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowUpRight, BarChart3, BookOpen, Compass, Database, Film, Heart,
    Home, Layers3, LogOut, Menu, Settings2, Shield, Sparkles, Users, X,
} from 'lucide-react';
import '../../../css/atlas.css';
import '../../../css/portals.css';
import '../../../css/nocturne-refresh.css';

type PortalRole = 'user' | 'admin';
type SharedProps = {
    auth?: { user?: { name?: string; username?: string; role?: string } | null };
    flash?: { success?: string };
    errors?: Record<string, string>;
};
type IconType = React.ComponentType<{ size?: number; strokeWidth?: number; 'aria-hidden'?: boolean }>;
type NavItem = { label: string; url: string; icon: IconType; exact?: boolean };

const userItems: NavItem[] = [
    { label: 'Dashboard', url: '/user/dashboard', icon: Home, exact: true },
    { label: 'Jelajahi anime', url: '/anime', icon: Compass },
    { label: 'Rekomendasi saya', url: '/me/recommendations', icon: Sparkles },
    { label: 'Koleksi & preferensi', url: '/me', icon: Heart, exact: true },
];
const adminItems: NavItem[] = [
    { label: 'Overview', url: '/admin', icon: BarChart3, exact: true },
    { label: 'Manajemen anime', url: '/admin/anime', icon: Film },
    { label: 'Manajemen user', url: '/admin/users', icon: Users },
    { label: 'Import dataset', url: '/admin/import', icon: Database },
    { label: 'Model & evaluasi', url: '/admin/models', icon: Settings2 },
];

export default function PortalFrame({ children, role, title }: PropsWithChildren<{ role: PortalRole; title: string }>) {
    const page = usePage();
    const shared = page.props as SharedProps;
    const user = shared.auth?.user;
    const [mobileMenuOpen, setMobileMenuOpen] = useState(false);
    const items = role === 'admin' ? adminItems : userItems;
    const icon = role === 'admin' ? Shield : BookOpen;
    const RoleIcon = icon;
    const home = role === 'admin' ? '/admin' : '/user/dashboard';
    const subLabel = role === 'admin' ? 'ADMIN CONSOLE' : 'PERSONAL STUDIO';
    const active = (item: NavItem) =>
        item.exact ? page.url.split('?')[0].replace(/\/$/, '') === item.url :
            page.url.split('?')[0].startsWith(item.url);

    return <div className={`atlas-app noct-portal noct-portal--${role}`}>
        <Head title={`${title} · NOCTURNE`} />
        <a className="noct-skip" href="#noct-main">Lewati navigasi</a>
        <button
            className="noct-mobile-open"
            type="button"
            aria-label="Buka menu navigasi"
            aria-expanded={mobileMenuOpen}
            onClick={() => setMobileMenuOpen(true)}
        ><Menu size={20} /></button>
        {mobileMenuOpen && <button type="button" className="noct-mobile-shade" onClick={() => setMobileMenuOpen(false)} aria-label="Tutup navigasi" />}
        <aside className={`noct-sidebar ${mobileMenuOpen ? 'noct-sidebar--open' : ''}`} aria-label={`Navigasi ${role}`}>
            <div className="noct-sidebar-top">
                <Link href={home} className="noct-brand" onClick={() => setMobileMenuOpen(false)}>
                    <span className="noct-brand-icon">N<span>.</span></span>
                    <span><strong>NOCTURNE</strong><small>{subLabel}</small></span>
                </Link>
                <button type="button" className="noct-mobile-close" onClick={() => setMobileMenuOpen(false)} aria-label="Tutup menu"><X size={18}/></button>
            </div>
            <p className="noct-nav-caption">WORKSPACE</p>
            <nav className="noct-menu" aria-label="Menu utama">
                {items.map(item => <Link
                    key={item.url}
                    href={item.url}
                    className={`noct-menu-link ${active(item) ? 'noct-menu-link--active' : ''}`}
                    aria-current={active(item) ? 'page' : undefined}
                    onClick={() => setMobileMenuOpen(false)}
                ><item.icon size={17} strokeWidth={1.7} aria-hidden /><span>{item.label}</span>{active(item) && <span className="noct-current-dot" aria-hidden />}</Link>)}
            </nav>
            <div className="noct-sidebar-bottom">
                <div className="noct-workspace-note"><Layers3 size={17}/><span>{role === 'admin' ? 'Pengelolaan katalog, monitoring model, dan operasi sistem.' : 'Temukan cerita baru, simpan favorit, dan bangun profil anime Anda.'}</span></div>
                <Link href="/" className="noct-subtle-link"><Compass size={16}/> Lihat website publik <ArrowUpRight size={14}/></Link>
            </div>
        </aside>
        <div className="noct-workspace">
            <header className="noct-topbar">
                <div className="noct-topbar-heading"><RoleIcon size={17} strokeWidth={1.7}/><span>{role === 'admin' ? 'SYSTEM MANAGEMENT' : 'MY ANIME SPACE'}</span><span className="noct-topbar-sep"/> <strong>{title}</strong></div>
                <div className="noct-topbar-account"><span className="noct-online-dot" aria-hidden/><span className="noct-account-name">{user?.name ?? 'Akun'}</span><span className="noct-role-tag">{role.toUpperCase()}</span><Link href="/logout" method="post" as="button" className="noct-logout"><LogOut size={15}/> <span>Keluar</span></Link></div>
            </header>
            <main id="noct-main" className="noct-content">
                {shared.flash?.success && <div role="status" className="noct-toast">{shared.flash.success}</div>}
                {shared.errors && Object.keys(shared.errors).length > 0 && <div role="alert" className="noct-error">{Object.values(shared.errors).join(' · ')}</div>}
                {children}
            </main>
            <footer className="noct-portal-footer"><span>© 2026 NOCTURNE</span><span>{role === 'admin' ? 'Operations / Admin only' : 'Personal anime discovery'}</span></footer>
        </div>
    </div>;
}
