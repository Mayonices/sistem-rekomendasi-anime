-- Sistem Rekomendasi Anime | MySQL 8.4 / InnoDB / utf8mb4
-- Tujuan: skema mandiri untuk pengembangan Laravel + Inertia + React.
-- Keterangan:
-- (1) Jalankan pada database kosong untuk menghindari benturan dengan migrations Laravel.
-- (2) Jika memakai starter kit Laravel, terapkan struktur yang sama melalui migration,
--     dan JANGAN membuat tabel users/password_reset_tokens/sessions dua kali.
-- (3) Tabel bawaan Laravel untuk queue, cache, failed jobs dan migrations
--     tetap dibuat dengan php artisan migrate sesuai starter kit.
-- (4) Data publik WAJIB difilter is_published=1 AND is_adult=0
--     AND audience_rating IN ('GENERAL','TEEN') serta deleted_at IS NULL.

CREATE DATABASE IF NOT EXISTS anime_hybrid
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE anime_hybrid;

CREATE TABLE users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    username VARCHAR(50) NOT NULL,
    email VARCHAR(255) NOT NULL,
    email_verified_at TIMESTAMP NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','user') NOT NULL DEFAULT 'user',
    avatar_url VARCHAR(1024) NULL,
    bio VARCHAR(400) NULL,
    profile_visibility ENUM('private','public') NOT NULL DEFAULT 'private',
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    remember_token VARCHAR(100) NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    UNIQUE KEY uq_users_username (username),
    KEY idx_users_role_active (role, is_active)
) ENGINE=InnoDB;

CREATE TABLE password_reset_tokens (
    email VARCHAR(255) NOT NULL,
    token VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NULL,
    PRIMARY KEY (email)
) ENGINE=InnoDB;

