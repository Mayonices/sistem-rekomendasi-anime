import React, { useEffect, useRef, useState } from 'react';
import { Link, usePage } from '@inertiajs/react';
import {
    BarChart3,
    BookOpen,
    ChevronDown,
    Compass,
    Database,
    Film,
    Heart,
    LayoutDashboard,
    LogOut,
    Menu,
    Settings2,
    SlidersHorizontal,
    Sparkles,
    Star,
    Users,
    UsersRound,
    X,
} from 'lucide-react';

import NocturneProfileMenu from './NocturneProfileMenu';

export type HeaderRole = 'guest' | 'user' | 'admin';
type Account = { id?: number; name?: string; role?: string } | null;
type SharedProps = { auth?: { user?: Account } };
type IconComponent = React.ComponentType<{
    size?: number;
    strokeWidth?: number;
    className?: string;
    'aria-hidden'?: boolean | 'true';
}>;
type MenuItem = {
    label: string;
    href: string;
    icon: IconComponent;
    exact?: boolean;
    description?: string;
};

// Satu sumber navigasi untuk seluruh halaman. Route tetap dikontrol Laravel.
const guestMenu: MenuItem[] = [
    { label: 'Beranda', href: '/', icon: BookOpen, exact: true },
    { label: 'Jelajahi Anime', href: '/anime', icon: Compass },
];

const userMenu: MenuItem[] = [
    {
        label: 'Dashboard',
        href: '/user/dashboard',
        icon: LayoutDashboard,
        exact: true,
    },
    { label: 'Jelajahi Anime', href: '/anime', icon: Compass },
    { label: 'Rekomendasi', href: '/me/recommendations', icon: Sparkles },
    { label: 'Koleksi', href: '/me', icon: Heart, exact: true },
    { label: 'Rating Center', href: '/user/rating-center', icon: Star },
];

const adminMenu: MenuItem[] = [
    { label: 'Ringkasan', href: '/admin', icon: LayoutDashboard, exact: true },
    { label: 'Anime', href: '/admin/anime', icon: Film },
    { label: 'Pengguna', href: '/admin/users', icon: Users },
    { label: 'Dataset & Impor', href: '/admin/import', icon: Database },
    { label: 'Model', href: '/admin/models', icon: Settings2 },
];

const researchMenu: MenuItem[] = [
    {
        label: 'Simulasi data',
        href: '/admin/research/simulation',
        icon: Database,
        description: 'Dataset sintetis · v16',
    },
    {
        label: 'Eksperimen bobot',
        href: '/admin/research/hybrid-weights',
        icon: SlidersHorizontal,
        description: 'Validasi Hybrid · v18',
    },
    {
        label: 'Parameter model',
        href: '/admin/research/hyperparameters',
        icon: Settings2,
        description: 'Pencarian parameter · v19',
    },
    {
        label: 'Hasil penelitian',
        href: '/admin/research/results',
        icon: BarChart3,
        description: 'Ringkasan eksperimen · v20',
    },
    {
        label: 'Responden nyata',
        href: '/admin/research/real-cohort',
        icon: UsersRound,
        description: 'Kohort terverifikasi Admin · v21',
    },
];

function normalizePath(path: string): string {
    const withoutQuery = path.split('?')[0];
    return withoutQuery.replace(/\/+$/, '') || '/';
}

function pathMatches(currentPath: string, item: MenuItem): boolean {
    if (item.exact) return currentPath === item.href;
    return currentPath === item.href || currentPath.startsWith(`${item.href}/`);
}

