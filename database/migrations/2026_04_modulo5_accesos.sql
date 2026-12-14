-- Migración idempotente Fase 4 — Módulo 5: Gestión de Accesos (integrado con ADR-004)
-- Ejecutar con: psql -v ON_ERROR_STOP=1 -d gimnasio_db -f database/migrations/2026_04_modulo5_accesos.sql

BEGIN;

-- 1. Bitácora auditable de accesos (entradas autorizadas/denegadas y salidas)
CREATE TABLE IF NOT EXISTS access_logs (
    id SERIAL PRIMARY KEY,
    member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE RESTRICT,
    payment_id INTEGER NULL REFERENCES payments(id) ON DELETE SET NULL,
    registered_by_user_id INTEGER NULL REFERENCES users(id) ON DELETE SET NULL,
    entry_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    exit_at TIMESTAMP,
    access_status VARCHAR(20) NOT NULL CHECK (access_status IN ('allowed', 'denied')),
    denial_reason VARCHAR(255),
    notes TEXT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_access_logs_exit_after_entry CHECK (exit_at IS NULL OR exit_at >= entry_at),
    CONSTRAINT chk_access_logs_status_consistency CHECK (
        (access_status = 'allowed' AND denial_reason IS NULL)
        OR (access_status = 'denied' AND denial_reason IS NOT NULL AND exit_at IS NULL)
    )
);

-- 2. Índices de consulta e historial
CREATE INDEX IF NOT EXISTS idx_access_logs_member_entry
    ON access_logs (member_id, entry_at DESC);

CREATE INDEX IF NOT EXISTS idx_access_logs_status_entry
    ON access_logs (access_status, entry_at DESC);

COMMIT;
