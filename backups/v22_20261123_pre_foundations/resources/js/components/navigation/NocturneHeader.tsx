import React, { useState } from 'react';
import { Link, usePage } from '@inertiajs/react';
import {
    Archive, ArrowUpRight, BookOpen, Compass, Database, Film,
    Heart, LayoutDashboard, LogOut, Menu, Settings2,
    Sparkles, Users, X,
} from 'lucide-react';

import NocturneProfileMenu from './NocturneProfileMenu';

export type HeaderRole = 'guest' | 'user' | 'admin';
type Account = { id?: number; name?: string; role?: string } | null;
type SharedProps = { auth?: { user?: Account } };
type IconComponent = React.ComponentType<{ size?: number; strokeWidth?: number }>;
type MenuItem = { label: string; href: string; icon: IconComponent; exact?: boolean };

// Satu sumber navigasi untuk seluruh halaman. Jangan buat menu sendiri pada page.
const guestMenu: MenuItem[] = [
    { label: 'Beranda', href: '/', icon: BookOpen, exact: true },
    { label: 'Jelajahi Anime', href: '/anime', icon: Compass },
];
const userMenu: MenuItem[] = [
    { label: 'Dashboard', href: '/user/dashboard', icon: LayoutDashboard, exact: true },
    { label: 'Jelajahi Anime', href: '/anime', icon: Compass },
    { label: 'Rekomendasi', href: '/me/recommendations', icon: Sparkles },
    { label: 'Koleksi & Preferensi', href: '/me', icon: Heart, exact: true },
];
const adminMenu: MenuItem[] = [
    { label: 'Console', href: '/admin', icon: LayoutDashboard, exact: true },
    { label: 'Kelola Anime', href: '/admin/anime', icon: Film },
    { label: 'Arsip Anime', href: '/admin/anime/archived', icon: Archive },
    { label: 'Kelola User', href: '/admin/users', icon: Users },
    { label: 'Impor Dataset', href: '/admin/import', icon: Database },
    { label: 'Model & Evaluasi', href: '/admin/models', icon: Settings2 },
    { label: 'Evaluasi Riset', href: '/admin/research', icon: BookOpen, exact: true },
];

function normalizePath(path: string): string {
    const withoutQuery = path.split('?')[0];
    return withoutQuery.replace(/\/+$/, '') || '/';
}

/**
 * Header konsisten di Shell publik dan PortalFrame User/Admin.
 * Role dari server tidak digunakan untuk keamanan; middleware Laravel tetap wajib.
 */
export default function NocturneHeader({ role: explicitRole }: { role?: HeaderRole }) {
    const page = usePage();
    const { auth } = page.props as SharedProps;
    const account = auth?.user ?? null;
    const role: HeaderRole = explicitRole ?? (
        account?.role === 'admin' ? 'admin' :
        account?.role === 'user' ? 'user' : 'guest'
    );
    const menu = role === 'admin' ? adminMenu : role === 'user' ? userMenu : guestMenu;
    const [mobileOpen, setMobileOpen] = useState(false);
    const currentPath = normalizePath(page.url);
    const isActive = (item: MenuItem) => {
        if (item.href === '/admin/anime' && currentPath.startsWith('/admin/anime/archived')) return false;
        if (item.exact) return currentPath === item.href;
        return currentPath === item.href || currentPath.startsWith(`${item.href}/`);
    };
    const brandDestination = role === 'admin' ? '/admin' : role === 'user' ? '/user/dashboard' : '/';

    const navItems = (mobile: boolean) => menu.map((item) => {
        const Icon = item.icon;
        const selected = isActive(item);
        return (
            <Link
                key={item.href}
                href={item.href}
                className={`nc-nav-link${selected ? ' nc-nav-link--active' : ''}`}
                aria-current={selected ? 'page' : undefined}
                onClick={mobile ? () => setMobileOpen(false) : undefined}
            >
                <Icon size={16} strokeWidth={1.75} />
                <span>{item.label}</span>
            </Link>
        );
    });

    return (
        <header className={`nc-site-header nc-site-header--${role}`}>
            <div className="nc-header-inner">
                <Link href={brandDestination} className="nc-brand" aria-label="NOCTURNE">
                    <span className="nc-brand-icon">N<span>·</span></span>
                    <span className="nc-brand-wordmark">
                        <strong>NOCTURNE</strong>
                        <small>{role === 'admin' ? 'ADMIN CONSOLE' : role === 'user' ? 'PERSONAL SPACE' : 'ANIME INDEX'}</small>
                    </span>
                </Link>

                <nav className="nc-desktop-nav" aria-label="Navigasi utama NOCTURNE">
                    {navItems(false)}
                </nav>

                <div className="nc-header-actions">
                    {role === 'admin' && (
                        <Link href="/" className="nc-view-public" title="Buka website publik">
                            <span>Website publik</span><ArrowUpRight size={15} />
                        </Link>
                    )}
                    {account ? (
                        <>
                            {role === 'user' ? <NocturneProfileMenu account={account} /> : (
                                <>
                            <span className="nc-account" title={account.name || 'Akun'}>
                                <span className="nc-avatar">{(account.name?.trim().charAt(0) || 'U').toUpperCase()}</span>
                                <span className="nc-account-name">{account.name || 'Akun'}</span>
                            </span>
                            <Link href="/logout" method="post" as="button" className="nc-logout" aria-label="Keluar">
                                <LogOut size={16} /><span>Keluar</span>
                            </Link>
                                </>
                            )}
                        </>
                    ) : (
                        <div className="nc-auth-actions">
                            <Link href="/login" className="nc-login">Masuk</Link>
                            <Link href="/register" className="nc-register">Buat akun <ArrowUpRight size={15}/></Link>
                        </div>
                    )}
                    <button
                        type="button"
                        className="nc-mobile-toggle"
                        onClick={() => setMobileOpen((value) => !value)}
                        aria-label={mobileOpen ? 'Tutup menu' : 'Buka menu'}
                        aria-expanded={mobileOpen}
                        aria-controls="nc-mobile-nav-panel"
                    >{mobileOpen ? <X size={21} /> : <Menu size={21} />}</button>
                </div>
            </div>
            {mobileOpen && (
                <div id="nc-mobile-nav-panel" className="nc-mobile-panel">
                    <nav aria-label="Navigasi utama NOCTURNE versi mobile">
                        {navItems(true)}
                    </nav>
                    {role === 'admin' && <Link href="/" className="nc-mobile-extra" onClick={() => setMobileOpen(false)}>Website publik <ArrowUpRight size={15}/></Link>}
                    {!account && (
                        <div className="nc-mobile-auth">
                            <Link href="/login" onClick={() => setMobileOpen(false)}>Masuk</Link>
                            <Link href="/register" onClick={() => setMobileOpen(false)}>Buat akun</Link>
                        </div>
                    )}
                </div>
            )}
        </header>
    );
}
