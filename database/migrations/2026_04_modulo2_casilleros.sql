-- Migración idempotente Fase 4 — Módulo 2: Gestión de Casilleros (ADR-006)
-- Ejecutar con: psql -v ON_ERROR_STOP=1 -d gimnasio_db -f database/migrations/2026_04_modulo2_casilleros.sql

BEGIN;

-- 1. Catálogo de casilleros físicos
CREATE TABLE IF NOT EXISTS lockers (
    id SERIAL PRIMARY KEY,
    code VARCHAR(20) NOT NULL UNIQUE,
    location VARCHAR(100) NOT NULL,
    size VARCHAR(20) NOT NULL DEFAULT 'medium' CHECK (size IN ('small', 'medium', 'large')),
    status VARCHAR(20) NOT NULL DEFAULT 'available' CHECK (status IN ('available', 'occupied', 'maintenance')),
    notes TEXT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- 2. Asignaciones activas e historial de casilleros
CREATE TABLE IF NOT EXISTS locker_assignments (
    id SERIAL PRIMARY KEY,
    locker_id INTEGER NOT NULL REFERENCES lockers(id) ON DELETE RESTRICT,
    member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE RESTRICT,
    assigned_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expected_end_date DATE,
    released_at TIMESTAMP CHECK (released_at IS NULL OR released_at >= assigned_at),
    status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'released')),
    notes TEXT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- 3. Índice único parcial obligatorio (ADR-006): impide doble asignación activa simultánea
CREATE UNIQUE INDEX IF NOT EXISTS uq_locker_active_assignment
    ON locker_assignments (locker_id)
    WHERE status = 'active';

-- 4. Índices de consulta
CREATE INDEX IF NOT EXISTS idx_lockers_status ON lockers (status);
CREATE INDEX IF NOT EXISTS idx_locker_assignments_member ON locker_assignments (member_id, status);

-- 5. Semilla idempotente de casilleros de ejemplo
INSERT INTO lockers (code, location, size, status, notes) VALUES
    ('L-001', 'Vestuario Hombres', 'medium', 'available', 'Pasillo principal'),
    ('L-002', 'Vestuario Hombres', 'large', 'available', 'Ideal para bolsos deportivos'),
    ('L-003', 'Vestuario Mujeres', 'medium', 'available', 'Pasillo principal'),
    ('L-004', 'Vestuario Mujeres', 'small', 'available', 'Objetos personales'),
    ('L-005', 'Zona Cardio', 'medium', 'maintenance', 'Cerradura en revisión preventiva')
ON CONFLICT (code) DO NOTHING;

COMMIT;
