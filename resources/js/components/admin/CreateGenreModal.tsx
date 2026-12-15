import React, { FormEvent, useEffect, useRef } from 'react';
import { useForm } from '@inertiajs/react';
import { Check, Layers3, Plus, X } from 'lucide-react';
import '../../../css/nocturne-genre-modal.css';

type Props = { onClose: () => void; onCreated: (name: string) => void };

/** Modal tambah genre: validasi server, anti-duplikat dan tanpa reload manual. */
export default function CreateGenreModal({ onClose, onCreated }: Props) {
    const inputRef = useRef<HTMLInputElement>(null);
    const { data, setData, post, processing, errors, clearErrors, reset } = useForm({ name: '' });

    useEffect(() => {
        inputRef.current?.focus();
        const keydown = (event: KeyboardEvent) => {
            if (event.key === 'Escape' && !processing) onClose();
        };
        document.addEventListener('keydown', keydown);
        return () => document.removeEventListener('keydown', keydown);
    }, [onClose, processing]);

    const close = () => {
        if (processing) return;
        clearErrors();
        onClose();
    };

    const save = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        const cleaned = data.name.trim().replace(/\s+/g, ' ');
        if (!cleaned || processing) return;
        post('/admin/anime/genres', {
            preserveScroll: true,
            onSuccess: () => {
                reset();
                onCreated(cleaned);
            },
        });
    };

    return (
        <div className="ngm-overlay" onMouseDown={(e) => { if (e.target === e.currentTarget) close(); }}>
            <section className="ngm-dialog" role="dialog" aria-modal="true" aria-labelledby="ngm-title" aria-describedby="ngm-description">
                <div className="ngm-top">
                    <div className="ngm-icon"><Layers3 size={23}/></div>
                    <button type="button" className="ngm-close" aria-label="Tutup popup tambah genre" disabled={processing} onClick={close}><X size={19}/></button>
                </div>
                <div className="ngm-eyebrow">ADMIN / KATALOG ANIME</div>
                <h2 id="ngm-title">Tambah <em>genre.</em></h2>
                <p className="ngm-desc" id="ngm-description">Tambahkan kategori baru untuk mengelompokkan anime dan membantu proses Content-Based Filtering.</p>
                <form onSubmit={save} noValidate>
                    <label htmlFor="ngm-name" className="ngm-label">Nama genre <span>*</span></label>
                    <input
                        id="ngm-name"
                        ref={inputRef}
                        className={`ngm-input${errors.name ? ' ngm-input--error' : ''}`}
                        type="text"
                        maxLength={100}
                        placeholder="Contoh: Isekai"
                        value={data.name}
                        onChange={(e) => { clearErrors('name'); setData('name', e.target.value); }}
                        aria-invalid={Boolean(errors.name)}
                        aria-describedby={errors.name ? 'ngm-name-error' : 'ngm-name-hint'}
                        disabled={processing}
                        autoComplete="off"
                        required
                    />
                    {errors.name ? <p id="ngm-name-error" role="alert" className="ngm-error">{errors.name}</p> :
                        <p id="ngm-name-hint" className="ngm-hint"><Check size={14}/> Contoh: Isekai, Psychological, Slice of Life</p>}
                    <div className="ngm-actions">
                        <button type="button" className="ngm-cancel" disabled={processing} onClick={close}>Batal</button>
                        <button type="submit" className="ngm-submit" disabled={processing || data.name.trim().length < 2}>
                            <Plus size={17}/>{processing ? 'Menyimpan...' : 'Simpan Genre'}
                        </button>
                    </div>
                </form>
            </section>
        </div>
    );
}
