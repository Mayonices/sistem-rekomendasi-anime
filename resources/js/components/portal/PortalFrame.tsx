import React, { PropsWithChildren } from 'react';
import { Head, usePage } from '@inertiajs/react';
import NocturneHeader from '@/components/navigation/NocturneHeader';
import '../../../css/atlas.css';
import '../../../css/portals.css';
import '../../../css/nocturne-refresh.css';
import '../../../css/nocturne-topnav.css';
import '../../../css/nocturne-navigation.css';
import '../../../css/nocturne-foundation.css';

type PortalRole = 'user' | 'admin';
type SharedProps = {
    flash?: { success?: string };
    errors?: Record<string, string | string[]>;
};

/** User & Admin tetap menggunakan layout kontennya masing-masing, header satu sumber. */
export default function PortalFrame({
    children,
    role,
    title,
}: PropsWithChildren<{ role: PortalRole; title: string }>) {
    const shared = usePage().props as SharedProps;
    return (
        <div
            className={`atlas-app noct-portal noct-portal--${role} noct-portal--topnav`}
        >
            <Head title={`${title} · NOCTURNE`} />
            <a className="noct-skip" href="#noct-main">
                Langsung ke konten
            </a>
            <div className="noct-full-workspace">
                <NocturneHeader role={role} />
                <main id="noct-main" className="noct-content noct-content-wide">
                    {shared.flash?.success && (
                        <div role="status" className="noct-toast">
                            {shared.flash.success}
                        </div>
                    )}
                    {shared.errors && Object.keys(shared.errors).length > 0 && (
                        <div role="alert" className="noct-error">
                            {Object.values(shared.errors).flat().join(' · ')}
                        </div>
                    )}
                    {children}
                </main>
                <footer className="noct-topnav-footer">
                    <span>© 2026 NOCTURNE</span>
                    <span>
                        {role === 'admin'
                            ? 'Pengelolaan dan evaluasi sistem'
                            : 'Jelajahi · Simpan · Temukan'}
                    </span>
                </footer>
            </div>
        </div>
    );
}
