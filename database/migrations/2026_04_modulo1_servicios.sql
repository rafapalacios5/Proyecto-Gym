-- Migración idempotente Fase 4 — Módulo 1: Gestión de Servicios
-- Ejecutar con: psql -v ON_ERROR_STOP=1 -d gimnasio_db -f database/migrations/2026_04_modulo1_servicios.sql

BEGIN;

-- 1. Catálogo de servicios del gimnasio
CREATE TABLE IF NOT EXISTS services (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL CHECK (price >= 0),
    duration_minutes INTEGER NOT NULL CHECK (duration_minutes > 0),
    status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'inactive')),
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- 2. Servicios contratados por miembros (separación financiera: NO se fusiona con payments)
CREATE TABLE IF NOT EXISTS member_services (
    id SERIAL PRIMARY KEY,
    member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE RESTRICT,
    service_id INTEGER NOT NULL REFERENCES services(id) ON DELETE RESTRICT,
    start_date DATE NOT NULL DEFAULT CURRENT_DATE,
    end_date DATE CHECK (end_date IS NULL OR end_date >= start_date),
    price_applied DECIMAL(10, 2) NOT NULL CHECK (price_applied >= 0),
    status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'completed', 'cancelled')),
    notes TEXT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- 3. Índices explícitos
CREATE INDEX IF NOT EXISTS idx_services_status ON services (status);
CREATE INDEX IF NOT EXISTS idx_member_services_member_status ON member_services (member_id, status);
CREATE INDEX IF NOT EXISTS idx_member_services_service ON member_services (service_id);

-- 4. Datos iniciales idempotentes del catálogo de servicios
INSERT INTO services (name, description, price, duration_minutes, status) VALUES
    ('Entrenamiento Personal', 'Sesión individual guiada por entrenador del gimnasio', 35.00, 60, 'active'),
    ('Evaluación Física', 'Medición corporal y valoración inicial de condición física', 20.00, 45, 'active'),
    ('Sauna y Recuperación', 'Acceso a zona húmeda y sauna para recuperación muscular', 15.00, 30, 'active')
ON CONFLICT (name) DO NOTHING;

COMMIT;
