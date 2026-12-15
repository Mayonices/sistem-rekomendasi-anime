import React, { FormEvent, useEffect, useRef, useState } from 'react';
import { Link, useForm } from '@inertiajs/react';
import AdminLayout from '@/layouts/AdminLayout';
import type { Anime, Genre } from '@/components/atlas/types';
import '../../../../css/nocturne-local-images.css';

type AnimeFormProps = {
    anime: (Anime & { genre_ids?: number[] }) | null;
    genres: Genre[];
};

export default function AnimeForm({ anime, genres }: AnimeFormProps) {
    const editing = Boolean(anime);
    const { data, setData, post, processing, progress, errors } = useForm({
        _method: editing ? 'put' : 'post',
        title_romaji: anime?.title_romaji || '',
        title_english: anime?.title_english || '',
        synopsis: anime?.synopsis || '',
        cover_url: anime?.cover_url || '',
        banner_url: anime?.banner_url || '',
        cover_file: null as File | null,
        banner_file: null as File | null,
        format: anime?.format || 'TV',
        season_year: anime?.season_year || '',
        episodes: anime?.episodes || '',
        audience_rating: anime?.audience_rating || 'TEEN',
        is_adult: Boolean(anime?.is_adult),
        is_published: Boolean(anime?.is_published),
        genre_ids: (anime?.genres || []).map((genre) => genre.id),
    });

    const [coverPreview, setCoverPreview] = useState(anime?.cover_url || '');
    const [bannerPreview, setBannerPreview] = useState(anime?.banner_url || '');
    const coverObjectUrl = useRef<string | null>(null);
    const bannerObjectUrl = useRef<string | null>(null);

    useEffect(() => () => {
        if (coverObjectUrl.current) URL.revokeObjectURL(coverObjectUrl.current);
        if (bannerObjectUrl.current) URL.revokeObjectURL(bannerObjectUrl.current);
    }, []);

    const setImageFile = (kind: 'cover' | 'banner', file: File | null) => {
        if (kind === 'cover') {
            if (coverObjectUrl.current) URL.revokeObjectURL(coverObjectUrl.current);
            coverObjectUrl.current = file ? URL.createObjectURL(file) : null;
            setCoverPreview(coverObjectUrl.current || data.cover_url);
            setData('cover_file', file);
        } else {
            if (bannerObjectUrl.current) URL.revokeObjectURL(bannerObjectUrl.current);
            bannerObjectUrl.current = file ? URL.createObjectURL(file) : null;
            setBannerPreview(bannerObjectUrl.current || data.banner_url);
            setData('banner_file', file);
        }
    };

    const toggle = (id: number) => setData('genre_ids', data.genre_ids.includes(id)
        ? data.genre_ids.filter((value) => value !== id)
        : [...data.genre_ids, id]);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        // Laravel uses _method=put for multipart updates, so files are not dropped by a PUT body.
        post(editing ? `/admin/anime/${anime?.slug}` : '/admin/anime', {
            forceFormData: true,
            preserveScroll: 'errors',
        });
    };

    return <AdminLayout title={editing ? 'Edit anime' : 'Tambah anime'}>
        <div className="atlas-container page-space">
            <p className="eyebrow">ADMIN / EDITOR</p>
            <div className="page-title-row"><h1>{editing ? 'Edit' : 'Tambah'} <em>anime.</em></h1><Link href="/admin/anime" className="text-link">← Kembali</Link></div>
            <form className="editor-layout" onSubmit={submit} encType="multipart/form-data">
                <section className="panel"><h2>Informasi utama</h2>
                    <label className="field">Judul Romaji *<input required value={data.title_romaji} onChange={(event) => setData('title_romaji', event.target.value)} />{errors.title_romaji && <small className="error">{errors.title_romaji}</small>}</label>
                    <label className="field">Judul Inggris<input value={data.title_english} onChange={(event) => setData('title_english', event.target.value)} /></label>
                    <label className="field">Sinopsis<textarea rows={7} value={data.synopsis} onChange={(event) => setData('synopsis', event.target.value)} /></label>

                    <div className="nli-upload-grid">
                        <div className="nli-upload-panel">
                            <div className="nli-image-frame nli-cover-frame">{coverPreview ? <img src={coverPreview} alt="Pratinjau cover anime" /> : <div className="nli-placeholder">Cover belum dipilih</div>}</div>
                            <label className="field">Upload cover (JPG / PNG / WebP, maks. 2 MB)
                                <input type="file" accept="image/jpeg,image/png,image/webp" onChange={(event) => setImageFile('cover', event.target.files?.[0] ?? null)} />
                            </label>
                            {errors.cover_file && <small className="error">{errors.cover_file}</small>}
                            <label className="field">Atau Cover URL (HTTPS, opsional)
                                <input value={data.cover_url} onChange={(event) => { setData('cover_url', event.target.value); if (!data.cover_file) setCoverPreview(event.target.value); }} placeholder="https://... atau URL lokal tersimpan" />
                            </label>
                            {errors.cover_url && <small className="error">{errors.cover_url}</small>}
                        </div>
                        <div className="nli-upload-panel">
                            <div className="nli-image-frame nli-banner-frame">{bannerPreview ? <img src={bannerPreview} alt="Pratinjau banner anime" /> : <div className="nli-placeholder">Banner belum dipilih</div>}</div>
                            <label className="field">Upload banner (JPG / PNG / WebP, maks. 2 MB)
                                <input type="file" accept="image/jpeg,image/png,image/webp" onChange={(event) => setImageFile('banner', event.target.files?.[0] ?? null)} />
                            </label>
                            {errors.banner_file && <small className="error">{errors.banner_file}</small>}
                            <label className="field">Atau Banner URL (HTTPS, opsional)
                                <input value={data.banner_url} onChange={(event) => { setData('banner_url', event.target.value); if (!data.banner_file) setBannerPreview(event.target.value); }} placeholder="https://... atau URL lokal tersimpan" />
                            </label>
                            {errors.banner_url && <small className="error">{errors.banner_url}</small>}
                        </div>
                    </div>
                    <p className="nli-upload-hint">File tersimpan lokal di server NOCTURNE, tidak memerlukan akses internet. Jika memilih file, file akan mengutamakan nilai URL.</p>
                    <div className="three-fields"><label className="field">Format<select value={data.format} onChange={(event) => setData('format', event.target.value)}>{['TV','MOVIE','OVA','ONA','SPECIAL','MUSIC','UNKNOWN'].map((value) => <option key={value}>{value}</option>)}</select></label>
                        <label className="field">Tahun<input type="number" min="1950" max="2100" value={data.season_year} onChange={(event) => setData('season_year', event.target.value ? Number(event.target.value) : '')} /></label>
                        <label className="field">Episode<input type="number" min="1" value={data.episodes} onChange={(event) => setData('episodes', event.target.value ? Number(event.target.value) : '')} /></label></div>
                </section>
                <section className="panel"><h2>Publikasi & kategori</h2>
                    <label className="field">Rating usia<select value={data.audience_rating} onChange={(event) => setData('audience_rating', event.target.value)}><option value="GENERAL">General</option><option value="TEEN">Teen</option><option value="MATURE">Mature</option><option value="UNKNOWN">Unknown</option></select></label>
                    <label className="check-line"><input type="checkbox" checked={data.is_adult} onChange={(event) => setData('is_adult', event.target.checked)} /> Tandai konten dewasa</label>
                    <label className="check-line"><input type="checkbox" checked={data.is_published} onChange={(event) => setData('is_published', event.target.checked)} /> Publikasikan</label>
                    <p className="muted">Katalog publik mengecualikan konten dewasa dan rating MATURE / UNKNOWN.</p>
                    <p className="field-heading">Genre</p><div className="genre-selector">{genres.map((genre) => <button type="button" key={genre.id} onClick={() => toggle(genre.id)} className={`genre-choice ${data.genre_ids.includes(genre.id) ? 'selected' : ''}`}>{genre.name}</button>)}</div>
                    {progress && <p className="nli-upload-hint">Mengunggah gambar: {progress.percentage}%</p>}
                    <div className="editor-actions"><button type="submit" className="atlas-button" disabled={processing}>{processing ? 'Menyimpan...' : 'Simpan anime ↗'}</button></div>
                    {Object.keys(errors).length > 0 && <p className="error">Periksa isian yang belum valid.</p>}
                </section>
            </form>
        </div>
    </AdminLayout>;
}
