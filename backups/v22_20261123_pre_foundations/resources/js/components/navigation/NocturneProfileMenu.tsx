import { useEffect, useRef, useState } from 'react';
import { Link } from '@inertiajs/react';
import { Bookmark, ChevronDown, Heart, LayoutDashboard, LogOut, Settings2, Sparkles, Star } from 'lucide-react';
import '../../../css/nocturne-user-experience.css';

type Account = { id?: number; name?: string; role?: string };

export default function NocturneProfileMenu({ account }: { account: Account }) {
    const [open, setOpen] = useState(false);
    const root = useRef<HTMLDivElement>(null);

    useEffect(() => {
        if (!open) return;
        const closeOutside = (event: MouseEvent) => {
            if (!root.current?.contains(event.target as Node)) setOpen(false);
        };
        const closeEscape = (event: KeyboardEvent) => {
            if (event.key === 'Escape') setOpen(false);
        };
        document.addEventListener('pointerdown', closeOutside);
        document.addEventListener('keydown', closeEscape);
        return () => {
            document.removeEventListener('pointerdown', closeOutside);
            document.removeEventListener('keydown', closeEscape);
        };
    }, [open]);

    const dismiss = () => setOpen(false);
    const initial = (account.name?.trim().charAt(0) || 'U').toUpperCase();
    return <div ref={root} className="nux-profile">
        <button className="nc-account nux-profile-trigger" type="button" onClick={() => setOpen((value) => !value)} aria-label="Buka menu akun" aria-expanded={open} aria-controls="nux-profile-panel">
            <span className="nc-avatar">{initial}</span>
            <span className="nc-account-name">{account.name || 'Pengguna'}</span>
            <ChevronDown size={15} className={open ? 'nux-chevron-open' : ''}/>
        </button>
        {open && <div className="nux-profile-panel" id="nux-profile-panel">
            <div className="nux-profile-heading"><span className="nux-profile-avatar">{initial}</span><div><strong>{account.name || 'Pengguna'}</strong><small>Akun pengguna NOCTURNE</small></div></div>
            <p className="nux-menu-label">RUANG PERSONAL</p>
            <Link href="/user/dashboard" onClick={dismiss}><LayoutDashboard size={16}/>Dashboard</Link>
            <Link href="/me/recommendations" onClick={dismiss}><Sparkles size={16}/>Rekomendasi saya</Link>
            <Link href="/user/rating-center" onClick={dismiss}><Star size={16}/>Rating Center</Link>
            <Link href="/me" onClick={dismiss}><Bookmark size={16}/>Daftar tontonan</Link>
            <Link href="/me" onClick={dismiss}><Heart size={16}/>Favorit & preferensi</Link>
            <div className="nux-profile-divider"/>
            <Link href="/settings/profile" onClick={dismiss}><Settings2 size={16}/>Pengaturan akun</Link>
            <Link href="/logout" method="post" as="button" className="nux-profile-logout" onClick={dismiss}><LogOut size={16}/>Keluar</Link>
        </div>}
    </div>;
}
