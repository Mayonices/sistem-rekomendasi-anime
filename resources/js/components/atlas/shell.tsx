import React, { PropsWithChildren } from 'react';
import { Head, usePage } from '@inertiajs/react';
import NocturneHeader from '@/components/navigation/NocturneHeader';
import '../../../css/atlas.css';
import '../../../css/nocturne-refresh.css';
import '../../../css/nocturne-navigation.css';
import '../../../css/nocturne-foundation.css';

type SharedProps = { flash?: { success?: string } };

/** Layout publik: navbar menggunakan komponen yang SAMA dengan User/Admin. */
export default function Shell({
    children,
    title = 'Discover your next story',
}: PropsWithChildren<{ title?: string; mode?: 'public' | 'admin' }>) {
    const shared = usePage().props as SharedProps;
    return (
        <div className="atlas-app nc-public-page">
            <Head title={`${title} — NOCTURNE`} />
            <div className="atlas-noise" aria-hidden="true" />
            <NocturneHeader />
            {shared.flash?.success && (
                <div className="atlas-container">
                    <p className="flash-banner" role="status">
                        {shared.flash.success}
                    </p>
                </div>
            )}
            <main>{children}</main>
            <footer className="atlas-footer">
                <div className="atlas-container footer-content">
                    <div>
                        <strong>NOCTURNE</strong>
                        <span className="muted">
                            A curated universe for anime discovery.
                        </span>
                    </div>
                    <div className="footer-right">
                        <span>Laravel × Hybrid Filtering</span>
                        <span>© 2026 · NOCTURNE</span>
                    </div>
                </div>
            </footer>
        </div>
    );
}