CREATE TABLE sessions (
    id VARCHAR(255) NOT NULL,
    user_id BIGINT UNSIGNED NULL,
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    payload LONGTEXT NOT NULL,
    last_activity INTEGER NOT NULL,
    PRIMARY KEY (id),
    KEY idx_sessions_user_id (user_id),
    KEY idx_sessions_last_activity (last_activity),
    CONSTRAINT fk_sessions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE genres (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(110) NOT NULL,
    description VARCHAR(255) NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    PRIMARY KEY (id),
    UNIQUE KEY uq_genres_name (name),
    UNIQUE KEY uq_genres_slug (slug)
) ENGINE=InnoDB;

CREATE TABLE themes (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(110) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_themes_name (name),
    UNIQUE KEY uq_themes_slug (slug)
) ENGINE=InnoDB;

CREATE TABLE studios (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    slug VARCHAR(160) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_studios_slug (slug)
) ENGINE=InnoDB;

CREATE TABLE anime (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    source ENUM('manual','csv','anilist') NOT NULL DEFAULT 'manual',
    external_id VARCHAR(80) NULL,
    slug VARCHAR(220) NOT NULL,
    title_romaji VARCHAR(255) NOT NULL,
    title_english VARCHAR(255) NULL,
    title_native VARCHAR(255) NULL,
    synopsis TEXT NULL,
    format ENUM('TV','MOVIE','OVA','ONA','SPECIAL','MUSIC','UNKNOWN') NOT NULL DEFAULT 'UNKNOWN',
    release_status ENUM('FINISHED','RELEASING','NOT_YET_RELEASED','CANCELLED','UNKNOWN') NOT NULL DEFAULT 'UNKNOWN',
    season ENUM('WINTER','SPRING','SUMMER','FALL','UNKNOWN') NOT NULL DEFAULT 'UNKNOWN',
    season_year SMALLINT UNSIGNED NULL,
    episodes SMALLINT UNSIGNED NULL,
    duration_minutes SMALLINT UNSIGNED NULL,
    start_date DATE NULL,
    end_date DATE NULL,
    cover_url VARCHAR(1024) NULL,
    banner_url VARCHAR(1024) NULL,
    trailer_url VARCHAR(1024) NULL,
    external_score DECIMAL(4,2) NULL COMMENT 'Skala 0-10; hanya informasi sumber eksternal',
    community_rating DECIMAL(4,2) NULL COMMENT 'Rerata rating internal 1-10',
    community_rating_count INT UNSIGNED NOT NULL DEFAULT 0,
    external_popularity INT UNSIGNED NULL,
    audience_rating ENUM('GENERAL','TEEN','MATURE','UNKNOWN') NOT NULL DEFAULT 'UNKNOWN',
    is_adult BOOLEAN NOT NULL DEFAULT FALSE,
    is_published BOOLEAN NOT NULL DEFAULT FALSE,
    published_at TIMESTAMP NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_anime_slug (slug),
    UNIQUE KEY uq_anime_source_external (source, external_id),
    KEY idx_anime_public (is_published, is_adult, audience_rating, deleted_at),
    KEY idx_anime_season (season_year, season),
    KEY idx_anime_score (community_rating, community_rating_count),
    KEY idx_anime_updated (updated_at),
    FULLTEXT KEY ft_anime_titles_synopsis (title_romaji, title_english, synopsis),
    CONSTRAINT chk_anime_external_score CHECK (external_score IS NULL OR (external_score >= 0 AND external_score <= 10)),
    CONSTRAINT chk_anime_community_score CHECK (community_rating IS NULL OR (community_rating >= 1 AND community_rating <= 10))
) ENGINE=InnoDB;

CREATE TABLE anime_genres (
    anime_id BIGINT UNSIGNED NOT NULL,
    genre_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (anime_id, genre_id),
    KEY idx_anime_genres_genre (genre_id, anime_id),
    CONSTRAINT fk_ag_anime FOREIGN KEY (anime_id) REFERENCES anime(id) ON DELETE CASCADE,
    CONSTRAINT fk_ag_genre FOREIGN KEY (genre_id) REFERENCES genres(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE anime_themes (
    anime_id BIGINT UNSIGNED NOT NULL,
    theme_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (anime_id, theme_id),
    KEY idx_anime_themes_theme (theme_id, anime_id),
    CONSTRAINT fk_at_anime FOREIGN KEY (anime_id) REFERENCES anime(id) ON DELETE CASCADE,
    CONSTRAINT fk_at_theme FOREIGN KEY (theme_id) REFERENCES themes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE anime_studios (
    anime_id BIGINT UNSIGNED NOT NULL,
    studio_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (anime_id, studio_id),
    KEY idx_anime_studios_studio (studio_id, anime_id),
    CONSTRAINT fk_as_anime FOREIGN KEY (anime_id) REFERENCES anime(id) ON DELETE CASCADE,
    CONSTRAINT fk_as_studio FOREIGN KEY (studio_id) REFERENCES studios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE user_genre_preferences (
    user_id BIGINT UNSIGNED NOT NULL,
    genre_id BIGINT UNSIGNED NOT NULL,
    preference_weight DECIMAL(3,2) NOT NULL DEFAULT 1.00,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, genre_id),
    KEY idx_ugp_genre (genre_id),
    CONSTRAINT fk_ugp_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_ugp_genre FOREIGN KEY (genre_id) REFERENCES genres(id) ON DELETE CASCADE,
    CONSTRAINT chk_ugp_weight CHECK (preference_weight >= 0 AND preference_weight <= 1)
) ENGINE=InnoDB;

CREATE TABLE user_ratings (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    anime_id BIGINT UNSIGNED NOT NULL,
    rating TINYINT UNSIGNED NOT NULL COMMENT 'Skala eksplisit 1-10, bilangan bulat',
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_ratings_user_anime (user_id, anime_id),
    KEY idx_ratings_anime (anime_id, rating),
    CONSTRAINT fk_rating_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_rating_anime FOREIGN KEY (anime_id) REFERENCES anime(id) ON DELETE CASCADE,
    CONSTRAINT chk_rating_1_10 CHECK (rating BETWEEN 1 AND 10)
) ENGINE=InnoDB;

CREATE TABLE user_anime_lists (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    anime_id BIGINT UNSIGNED NOT NULL,
    status ENUM('planned','watching','completed','on_hold','dropped') NOT NULL DEFAULT 'planned',
    started_at DATE NULL,
    completed_at DATE NULL,
    personal_notes TEXT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_list_user_anime (user_id, anime_id),
    KEY idx_list_user_status (user_id, status),
    KEY idx_list_anime (anime_id),
    CONSTRAINT fk_list_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_list_anime FOREIGN KEY (anime_id) REFERENCES anime(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE user_favorites (
    user_id BIGINT UNSIGNED NOT NULL,
    anime_id BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, anime_id),
    KEY idx_favorites_anime (anime_id),
    CONSTRAINT fk_fav_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_fav_anime FOREIGN KEY (anime_id) REFERENCES anime(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE user_interactions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    anime_id BIGINT UNSIGNED NULL,
    event_type ENUM('detail_view','recommendation_click','favorite_add','list_add','search_click') NOT NULL,
    event_context ENUM('home','browse','search','detail','recommendations','profile') NULL,
    metadata_json JSON NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_interactions_user_time (user_id, created_at),
    KEY idx_interactions_anime_event (anime_id, event_type),
    CONSTRAINT fk_interaction_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_interaction_anime FOREIGN KEY (anime_id) REFERENCES anime(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE user_anime_feedback (
    user_id BIGINT UNSIGNED NOT NULL,
    anime_id BIGINT UNSIGNED NOT NULL,
    feedback ENUM('not_interested','hide') NOT NULL DEFAULT 'not_interested',
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, anime_id),
    KEY idx_feedback_anime (anime_id),
    CONSTRAINT fk_feedback_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_feedback_anime FOREIGN KEY (anime_id) REFERENCES anime(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE anime_feature_vectors (
    anime_id BIGINT UNSIGNED NOT NULL,
    model_version VARCHAR(40) NOT NULL,
    features_json JSON NOT NULL COMMENT 'Sparse TF-IDF: {"token": weight}; bukan seluruh dataset',
    calculated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (anime_id, model_version),
    CONSTRAINT fk_vector_anime FOREIGN KEY (anime_id) REFERENCES anime(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE anime_similarities (
    anime_id BIGINT UNSIGNED NOT NULL,
    similar_anime_id BIGINT UNSIGNED NOT NULL,
    model_version VARCHAR(40) NOT NULL,
    similarity DECIMAL(8,6) NOT NULL,
    calculated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (anime_id, similar_anime_id, model_version),
    KEY idx_anime_similar_lookup (anime_id, model_version, similarity),
    CONSTRAINT fk_anime_sim_a FOREIGN KEY (anime_id) REFERENCES anime(id) ON DELETE CASCADE,
    CONSTRAINT fk_anime_sim_b FOREIGN KEY (similar_anime_id) REFERENCES anime(id) ON DELETE CASCADE,
    CONSTRAINT chk_anime_similarity CHECK (similarity >= 0 AND similarity <= 1)
) ENGINE=InnoDB;

CREATE TABLE user_similarities (
    user_a_id BIGINT UNSIGNED NOT NULL,
    user_b_id BIGINT UNSIGNED NOT NULL,
    model_version VARCHAR(40) NOT NULL,
    similarity DECIMAL(8,6) NOT NULL,
    common_ratings SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    calculated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_a_id, user_b_id, model_version),
    KEY idx_user_sim_reverse (user_b_id, model_version, similarity),
    CONSTRAINT fk_user_sim_a FOREIGN KEY (user_a_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_user_sim_b FOREIGN KEY (user_b_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT chk_user_similarity CHECK (similarity >= -1 AND similarity <= 1)
) ENGINE=InnoDB;

CREATE TABLE model_runs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    model_version VARCHAR(40) NOT NULL,
    run_type ENUM('rebuild_vectors','rebuild_similarities','generate_recommendations','evaluation') NOT NULL,
    status ENUM('pending','running','completed','failed') NOT NULL DEFAULT 'pending',
    initiated_by BIGINT UNSIGNED NULL,
    configuration_json JSON NULL,
    summary_json JSON NULL,
    error_message TEXT NULL,
    started_at TIMESTAMP NULL,
    completed_at TIMESTAMP NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_model_runs_type_created (run_type, created_at),
    KEY idx_model_runs_status (status),
    CONSTRAINT fk_run_admin FOREIGN KEY (initiated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE recommendations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    anime_id BIGINT UNSIGNED NOT NULL,
    model_run_id BIGINT UNSIGNED NULL,
    recommendation_source ENUM('hybrid','collaborative','content','popular') NOT NULL,
    cf_score DECIMAL(8,6) NULL COMMENT 'Sudah dinormalisasi ke [0,1]',
    cb_score DECIMAL(8,6) NULL COMMENT 'Cosine similarity ke [0,1]',
    cf_weight DECIMAL(5,4) NOT NULL DEFAULT 0.0000,
    final_score DECIMAL(8,6) NOT NULL,
    rank_position SMALLINT UNSIGNED NOT NULL,
    reason_json JSON NULL,
    generated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_recommend_user_anime (user_id, anime_id),
    UNIQUE KEY uq_recommend_user_rank (user_id, rank_position),
    KEY idx_recommend_anime (anime_id),
    KEY idx_recommend_run (model_run_id),
    CONSTRAINT fk_rec_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_rec_anime FOREIGN KEY (anime_id) REFERENCES anime(id) ON DELETE CASCADE,
    CONSTRAINT fk_rec_run FOREIGN KEY (model_run_id) REFERENCES model_runs(id) ON DELETE SET NULL,
    CONSTRAINT chk_rec_cf_score CHECK (cf_score IS NULL OR (cf_score >= 0 AND cf_score <= 1)),
    CONSTRAINT chk_rec_cb_score CHECK (cb_score IS NULL OR (cb_score >= 0 AND cb_score <= 1)),
    CONSTRAINT chk_rec_weight CHECK (cf_weight >= 0 AND cf_weight <= 1),
    CONSTRAINT chk_rec_final CHECK (final_score >= 0 AND final_score <= 1)
) ENGINE=InnoDB;

CREATE TABLE model_evaluations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    model_run_id BIGINT UNSIGNED NOT NULL,
    strategy ENUM('ubcf','cbf','hybrid','popularity') NOT NULL,
    data_split VARCHAR(80) NOT NULL COMMENT 'Contoh: time_based_80_20',
    sample_users INT UNSIGNED NOT NULL,
    sample_ratings INT UNSIGNED NOT NULL,
    metrics_json JSON NOT NULL COMMENT 'MAE, RMSE, Precision@10, Recall@10, NDCG@10, coverage',
    evaluated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_evals_run_strategy (model_run_id, strategy),
    CONSTRAINT fk_eval_run FOREIGN KEY (model_run_id) REFERENCES model_runs(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE anime_import_batches (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    imported_by BIGINT UNSIGNED NULL,
    source ENUM('csv','anilist','manual') NOT NULL,
    filename VARCHAR(255) NULL,
    status ENUM('pending','running','completed','partial','failed') NOT NULL DEFAULT 'pending',
    total_rows INT UNSIGNED NOT NULL DEFAULT 0,
    inserted_rows INT UNSIGNED NOT NULL DEFAULT 0,
    updated_rows INT UNSIGNED NOT NULL DEFAULT 0,
    rejected_rows INT UNSIGNED NOT NULL DEFAULT 0,
    error_details_json JSON NULL,
    started_at TIMESTAMP NULL,
    completed_at TIMESTAMP NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_imports_status_created (status, created_at),
    CONSTRAINT fk_import_admin FOREIGN KEY (imported_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE site_settings (
    setting_key VARCHAR(100) NOT NULL,
    setting_value JSON NOT NULL,
    updated_by BIGINT UNSIGNED NULL,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (setting_key),
    CONSTRAINT fk_site_setting_admin FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE admin_audit_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    admin_user_id BIGINT UNSIGNED NULL,
    action VARCHAR(100) NOT NULL,
    entity_type VARCHAR(100) NULL,
    entity_id BIGINT UNSIGNED NULL,
    changes_json JSON NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_audit_admin_time (admin_user_id, created_at),
    KEY idx_audit_entity (entity_type, entity_id),
    CONSTRAINT fk_audit_admin FOREIGN KEY (admin_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Contoh master data aman untuk pengembangan; bukan dataset anime lengkap.
INSERT INTO genres (name, slug) VALUES
 ('Action','action'),('Adventure','adventure'),('Comedy','comedy'),
 ('Drama','drama'),('Fantasy','fantasy'),('Mystery','mystery'),
 ('Sci-Fi','sci-fi'),('Slice of Life','slice-of-life'),
 ('Sports','sports'),('Supernatural','supernatural');

INSERT INTO site_settings (setting_key, setting_value) VALUES
 ('recommendation_config', JSON_OBJECT('neighbors_k',20,'min_common_ratings',3,
                                      'shrinkage_lambda',10,'base_cf_weight',0.6,
                                      'minimum_ratings_for_full_cf',10,
                                      'minimum_neighbors_for_full_cf',5,'top_n',20)),
 ('public_catalog_config', JSON_OBJECT('exclude_adult',true,'allowed_audience_ratings',JSON_ARRAY('GENERAL','TEEN')));

-- Catatan operasional:
-- - Perhitungan CF/CBF/Hybrid dikerjakan di service/job Laravel, bukan SQL trigger.
-- - Tabel similarity dapat diisi searah/dua arah, konsisten dengan implementasi;
--   pasangan user_a_id dan user_b_id sebaiknya disimpan sekali dengan id terkecil di user_a_id.
-- - Regenerasi recommendations dilakukan per user dalam TRANSAKSI:
--   DELETE rekomendasi lama, INSERT hasil baru, COMMIT. Pertahankan snapshot/hasil terakhir
--   jika job baru gagal, agar tidak ada downtime rekomendasi.
-- - Saat deploy, gunakan migrations Laravel sebagai sumber kebenaran skema.

-- Kompatibilitas autentikasi Fortify Laravel 13 React Starter Kit.
-- User model menyimpan secret/recovery 2FA terenkripsi pada level Eloquent.
ALTER TABLE users ADD COLUMN two_factor_secret TEXT NULL;
ALTER TABLE users ADD COLUMN two_factor_recovery_codes TEXT NULL;
ALTER TABLE users ADD COLUMN two_factor_confirmed_at TIMESTAMP NULL;
