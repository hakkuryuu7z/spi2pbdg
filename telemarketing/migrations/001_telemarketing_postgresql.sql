-- ============================================================================
-- MIGRATION 001: MODUL TELEMARKETING MEMBER SPI - GUDANGMR (CABANG 2H)
-- Target DBMS: PostgreSQL 15+ (Schema operasional terpisah / public)
-- Catatan Audit:
--   User 'edp' pada spibdg2h bersifat READ-ONLY (has_schema_privilege CREATE = NO).
--   Jalankan script ini oleh DBA/Superuser jika ingin memindahkan tabel operasional
--   dari SQLite lokal (telemarketing/storage/telemarketing.sqlite) ke PostgreSQL.
--   Tabel master existing (tbmaster_customer, tbtr_jualheader, tbtr_obi_h, dll)
--   TIDAK diubah atau diduplikasi. Relasi menggunakan cus_kodemember.
-- ============================================================================

CREATE SCHEMA IF NOT EXISTS telemarketing;

-- 1. Konfigurasi Kriteria, Target & Parameter Operasional
CREATE TABLE IF NOT EXISTS telemarketing.tm_settings (
    setting_key        VARCHAR(64) PRIMARY KEY,
    setting_value      TEXT NOT NULL,
    description        TEXT,
    updated_by         VARCHAR(64),
    updated_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- 2. Profil Tambahan Member (Non-duplikat Master; relasi ke tbmaster_customer.cus_kodemember)
CREATE TABLE IF NOT EXISTS telemarketing.tm_member_profiles (
    cus_kodemember     VARCHAR(32) PRIMARY KEY,
    alt_phone          VARCHAR(40),
    alt_contact_name   VARCHAR(100),
    store_needs        TEXT,
    preferred_call_day VARCHAR(40),
    preferred_call_time VARCHAR(40),
    tele_status        VARCHAR(32) DEFAULT 'normal',
    is_target_priority SMALLINT NOT NULL DEFAULT 0,
    custom_min_target  NUMERIC(15,2),
    notes              TEXT,
    updated_by         VARCHAR(64),
    updated_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- 3. Log Aktivitas Telemarketing (Telepon / WhatsApp / Follow-up)
CREATE TABLE IF NOT EXISTS telemarketing.tm_activities (
    id                 BIGSERIAL PRIMARY KEY,
    idempotency_key    VARCHAR(64) UNIQUE,
    cus_kodemember     VARCHAR(32) NOT NULL,
    contact_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    agent_name         VARCHAR(80) NOT NULL,
    channel            VARCHAR(32) NOT NULL DEFAULT 'telepon',
    contact_status     VARCHAR(40) NOT NULL,
    summary            TEXT NOT NULL,
    promo_offered      VARCHAR(255),
    promo_code         VARCHAR(64),
    product_offered    VARCHAR(255),
    member_response    VARCHAR(64),
    obstacle           VARCHAR(120),
    order_potential    NUMERIC(15,2) NOT NULL DEFAULT 0,
    linked_nopb        VARCHAR(64),
    followup_date      DATE,
    followup_done      SMALLINT NOT NULL DEFAULT 0,
    notes              TEXT,
    created_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_tm_act_member ON telemarketing.tm_activities (cus_kodemember, contact_at DESC);
CREATE INDEX IF NOT EXISTS idx_tm_act_date ON telemarketing.tm_activities (contact_at DESC);
CREATE INDEX IF NOT EXISTS idx_tm_act_status ON telemarketing.tm_activities (contact_status);
CREATE INDEX IF NOT EXISTS idx_tm_act_followup ON telemarketing.tm_activities (followup_date) WHERE followup_done = 0;
CREATE INDEX IF NOT EXISTS idx_tm_act_agent ON telemarketing.tm_activities (agent_name, contact_at DESC);
CREATE INDEX IF NOT EXISTS idx_tm_act_nopb ON telemarketing.tm_activities (linked_nopb) WHERE linked_nopb IS NOT NULL;

-- 4. Log Penyampaian Promo & Edukasi Produk
CREATE TABLE IF NOT EXISTS telemarketing.tm_promo_logs (
    id                 BIGSERIAL PRIMARY KEY,
    idempotency_key    VARCHAR(64) UNIQUE,
    activity_id        BIGINT REFERENCES telemarketing.tm_activities(id) ON DELETE SET NULL,
    cus_kodemember     VARCHAR(32) NOT NULL,
    promo_source       VARCHAR(32) NOT NULL DEFAULT 'manual',
    promo_code         VARCHAR(64),
    promo_name         VARCHAR(200) NOT NULL,
    promo_period_start DATE,
    promo_period_end   DATE,
    plu                VARCHAR(32),
    product_name       VARCHAR(200),
    promo_info         TEXT,
    target_segment     VARCHAR(80),
    delivered_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    agent_name         VARCHAR(80) NOT NULL,
    member_response    VARCHAR(40) NOT NULL DEFAULT 'disampaikan',
    interest_level     VARCHAR(32) NOT NULL DEFAULT 'sedang',
    followup_date      DATE,
    linked_nopb        VARCHAR(64),
    notes              TEXT,
    created_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_tm_promo_member ON telemarketing.tm_promo_logs (cus_kodemember, delivered_at DESC);
CREATE INDEX IF NOT EXISTS idx_tm_promo_date ON telemarketing.tm_promo_logs (delivered_at DESC);
CREATE INDEX IF NOT EXISTS idx_tm_promo_code ON telemarketing.tm_promo_logs (promo_code);
CREATE INDEX IF NOT EXISTS idx_tm_promo_plu ON telemarketing.tm_promo_logs (plu);

-- 5. Keluhan & Masukan Member beserta Tindak Lanjut
CREATE TABLE IF NOT EXISTS telemarketing.tm_complaints (
    id                 BIGSERIAL PRIMARY KEY,
    idempotency_key    VARCHAR(64) UNIQUE,
    ticket_no          VARCHAR(32) UNIQUE NOT NULL,
    cus_kodemember     VARCHAR(32) NOT NULL,
    reported_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    complaint_text     TEXT NOT NULL,
    category           VARCHAR(64) NOT NULL,
    agent_name         VARCHAR(80) NOT NULL,
    related_dept       VARCHAR(80) NOT NULL,
    priority           VARCHAR(24) NOT NULL DEFAULT 'sedang',
    status             VARCHAR(32) NOT NULL DEFAULT 'baru',
    followup_action    TEXT,
    target_due_date    DATE,
    resolved_at        TIMESTAMP,
    resolution_notes   TEXT,
    created_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_tm_comp_member ON telemarketing.tm_complaints (cus_kodemember, reported_at DESC);
CREATE INDEX IF NOT EXISTS idx_tm_comp_status ON telemarketing.tm_complaints (status, target_due_date);
CREATE INDEX IF NOT EXISTS idx_tm_comp_date ON telemarketing.tm_complaints (reported_at DESC);

-- 6. Riwayat Pertanyaan & Output AI Analyst (Audit Trail)
CREATE TABLE IF NOT EXISTS telemarketing.tm_ai_logs (
    id                 BIGSERIAL PRIMARY KEY,
    requested_by       VARCHAR(80),
    period_start       DATE,
    period_end         DATE,
    question           TEXT NOT NULL,
    data_snapshot_json TEXT NOT NULL,
    ai_response        TEXT NOT NULL,
    mode               VARCHAR(32) NOT NULL DEFAULT 'deterministic',
    model_name         VARCHAR(64),
    created_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Seed Default Konfigurasi (Target minimal belanja = 0 artinya belum ditetapkan perusahaan)
INSERT INTO telemarketing.tm_settings (setting_key, setting_value, description) VALUES
    ('member_scope', 'all_2h', 'Cakupan member target: all_2h (semua Member Merah 2H) atau spi_only (cus_flag_spi = Y)'),
    ('daily_contact_target', '30', 'Target jumlah kontak telemarketing per hari kerja'),
    ('daily_order_target', '10', 'Target jumlah order terkonfirmasi per hari kerja'),
    ('min_monthly_spend', '0', 'Ketentuan minimal belanja bulanan (Rp). Isi 0 jika belum ditetapkan perusahaan.'),
    ('active_max_days', '14', 'Batas hari transaksi terakhir untuk klasifikasi Aktif'),
    ('attention_max_days', '30', 'Batas hari transaksi terakhir untuk klasifikasi Perlu Perhatian'),
    ('inactive_min_days', '31', 'Minimal hari tidak belanja untuk klasifikasi Tidak Aktif'),
    ('drop_threshold_pct', '25', 'Persentase penurunan belanja vs periode sebelumnya untuk klasifikasi Belanja Menurun'),
    ('attribution_window_days', '3', 'Jendela hari atribusi transaksi pasca kontak berhasil/berminat (khusus indikasi non-linked)')
ON CONFLICT (setting_key) DO NOTHING;
