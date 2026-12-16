-- Script de creación y actualización idempotente de base de datos — Proyecto Gym
-- Compatible con PostgreSQL 14+ (ejecutar con: psql -v ON_ERROR_STOP=1 -d gimnasio_db -f database/schema.sql)

-- ============================================================================
-- 1. Tabla de Usuarios y Roles (ADR-005 actualizado: admin, employee)
-- ============================================================================
CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(120) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL CONSTRAINT chk_users_role CHECK (role IN ('admin', 'employee')),
    status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'inactive')),
    last_login_at TIMESTAMP,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Respaldo auditable de cuentas con rol instructor retiradas (sin contraseñas ni credenciales)
CREATE TABLE IF NOT EXISTS retired_instructor_users (
    id SERIAL PRIMARY KEY,
    original_user_id INTEGER NOT NULL UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL,
    last_login_at TIMESTAMP,
    original_created_at TIMESTAMP,
    archived_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================================
-- 2. Tabla de Miembros (existente)
-- ============================================================================
CREATE TABLE IF NOT EXISTS members (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    registration_date DATE NOT NULL DEFAULT CURRENT_DATE,
    status VARCHAR(20) DEFAULT 'active' CHECK (status IN ('active', 'inactive', 'suspended')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================================
-- 3. Tabla de Instructores (ADR-003: entidad de negocio sin cuenta de acceso)
-- ============================================================================
CREATE TABLE IF NOT EXISTS instructors (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    specialization VARCHAR(100),
    hire_date DATE NOT NULL DEFAULT CURRENT_DATE,
    status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'inactive')),
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================================
-- 4. Tabla de Clases (existente + relación opcional con instructors — ADR-003)
-- ============================================================================
CREATE TABLE IF NOT EXISTS classes (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    instructor VARCHAR(100) NOT NULL,
    instructor_id INTEGER REFERENCES instructors(id) ON DELETE SET NULL,
    schedule_time TIME NOT NULL,
    schedule_days VARCHAR(50) NOT NULL,
    capacity INTEGER NOT NULL CHECK (capacity > 0),
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Compatibilidad idempotente si la tabla classes ya existía sin instructor_id
ALTER TABLE classes
    ADD COLUMN IF NOT EXISTS instructor_id INTEGER REFERENCES instructors(id) ON DELETE SET NULL;

-- ============================================================================
-- 5. Tabla de Tipos de Membresía (existente)
-- ============================================================================
CREATE TABLE IF NOT EXISTS membership_types (
    id SERIAL PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    price DECIMAL(10, 2) NOT NULL CHECK (price >= 0),
    duration_days INTEGER NOT NULL CHECK (duration_days > 0),
    description TEXT
);

-- ============================================================================
-- 6. Tabla de Pagos de Membresía (existente + cobertura — ADR-004)
--    Decisión financiera: payments es exclusiva para membresías.
-- ============================================================================
CREATE TABLE IF NOT EXISTS payments (
    id SERIAL PRIMARY KEY,
    member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    membership_type_id INTEGER NOT NULL REFERENCES membership_types(id),
    amount DECIMAL(10, 2) NOT NULL CHECK (amount >= 0),
    payment_date DATE NOT NULL DEFAULT CURRENT_DATE,
    coverage_start_date DATE,
    coverage_end_date DATE,
    payment_method VARCHAR(50) DEFAULT 'cash' CHECK (payment_method IN ('cash', 'card', 'transfer')),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Compatibilidad idempotente si la tabla payments ya existía sin fechas de cobertura
ALTER TABLE payments ADD COLUMN IF NOT EXISTS coverage_start_date DATE;
ALTER TABLE payments ADD COLUMN IF NOT EXISTS coverage_end_date DATE;

-- Restricción CHECK idempotente de coherencia de fechas de cobertura
DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM pg_constraint
        WHERE conname = 'chk_payments_coverage_dates'
          AND conrelid = 'payments'::regclass
    ) THEN
        ALTER TABLE payments
            ADD CONSTRAINT chk_payments_coverage_dates
            CHECK (
                (coverage_start_date IS NULL AND coverage_end_date IS NULL)
                OR (
                    coverage_start_date IS NOT NULL
                    AND coverage_end_date IS NOT NULL
                    AND coverage_end_date >= coverage_start_date
                )
            );
    END IF;
END
$$;

-- ============================================================================
-- 7. Índices explícitos de rendimiento e idempotencia
-- ============================================================================
CREATE INDEX IF NOT EXISTS idx_users_role_status ON users (role, status);
CREATE INDEX IF NOT EXISTS idx_instructors_status ON instructors (status);
CREATE INDEX IF NOT EXISTS idx_classes_instructor_id ON classes (instructor_id);
CREATE UNIQUE INDEX IF NOT EXISTS uq_classes_name_time_days ON classes (name, schedule_time, schedule_days);
CREATE INDEX IF NOT EXISTS idx_payments_member_date ON payments (member_id, payment_date DESC);
CREATE INDEX IF NOT EXISTS idx_payments_membership_type_id ON payments (membership_type_id);
CREATE INDEX IF NOT EXISTS idx_payments_member_coverage
    ON payments (member_id, coverage_end_date DESC, coverage_start_date DESC);

-- ============================================================================
-- 8. Datos iniciales idempotentes (sin credenciales en texto plano)
-- ============================================================================
INSERT INTO membership_types (name, price, duration_days, description) VALUES
    ('Mensual', 50.00, 30, 'Membresía mensual estándar'),
    ('Trimestral', 135.00, 90, 'Membresía trimestral con descuento'),
    ('Anual', 500.00, 365, 'Membresía anual con máximo descuento')
ON CONFLICT (name) DO NOTHING;

INSERT INTO members (name, email, phone, registration_date) VALUES
    ('Juan Pérez', 'juan.perez@email.com', '0987654321', '2024-01-15'),
    ('María García', 'maria.garcia@email.com', '0987654322', '2024-02-20'),
    ('Carlos López', 'carlos.lopez@email.com', '0987654323', '2024-03-10')
ON CONFLICT (email) DO NOTHING;

INSERT INTO instructors (name, email, phone, specialization, hire_date) VALUES
    ('Ana Martínez', 'ana.martinez@gimnasio.local', '0987654321', 'Yoga', '2023-01-15'),
    ('Pedro Rodríguez', 'pedro.rodriguez@gimnasio.local', '0987654322', 'CrossFit', '2023-02-20'),
    ('Laura Sánchez', 'laura.sanchez@gimnasio.local', '0987654323', 'Pilates', '2023-03-10')
ON CONFLICT (email) DO NOTHING;

INSERT INTO classes (name, instructor, instructor_id, schedule_time, schedule_days, capacity, description)
SELECT v.name, v.instructor, i.id, v.schedule_time, v.schedule_days, v.capacity, v.description
FROM (
    VALUES
        ('Yoga Matutino', 'Ana Martínez', '08:00:00'::TIME, 'Lunes, Miércoles, Viernes', 20, 'Clase de yoga para principiantes'),
        ('CrossFit', 'Pedro Rodríguez', '18:00:00'::TIME, 'Martes, Jueves, Sábado', 15, 'Entrenamiento de alta intensidad'),
        ('Pilates', 'Laura Sánchez', '10:00:00'::TIME, 'Lunes, Miércoles, Viernes', 18, 'Clase de pilates para fortalecimiento')
) AS v(name, instructor, schedule_time, schedule_days, capacity, description)
LEFT JOIN instructors i ON LOWER(TRIM(i.name)) = LOWER(TRIM(v.instructor))
ON CONFLICT (name, schedule_time, schedule_days) DO NOTHING;

-- Enlace idempotente para clases previas sin instructor_id que coincidan por nombre
UPDATE classes c
SET instructor_id = i.id
FROM instructors i
WHERE c.instructor_id IS NULL
  AND LOWER(TRIM(c.instructor)) = LOWER(TRIM(i.name));

-- ============================================================================
-- 9. Backfill idempotente de cobertura de pagos existentes (ADR-004)
--    - Solo completa registros con payment_date y duration_days > 0 válidos.
--    - Respeta continuidad cronológica ante renovaciones anticipadas por miembro.
--    - Si faltan datos, NO inventa fechas (quedan NULL para revisión manual).
-- ============================================================================
DO $$
DECLARE
    rec RECORD;
    prev_member_id INTEGER := NULL;
    prev_end_date DATE := NULL;
    calc_start DATE;
    calc_end DATE;
BEGIN
    FOR rec IN
        SELECT p.id, p.member_id, p.payment_date, p.coverage_start_date, p.coverage_end_date, mt.duration_days
        FROM payments p
        LEFT JOIN membership_types mt ON mt.id = p.membership_type_id
        ORDER BY p.member_id ASC, p.payment_date ASC, p.id ASC
    LOOP
        IF prev_member_id IS DISTINCT FROM rec.member_id THEN
            prev_member_id := rec.member_id;
            prev_end_date := NULL;
        END IF;

        IF rec.coverage_start_date IS NOT NULL AND rec.coverage_end_date IS NOT NULL THEN
            IF prev_end_date IS NULL OR rec.coverage_end_date > prev_end_date THEN
                prev_end_date := rec.coverage_end_date;
            END IF;
            CONTINUE;
        END IF;

        -- No inventar fechas si faltan datos fuente confiables
        IF rec.payment_date IS NULL OR rec.duration_days IS NULL OR rec.duration_days <= 0 THEN
            CONTINUE;
        END IF;

        IF prev_end_date IS NOT NULL AND prev_end_date >= rec.payment_date THEN
            calc_start := prev_end_date + 1;
        ELSE
            calc_start := rec.payment_date;
        END IF;

        calc_end := calc_start + (rec.duration_days - 1);

        UPDATE payments
        SET coverage_start_date = calc_start,
            coverage_end_date = calc_end
        WHERE id = rec.id;

        prev_end_date := calc_end;
    END LOOP;
END
$$;

-- ============================================================================
-- 10. Módulo 1 — Gestión de Servicios (services y member_services)
--     Decisión financiera: member_services gestiona contrataciones de servicios
--     de forma independiente a payments (exclusiva para membresías).
-- ============================================================================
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

CREATE INDEX IF NOT EXISTS idx_services_status ON services (status);
CREATE INDEX IF NOT EXISTS idx_member_services_member_status ON member_services (member_id, status);
CREATE INDEX IF NOT EXISTS idx_member_services_service ON member_services (service_id);

INSERT INTO services (name, description, price, duration_minutes, status) VALUES
    ('Entrenamiento Personal', 'Sesión individual guiada por entrenador del gimnasio', 35.00, 60, 'active'),
    ('Evaluación Física', 'Medición corporal y valoración inicial de condición física', 20.00, 45, 'active'),
    ('Sauna y Recuperación', 'Acceso a zona húmeda y sauna para recuperación muscular', 15.00, 30, 'active')
ON CONFLICT (name) DO NOTHING;

-- ============================================================================
-- 11. Módulo 2 — Gestión de Casilleros (lockers y locker_assignments — ADR-006)
-- ============================================================================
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

CREATE UNIQUE INDEX IF NOT EXISTS uq_locker_active_assignment
    ON locker_assignments (locker_id)
    WHERE status = 'active';

CREATE INDEX IF NOT EXISTS idx_lockers_status ON lockers (status);
CREATE INDEX IF NOT EXISTS idx_locker_assignments_member ON locker_assignments (member_id, status);

INSERT INTO lockers (code, location, size, status, notes) VALUES
    ('L-001', 'Vestuario Hombres', 'medium', 'available', 'Pasillo principal'),
    ('L-002', 'Vestuario Hombres', 'large', 'available', 'Ideal para bolsos deportivos'),
    ('L-003', 'Vestuario Mujeres', 'medium', 'available', 'Pasillo principal'),
    ('L-004', 'Vestuario Mujeres', 'small', 'available', 'Objetos personales'),
    ('L-005', 'Zona Cardio', 'medium', 'maintenance', 'Cerradura en revisión preventiva')
ON CONFLICT (code) DO NOTHING;

-- ============================================================================
-- 12. Módulo 3 — Gestión de Rutinas de Ejercicios (ADR-003: relación con instructors)
-- ============================================================================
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
    image_url VARCHAR(255),
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

ALTER TABLE workout_routines ADD COLUMN IF NOT EXISTS image_url VARCHAR(255);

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

CREATE INDEX IF NOT EXISTS idx_workout_routines_member_status
    ON workout_routines (member_id, status);
CREATE INDEX IF NOT EXISTS idx_workout_routines_instructor
    ON workout_routines (instructor_id);
CREATE INDEX IF NOT EXISTS idx_routine_exercises_routine_day
    ON routine_exercises (routine_id, day_of_week, display_order);

-- ============================================================================
-- 13. Módulo 4 — Gestión de Alimentación y Dietas Semanales
--     Decisión ADR-003: diet_plans NO se relaciona con instructors.
-- ============================================================================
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
    image_url VARCHAR(255),
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

ALTER TABLE diet_plans ADD COLUMN IF NOT EXISTS image_url VARCHAR(255);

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

CREATE INDEX IF NOT EXISTS idx_diet_plans_member_status
    ON diet_plans (member_id, status);
CREATE INDEX IF NOT EXISTS idx_diet_meals_plan_day
    ON diet_meals (diet_plan_id, day_of_week);

-- ============================================================================
-- 14. Módulo 5 — Gestión de Accesos (integrado con payments/ADR-004)
-- ============================================================================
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

CREATE INDEX IF NOT EXISTS idx_access_logs_member_entry
    ON access_logs (member_id, entry_at DESC);
CREATE INDEX IF NOT EXISTS idx_access_logs_status_entry
    ON access_logs (access_status, entry_at DESC);

-- ============================================================================
-- 15. Módulo 6 — Gestión de Productos del Gimnasio (ADR-006)
--     Decisión financiera: ventas en product_sales, separadas de payments y member_services.
-- ============================================================================
CREATE TABLE IF NOT EXISTS products (
    id SERIAL PRIMARY KEY,
    sku VARCHAR(40) NOT NULL UNIQUE,
    name VARCHAR(120) NOT NULL,
    category VARCHAR(60) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL CHECK (price >= 0),
    stock INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0),
    min_stock INTEGER NOT NULL DEFAULT 5 CHECK (min_stock >= 0),
    status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'inactive')),
    image_url VARCHAR(255),
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

ALTER TABLE products ADD COLUMN IF NOT EXISTS image_url VARCHAR(255);

CREATE TABLE IF NOT EXISTS product_sales (
    id SERIAL PRIMARY KEY,
    product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE RESTRICT,
    member_id INTEGER NULL REFERENCES members(id) ON DELETE SET NULL,
    sold_by_user_id INTEGER NULL REFERENCES users(id) ON DELETE SET NULL,
    quantity INTEGER NOT NULL CHECK (quantity > 0),
    unit_price DECIMAL(10, 2) NOT NULL CHECK (unit_price >= 0),
    total_amount DECIMAL(10, 2) NOT NULL CHECK (total_amount >= 0),
    payment_method VARCHAR(50) NOT NULL DEFAULT 'cash' CHECK (payment_method IN ('cash', 'card', 'transfer')),
    sale_date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    notes TEXT
);

CREATE TABLE IF NOT EXISTS product_stock_movements (
    id SERIAL PRIMARY KEY,
    product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE RESTRICT,
    sale_id INTEGER NULL REFERENCES product_sales(id) ON DELETE SET NULL,
    user_id INTEGER NULL REFERENCES users(id) ON DELETE SET NULL,
    movement_type VARCHAR(20) NOT NULL CHECK (movement_type IN ('restock', 'sale', 'adjustment')),
    quantity_change INTEGER NOT NULL CHECK (quantity_change <> 0),
    stock_before INTEGER NOT NULL CHECK (stock_before >= 0),
    stock_after INTEGER NOT NULL CHECK (stock_after >= 0),
    reason VARCHAR(255),
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_products_category_status
    ON products (category, status);
CREATE INDEX IF NOT EXISTS idx_product_sales_date
    ON product_sales (sale_date DESC);
CREATE INDEX IF NOT EXISTS idx_product_sales_product_member
    ON product_sales (product_id, member_id);
CREATE INDEX IF NOT EXISTS idx_stock_movements_product_date
    ON product_stock_movements (product_id, created_at DESC);

INSERT INTO products (sku, name, category, description, price, stock, min_stock, status, image_url) VALUES
    ('SUP-001', 'Proteína Whey 2lb', 'Suplementos', 'Proteína concentrada sabor vainilla 2 lb', 45.00, 12, 5, 'active', '/assets/img/products/proteina.jpg'),
    ('BEB-001', 'Bebida Isotónica 500ml', 'Bebidas', 'Hidratación con electrolitos', 2.50, 30, 10, 'active', '/assets/img/products/bebida.jpg'),
    ('ACC-001', 'Guantes de Entrenamiento', 'Accesorios', 'Guantes acolchados con soporte de muñeca', 18.00, 8, 4, 'active', '/assets/img/products/accesorios.jpg'),
    ('IND-001', 'Camiseta Deportiva Dry-Fit', 'Indumentaria', 'Tela transpirable de secado rápido', 22.00, 4, 5, 'active', '/assets/img/products/indumentaria.jpg')
ON CONFLICT (sku) DO NOTHING;