/** Header konsisten di Shell publik dan PortalFrame User/Admin. */
export default function NocturneHeader({
    role: explicitRole,
}: {
    role?: HeaderRole;
}) {
    const page = usePage();
    const { auth } = page.props as SharedProps;
    const account = auth?.user ?? null;
    const role: HeaderRole =
        explicitRole ??
        (account?.role === 'admin'
            ? 'admin'
            : account?.role === 'user'
              ? 'user'
              : 'guest');
    const menu =
        role === 'admin' ? adminMenu : role === 'user' ? userMenu : guestMenu;
    const [mobileOpen, setMobileOpen] = useState(false);
    const [researchOpen, setResearchOpen] = useState(false);
    const researchRoot = useRef<HTMLDivElement>(null);
    const mobileToggle = useRef<HTMLButtonElement>(null);
    const currentPath = normalizePath(page.url);

    useEffect(() => {
        setMobileOpen(false);
        setResearchOpen(false);
    }, [page.url]);

    useEffect(() => {
        if (!mobileOpen && !researchOpen) return;

        const closeOutside = (event: PointerEvent) => {
            if (
                researchOpen &&
                !researchRoot.current?.contains(event.target as Node)
            )
                setResearchOpen(false);
        };
        const closeEscape = (event: KeyboardEvent) => {
            if (event.key !== 'Escape') return;
            if (researchOpen) setResearchOpen(false);
            if (mobileOpen) {
                setMobileOpen(false);
                mobileToggle.current?.focus();
            }
        };

        document.addEventListener('pointerdown', closeOutside);
        document.addEventListener('keydown', closeEscape);
        return () => {
            document.removeEventListener('pointerdown', closeOutside);
            document.removeEventListener('keydown', closeEscape);
        };
    }, [mobileOpen, researchOpen]);

    const brandDestination =
        role === 'admin' ? '/admin' : role === 'user' ? '/user/dashboard' : '/';
    const dismissMobile = () => setMobileOpen(false);

    const navItems = (mobile: boolean) =>
        menu.map((item) => {
            const Icon = item.icon;
            const selected = pathMatches(currentPath, item);
            return (
                <Link
                    key={item.href}
                    href={item.href}
                    className={`nc-nav-link${selected ? ' nc-nav-link--active' : ''}`}
                    aria-current={selected ? 'page' : undefined}
                    onClick={mobile ? dismissMobile : undefined}
                >
                    <Icon size={16} strokeWidth={1.75} aria-hidden="true" />
                    <span>{item.label}</span>
                </Link>
            );
        });

    const mobileResearchItems = researchMenu.map((item) => {
        const Icon = item.icon;
        const selected = pathMatches(currentPath, item);
        return (
            <Link
                key={item.href}
                href={item.href}
                className={`nc-research-mobile-link${selected ? ' nc-research-mobile-link--active' : ''}`}
                aria-current={selected ? 'page' : undefined}
                onClick={dismissMobile}
            >
                <Icon size={16} strokeWidth={1.75} aria-hidden="true" />
                <span>
                    <strong>{item.label}</strong>
                    <small>{item.description}</small>
                </span>
            </Link>
        );
    });

    return (
        <header className={`nc-site-header nc-site-header--${role}`}>
            <div className="nc-header-inner">
                <Link
                    href={brandDestination}
                    className="nc-brand"
                    aria-label="NOCTURNE"
                >
                    <span className="nc-brand-icon" aria-hidden="true">
                        N<span>·</span>
                    </span>
                    <span className="nc-brand-wordmark">
                        <strong>NOCTURNE</strong>
                        <small>
                            {role === 'admin'
                                ? 'ADMIN CONSOLE'
                                : role === 'user'
                                  ? 'PERSONAL SPACE'
                                  : 'ANIME INDEX'}
                        </small>
                    </span>
                </Link>

                <nav
                    className="nc-desktop-nav"
                    aria-label="Navigasi utama NOCTURNE"
                >
                    {navItems(false)}
                    {role === 'admin' && (
                        <div className="nc-research-nav" ref={researchRoot}>
                            <button
                                type="button"
                                className={`nc-nav-link nc-research-trigger${researchOpen || currentPath.startsWith('/admin/research') ? ' nc-nav-link--active' : ''}`}
                                aria-expanded={researchOpen}
                                aria-controls="nc-research-panel"
                                onClick={() =>
                                    setResearchOpen((value) => !value)
                                }
                            >
                                <BookOpen
                                    size={16}
                                    strokeWidth={1.75}
                                    aria-hidden="true"
                                />
                                <span>Penelitian</span>
                                <ChevronDown
                                    size={14}
                                    className={
                                        researchOpen ? 'nc-chevron--open' : ''
                                    }
                                    aria-hidden="true"
                                />
                            </button>
                            {researchOpen && (
                                <div
                                    className="nc-research-panel"
                                    id="nc-research-panel"
                                >
                                    <div className="nc-research-panel-heading">
                                        <div>
                                            <span>RESEARCH HUB</span>
                                            <strong>
                                                Evaluasi dan bukti penelitian
                                            </strong>
                                        </div>
                                        <Link
                                            href="/admin/research"
                                            onClick={() =>
                                                setResearchOpen(false)
                                            }
                                        >
                                            Buka ringkasan
                                        </Link>
                                    </div>
                                    <div className="nc-research-grid">
                                        {researchMenu.map((item) => {
                                            const Icon = item.icon;
                                            const selected = pathMatches(
                                                currentPath,
                                                item,
                                            );
                                            return (
                                                <Link
                                                    key={item.href}
                                                    href={item.href}
                                                    className={
                                                        selected
                                                            ? 'nc-research-link nc-research-link--active'
                                                            : 'nc-research-link'
                                                    }
                                                    aria-current={
                                                        selected
                                                            ? 'page'
                                                            : undefined
                                                    }
                                                    onClick={() =>
                                                        setResearchOpen(false)
                                                    }
                                                >
                                                    <Icon
                                                        size={17}
                                                        strokeWidth={1.7}
                                                        aria-hidden="true"
                                                    />
                                                    <span>
                                                        <strong>
                                                            {item.label}
                                                        </strong>
                                                        <small>
                                                            {item.description}
                                                        </small>
                                                    </span>
                                                </Link>
                                            );
                                        })}
                                    </div>
                                </div>
                            )}
                        </div>
                    )}
                </nav>

                <div className="nc-header-actions">
                    {role === 'admin' && (
                        <Link href="/" className="nc-view-public">
                            Website publik
                        </Link>
                    )}
                    {account ? (
                        role === 'user' ? (
                            <NocturneProfileMenu account={account} />
                        ) : (
                            <>
                                <span
                                    className="nc-account"
                                    title={account.name || 'Akun'}
                                >
                                    <span className="nc-avatar">
                                        {(
                                            account.name?.trim().charAt(0) ||
                                            'U'
                                        ).toUpperCase()}
                                    </span>
                                    <span className="nc-account-name">
                                        {account.name || 'Akun'}
                                    </span>
                                </span>
                                <Link
                                    href="/logout"
                                    method="post"
                                    as="button"
                                    className="nc-logout"
                                    aria-label="Keluar"
                                >
                                    <LogOut size={16} aria-hidden="true" />
                                    <span>Keluar</span>
                                </Link>
                            </>
                        )
                    ) : (
                        <div className="nc-auth-actions">
                            <Link href="/login" className="nc-login">
                                Masuk
                            </Link>
                            <Link href="/register" className="nc-register">
                                Buat akun
                            </Link>
                        </div>
                    )}
                    <button
                        ref={mobileToggle}
                        type="button"
                        className="nc-mobile-toggle"
                        onClick={() => setMobileOpen((value) => !value)}
                        aria-label={mobileOpen ? 'Tutup menu' : 'Buka menu'}
                        aria-expanded={mobileOpen}
                        aria-controls="nc-mobile-nav-panel"
                    >
                        {mobileOpen ? (
                            <X size={21} aria-hidden="true" />
                        ) : (
                            <Menu size={21} aria-hidden="true" />
                        )}
                    </button>
                </div>
            </div>

            {mobileOpen && (
                <>
                    <button
                        className="nc-mobile-backdrop"
                        type="button"
                        aria-label="Tutup menu"
                        onClick={dismissMobile}
                    />
                    <div id="nc-mobile-nav-panel" className="nc-mobile-panel">
                        <nav aria-label="Navigasi utama NOCTURNE versi mobile">
                            {navItems(true)}
                        </nav>
                        {role === 'admin' && (
                            <section
                                className="nc-mobile-research"
                                aria-labelledby="nc-mobile-research-label"
                            >
                                <p id="nc-mobile-research-label">PENELITIAN</p>
                                <Link
                                    href="/admin/research"
                                    className={
                                        currentPath === '/admin/research'
                                            ? 'nc-research-mobile-link nc-research-mobile-link--active'
                                            : 'nc-research-mobile-link'
                                    }
                                    onClick={dismissMobile}
                                >
                                    <BookOpen size={16} aria-hidden="true" />
                                    <span>
                                        <strong>Research Hub</strong>
                                        <small>Ringkasan evaluasi</small>
                                    </span>
                                </Link>
                                {mobileResearchItems}
                            </section>
                        )}
                        {role === 'admin' && (
                            <Link
                                href="/"
                                className="nc-mobile-extra"
                                onClick={dismissMobile}
                            >
                                Website publik
                            </Link>
                        )}
                        {!account && (
                            <div className="nc-mobile-auth">
                                <Link href="/login" onClick={dismissMobile}>
                                    Masuk
                                </Link>
                                <Link href="/register" onClick={dismissMobile}>
                                    Buat akun
                                </Link>
                            </div>
                        )}
                    </div>
                </>
            )}
        </header>
    );
}
