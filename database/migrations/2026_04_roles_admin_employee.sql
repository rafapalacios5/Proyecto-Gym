-- Migración idempotente: Actualización de Roles a 2 Roles Definitivos (admin, employee)
-- Decisiones aprobadas:
--   - Opción A: archivar cuentas con role = 'instructor' en retired_instructor_users (sin contraseñas)
--     y eliminarlas de users conservando intactos pagos, accesos, ventas e instructores.
--   - Opción 1: desvincular y eliminar la columna instructors.user_id.
-- Ejecutar con: psql -v ON_ERROR_STOP=1 -d gimnasio_db -f database/migrations/2026_04_roles_admin_employee.sql

BEGIN;

-- 1. Tabla de respaldo auditable de cuentas de instructores retiradas (sin contraseñas ni credenciales)
CREATE TABLE IF NOT EXISTS retired_instructor_users (
    id SERIAL PRIMARY KEY,
    original_user_id INTEGER NOT NULL UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL,
    last_login_at TIMESTAMP,
    original_created_at TIMESTAMP,
    archived_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- 2. Respaldar en retired_instructor_users todas las cuentas actuales con role = 'instructor'
INSERT INTO retired_instructor_users (
    original_user_id,
    full_name,
    email,
    last_login_at,
    original_created_at
)
SELECT u.id, u.full_name, u.email, u.last_login_at, u.created_at
FROM users u
WHERE u.role = 'instructor'
ON CONFLICT (original_user_id) DO NOTHING;

-- 3. Desvincular y eliminar instructors.user_id de forma idempotente (Opción 1)
DO $$
BEGIN
    IF EXISTS (
        SELECT 1
        FROM information_schema.columns
        WHERE table_schema = 'public'
          AND table_name = 'instructors'
          AND column_name = 'user_id'
    ) THEN
        EXECUTE 'UPDATE instructors SET user_id = NULL WHERE user_id IS NOT NULL';
        EXECUTE 'ALTER TABLE instructors DROP COLUMN user_id';
    END IF;
END
$$;

-- 4. Eliminar de users únicamente las cuentas instructor ya respaldadas
--    (Las FKs en access_logs, product_sales y product_stock_movements usan ON DELETE SET NULL,
--     por lo que los registros históricos permanecen intactos.)
DELETE FROM users
WHERE role = 'instructor'
  AND id IN (SELECT original_user_id FROM retired_instructor_users);

-- 5. Reemplazar restricción CHECK de users.role para permitir exclusivamente admin y employee
DO $$
DECLARE
    con_rec RECORD;
BEGIN
    FOR con_rec IN
        SELECT c.conname
        FROM pg_constraint c
        WHERE c.conrelid = 'users'::regclass
          AND c.contype = 'c'
          AND pg_get_constraintdef(c.oid) ILIKE '%role%'
    LOOP
        EXECUTE format('ALTER TABLE users DROP CONSTRAINT %I', con_rec.conname);
    END LOOP;

    ALTER TABLE users
        ADD CONSTRAINT chk_users_role CHECK (role IN ('admin', 'employee'));
END
$$;

COMMIT;
