import React, { PropsWithChildren, useState } from 'react';
import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowUpRight,
    BarChart3,
    Compass,
    Database,
    Film,
    Heart,
    Home,
    LogOut,
    Menu,
    Settings2,
    Sparkles,
    Users,
    X,
} from 'lucide-react';
import '../../../css/atlas.css';
import '../../../css/portals.css';
import '../../../css/nocturne-refresh.css';
import '../../../css/nocturne-topnav.css';

type PortalRole = 'user' | 'admin';
type SharedProps = {
    auth?: { user?: { name?: string; role?: string } | null };
    flash?: { success?: string };
    errors?: Record<string, string | string[]>;
};
type NavItem = {
    label: string;
    url: string;
    icon: React.ComponentType<{ size?: number; strokeWidth?: number }>;
    exact?: boolean;
};

const userItems: NavItem[] = [
    { label: 'Dashboard', url: '/user/dashboard', icon: Home, exact: true },
    { label: 'Jelajahi anime', url: '/anime', icon: Compass },
    { label: 'Rekomendasi', url: '/me/recommendations', icon: Sparkles },
    { label: 'Koleksi & preferensi', url: '/me', icon: Heart, exact: true },
];

const adminItems: NavItem[] = [
    { label: 'Dashboard', url: '/admin', icon: BarChart3, exact: true },
    { label: 'Data anime', url: '/admin/anime', icon: Film },
    { label: 'Pengguna', url: '/admin/users', icon: Users },
    { label: 'Impor data', url: '/admin/import', icon: Database },
    { label: 'Model & evaluasi', url: '/admin/models', icon: Settings2 },
];

const normalizePath = (url: string) => (url.split('?')[0].replace(/\/$/, '') || '/');

export default function PortalFrame({
    children,
    role,
    title,
}: PropsWithChildren<{ role: PortalRole; title: string }>) {
    const page = usePage();
    const shared = page.props as SharedProps;
    const [menuOpen, setMenuOpen] = useState(false);
    const user = shared.auth?.user;
    const items = role === 'admin' ? adminItems : userItems;
    const home = role === 'admin' ? '/admin' : '/user/dashboard';
    const currentPath = normalizePath(page.url);
    const roleLabel = role === 'admin' ? 'Admin console' : 'Personal space';
    const isActive = (item: NavItem) =>
        item.exact
            ? currentPath === item.url
            : currentPath === item.url || currentPath.startsWith(`${item.url}/`);

    const renderMenu = (className: string, labelledBy: string) => (
        <nav className={className} aria-label={labelledBy}>
            {items.map((item) => {
                const Icon = item.icon;
                return (
                    <Link
                        key={item.url}
                        href={item.url}
                        className={`noct-nav-link ${isActive(item) ? 'is-active' : ''}`}
                        aria-current={isActive(item) ? 'page' : undefined}
                        onClick={() => setMenuOpen(false)}
                    >
                        <Icon size={16} strokeWidth={1.75} />
                        <span>{item.label}</span>
                    </Link>
                );
            })}
        </nav>
    );

    return (
        <div className={`atlas-app noct-portal noct-portal--${role} noct-portal--topnav`}>
            <Head title={`${title} · NOCTURNE`} />
            <a className="noct-skip" href="#noct-main">Langsung ke konten</a>

            <div className="noct-full-workspace">
                <header className="noct-horizontal-header">
                    <div className="noct-horizontal-inner">
                        <Link href={home} className="noct-horizontal-brand" aria-label="NOCTURNE Dashboard">
                            <span className="noct-horizontal-logo" aria-hidden="true">N<span>·</span></span>
                            <span className="noct-horizontal-brand-text">
                                <strong>NOCTURNE</strong>
                                <small>{roleLabel}</small>
                            </span>
                        </Link>

                        {renderMenu('noct-desktop-navigation', `Navigasi ${roleLabel}`)}

                        <div className="noct-horizontal-actions">
                            <Link href="/" className="noct-public-link">
                                <span>Website publik</span>
                                <ArrowUpRight size={15} strokeWidth={1.75} />
                            </Link>
                            <div className="noct-account-chip" title={user?.name || 'Akun'}>
                                <span className="noct-avatar-initial" aria-hidden="true">
                                    {(user?.name?.trim()?.[0] || 'U').toUpperCase()}
                                </span>
                                <span className="noct-account-name">{user?.name || 'Akun'}</span>
                            </div>
                            <Link href="/logout" method="post" as="button" className="noct-horizontal-logout" aria-label="Keluar dari akun">
                                <LogOut size={17} />
                                <span>Keluar</span>
                            </Link>
                            <button
                                type="button"
                                className="noct-mobile-nav-toggle"
                                onClick={() => setMenuOpen((value) => !value)}
                                aria-expanded={menuOpen}
                                aria-controls="noct-mobile-navigation"
                                aria-label={menuOpen ? 'Tutup menu' : 'Buka menu'}
                            >
                                {menuOpen ? <X size={21} /> : <Menu size={21} />}
                            </button>
                        </div>
                    </div>
                    {menuOpen && (
                        <div id="noct-mobile-navigation" className="noct-mobile-nav-panel">
                            {renderMenu('noct-mobile-navigation', 'Menu utama')}
                            <Link href="/" className="noct-mobile-public" onClick={() => setMenuOpen(false)}>
                                Website publik <ArrowUpRight size={16} />
                            </Link>
                        </div>
                    )}
                </header>

                <main id="noct-main" className="noct-content noct-content-wide">
                    {shared.flash?.success && <div role="status" className="noct-toast">{shared.flash.success}</div>}
                    {shared.errors && Object.keys(shared.errors).length > 0 && (
                        <div role="alert" className="noct-error">
                            {Object.values(shared.errors).flat().join(' · ')}
                        </div>
                    )}
                    {children}
                </main>

                <footer className="noct-topnav-footer">
                    <span>© 2026 NOCTURNE</span>
                    <span>{role === 'admin' ? 'Pengelolaan dan evaluasi sistem' : 'Jelajahi · Simpan · Temukan'}</span>
                </footer>
            </div>
        </div>
    );
}
