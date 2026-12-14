-- Migración idempotente Fase 4 — Módulo 4: Alimentación y Dietas Semanales
-- Decisión ADR-003: diet_plans NO se relaciona con instructors.
-- Ejecutar con: psql -v ON_ERROR_STOP=1 -d gimnasio_db -f database/migrations/2026_04_modulo4_dietas.sql

BEGIN;

-- 1. Cabecera de planes alimenticios semanales
CREATE TABLE IF NOT EXISTS diet_plans (
    id SERIAL PRIMARY KEY,
    member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE RESTRICT,
    name VARCHAR(120) NOT NULL,
    goal VARCHAR(100),
    daily_calories_target INTEGER CHECK (daily_calories_target IS NULL OR daily_calories_target > 0),
    start_date DATE NOT NULL DEFAULT CURRENT_DATE,
    end_date DATE CHECK (end_date IS NULL OR end_date >= start_date),
    status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'finished')),
    notes TEXT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- 2. Comidas semanales organizadas por día (1 = Lunes .. 7 = Domingo) y tipo de comida
CREATE TABLE IF NOT EXISTS diet_meals (
    id SERIAL PRIMARY KEY,
    diet_plan_id INTEGER NOT NULL REFERENCES diet_plans(id) ON DELETE CASCADE,
    day_of_week SMALLINT NOT NULL CHECK (day_of_week BETWEEN 1 AND 7),
    meal_type VARCHAR(20) NOT NULL CHECK (
        meal_type IN ('breakfast', 'mid_morning', 'lunch', 'afternoon_snack', 'dinner')
    ),
    description TEXT NOT NULL,
    calories INTEGER CHECK (calories IS NULL OR calories >= 0),
    notes TEXT,
    CONSTRAINT uq_diet_meals_plan_day_type UNIQUE (diet_plan_id, day_of_week, meal_type)
);

-- 3. Índices de consulta
CREATE INDEX IF NOT EXISTS idx_diet_plans_member_status
    ON diet_plans (member_id, status);

CREATE INDEX IF NOT EXISTS idx_diet_meals_plan_day
    ON diet_meals (diet_plan_id, day_of_week);

COMMIT;
