-- Migración idempotente Fase 4 — Módulo 3: Gestión de Rutinas de Ejercicios (ADR-003)
-- Ejecutar con: psql -v ON_ERROR_STOP=1 -d gimnasio_db -f database/migrations/2026_04_modulo3_rutinas.sql

BEGIN;

-- 1. Cabecera de rutinas de entrenamiento asignadas a miembros
CREATE TABLE IF NOT EXISTS workout_routines (
    id SERIAL PRIMARY KEY,
    member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE RESTRICT,
    instructor_id INTEGER NULL REFERENCES instructors(id) ON DELETE SET NULL,
    name VARCHAR(120) NOT NULL,
    goal VARCHAR(100),
    level VARCHAR(20) NOT NULL DEFAULT 'beginner' CHECK (level IN ('beginner', 'intermediate', 'advanced')),
    start_date DATE NOT NULL DEFAULT CURRENT_DATE,
    end_date DATE CHECK (end_date IS NULL OR end_date >= start_date),
    status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'finished')),
    notes TEXT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- 2. Detalle de ejercicios organizados por día de la semana (1 = Lunes .. 7 = Domingo)
CREATE TABLE IF NOT EXISTS routine_exercises (
    id SERIAL PRIMARY KEY,
    routine_id INTEGER NOT NULL REFERENCES workout_routines(id) ON DELETE CASCADE,
    day_of_week SMALLINT NOT NULL CHECK (day_of_week BETWEEN 1 AND 7),
    exercise_name VARCHAR(120) NOT NULL,
    sets INTEGER NOT NULL CHECK (sets > 0),
    reps VARCHAR(30) NOT NULL,
    rest_seconds INTEGER NOT NULL DEFAULT 60 CHECK (rest_seconds >= 0),
    display_order INTEGER NOT NULL DEFAULT 1 CHECK (display_order > 0),
    notes TEXT
);

-- 3. Índices de consulta
CREATE INDEX IF NOT EXISTS idx_workout_routines_member_status
    ON workout_routines (member_id, status);

CREATE INDEX IF NOT EXISTS idx_workout_routines_instructor
    ON workout_routines (instructor_id);

CREATE INDEX IF NOT EXISTS idx_routine_exercises_routine_day
    ON routine_exercises (routine_id, day_of_week, display_order);

COMMIT;
