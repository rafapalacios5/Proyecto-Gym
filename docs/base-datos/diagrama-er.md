# Diagrama Entidad-Relación y Reglas de Datos (PostgreSQL 14+)

Este documento representa el esquema real implementado en `database/schema.sql` y las migraciones idempotentes de `database/migrations/` (**19 tablas**), junto con las políticas de integridad y consistencia transaccional del proyecto.

> **Decisiones vigentes**: Conforme a **ADR-003** y **ADR-005**, `instructors` es una entidad de negocio sin cuenta de acceso (sin columna `user_id`), relacionada con `classes` y `workout_routines`, y **no** con `diet_plans`. Las cuentas previas con rol `instructor` se respaldan sin contraseñas en `retired_instructor_users`. Conforme a **ADR-008**, `payments`, `member_services` y `product_sales` se mantienen financieramente separadas.

```mermaid
erDiagram
    USERS {
        serial id PK
        varchar full_name
        varchar email UK
        varchar password_hash
        varchar role
        varchar status
        timestamp last_login_at
        timestamp created_at
        timestamp updated_at
    }

    RETIRED_INSTRUCTOR_USERS {
        serial id PK
        integer original_user_id UK
        varchar full_name
        varchar email
        timestamp last_login_at
        timestamp original_created_at
        timestamp archived_at
    }

    INSTRUCTORS {
        serial id PK
        varchar name
        varchar email UK
        varchar phone
        varchar specialization
        date hire_date
        varchar status
        timestamp created_at
        timestamp updated_at
    }

    MEMBERS {
        serial id PK
        varchar name
        varchar email UK
        varchar phone
        date registration_date
        varchar status
        timestamp created_at
    }

    CLASSES {
        serial id PK
        varchar name
        varchar instructor
        integer instructor_id FK
        time schedule_time
        varchar schedule_days
        integer capacity
        text description
        timestamp created_at
    }

    MEMBERSHIP_TYPES {
        serial id PK
        varchar name UK
        decimal price
        integer duration_days
        text description
    }

    PAYMENTS {
        serial id PK
        integer member_id FK
        integer membership_type_id FK
        decimal amount
        date payment_date
        date coverage_start_date
        date coverage_end_date
        varchar payment_method
        text notes
        timestamp created_at
    }

    SERVICES {
        serial id PK
        varchar name UK
        text description
        decimal price
        integer duration_minutes
        varchar status
        timestamp created_at
        timestamp updated_at
    }

    MEMBER_SERVICES {
        serial id PK
        integer member_id FK
        integer service_id FK
        date start_date
        date end_date
        decimal price_applied
        varchar status
        text notes
        timestamp created_at
    }

    LOCKERS {
        serial id PK
        varchar code UK
        varchar location
        varchar size
        varchar status
        text notes
        timestamp created_at
        timestamp updated_at
    }

    LOCKER_ASSIGNMENTS {
        serial id PK
        integer locker_id FK
        integer member_id FK
        timestamp assigned_at
        date expected_end_date
        timestamp released_at
        varchar status
        text notes
        timestamp created_at
    }

    WORKOUT_ROUTINES {
        serial id PK
        integer member_id FK
        integer instructor_id FK
        varchar name
        varchar goal
        varchar level
        date start_date
        date end_date
        varchar status
        text notes
        varchar image_url
        timestamp created_at
        timestamp updated_at
    }

    ROUTINE_EXERCISES {
        serial id PK
        integer routine_id FK
        smallint day_of_week
        varchar exercise_name
        integer sets
        varchar reps
        integer rest_seconds
        integer display_order
        text notes
    }

    DIET_PLANS {
        serial id PK
        integer member_id FK
        varchar name
        varchar goal
        integer daily_calories_target
        date start_date
        date end_date
        varchar status
        text notes
        varchar image_url
        timestamp created_at
        timestamp updated_at
    }

    DIET_MEALS {
        serial id PK
        integer diet_plan_id FK
        smallint day_of_week
        varchar meal_type
        text description
        integer calories
        text notes
    }

    ACCESS_LOGS {
        serial id PK
        integer member_id FK
        integer payment_id FK
        integer registered_by_user_id FK
        timestamp entry_at
        timestamp exit_at
        varchar access_status
        varchar denial_reason
        text notes
        timestamp created_at
    }

    PRODUCTS {
        serial id PK
        varchar sku UK
        varchar name
        varchar category
        text description
        decimal price
        integer stock
        integer min_stock
        varchar status
        varchar image_url
        timestamp created_at
        timestamp updated_at
    }

    PRODUCT_SALES {
        serial id PK
        integer product_id FK
        integer member_id FK
        integer sold_by_user_id FK
        integer quantity
        decimal unit_price
        decimal total_amount
        varchar payment_method
        timestamp sale_date
        text notes
    }

    PRODUCT_STOCK_MOVEMENTS {
        serial id PK
        integer product_id FK
        integer sale_id FK
        integer user_id FK
        varchar movement_type
        integer quantity_change
        integer stock_before
        integer stock_after
        varchar reason
        timestamp created_at
    }

    INSTRUCTORS ||--o{ CLASSES : "imparte (ADR-003)"
    INSTRUCTORS ||--o{ WORKOUT_ROUTINES : "supervisa (ADR-003)"

    MEMBERS ||--o{ PAYMENTS : "realiza"
    MEMBERSHIP_TYPES ||--o{ PAYMENTS : "define"

    MEMBERS ||--o{ MEMBER_SERVICES : "contrata"
    SERVICES ||--o{ MEMBER_SERVICES : "es contratado en"

    MEMBERS ||--o{ LOCKER_ASSIGNMENTS : "recibe"
    LOCKERS ||--o{ LOCKER_ASSIGNMENTS : "se asigna en"

    MEMBERS ||--o{ WORKOUT_ROUTINES : "tiene"
    WORKOUT_ROUTINES ||--o{ ROUTINE_EXERCISES : "contiene"

    MEMBERS ||--o{ DIET_PLANS : "sigue"
    DIET_PLANS ||--o{ DIET_MEALS : "detalla"

    MEMBERS ||--o{ ACCESS_LOGS : "registra"
    PAYMENTS ||--o{ ACCESS_LOGS : "respalda vigencia"
    USERS ||--o{ ACCESS_LOGS : "autoriza o deniega"

    PRODUCTS ||--o{ PRODUCT_SALES : "se vende en"
    MEMBERS ||--o{ PRODUCT_SALES : "compra (opcional)"
    USERS ||--o{ PRODUCT_SALES : "registra venta"
    PRODUCTS ||--o{ PRODUCT_STOCK_MOVEMENTS : "mueve inventario"
    PRODUCT_SALES ||--o{ PRODUCT_STOCK_MOVEMENTS : "genera egreso"
    USERS ||--o{ PRODUCT_STOCK_MOVEMENTS : "ejecuta ajuste"
```

---

## Mapa de tablas implementadas (`database/schema.sql`)

| Bloque | Tablas (19 en total) |
| :--- | :--- |
| **Base y Seguridad** | `users` (`role IN ('admin', 'employee')`), `retired_instructor_users`, `members`, `instructors`, `classes`, `membership_types`, `payments` |
| **Módulo 1 — Servicios** | `services`, `member_services` |
| **Módulo 2 — Casilleros** | `lockers`, `locker_assignments` *(índice único parcial `uq_locker_active_assignment`)* |
| **Módulo 3 — Rutinas** | `workout_routines`, `routine_exercises` |
| **Módulo 4 — Dietas** | `diet_plans`, `diet_meals` *(clave única `uq_diet_meals_plan_day_type`)* |
| **Módulo 5 — Accesos** | `access_logs` *(coherencia `allowed`/`denied` y `exit_at >= entry_at`)* |
| **Módulo 6 — Productos** | `products`, `product_sales`, `product_stock_movements` |

---

## Políticas de eliminación e integridad

| Tipo de entidad | Política aplicada | Motivo |
| :--- | :--- | :--- |
| **Catálogos** (`services`, `lockers`, `products`, `users`, `instructors`, `members`) | **Desactivación lógica** (`status = 'inactive'` / `'maintenance'`) + `ON DELETE RESTRICT` en FKs hijas | Evita pérdida accidental de historiales financieros, accesos o asignaciones. |
| **Detalles dependientes** (`routine_exercises`, `diet_meals`) | `ON DELETE CASCADE` desde su cabecera | No tienen sentido fuera de su rutina o plan alimenticio. |
| **Referencias opcionales** (`instructor_id`, `member_id` en ventas, `payment_id` en accesos, `user_id` auditor) | `ON DELETE SET NULL` | Conserva el registro histórico aunque se desvincule la referencia secundaria. |
| **Registros históricos/transaccionales** (`payments`, `access_logs`, `product_sales`, `product_stock_movements`, `locker_assignments`) | **Sin eliminación física** en operación normal | Garantiza trazabilidad y auditoría. |

## Reglas clave de consistencia y transacciones

1. **Casilleros exclusivos (ADR-006)**: asignación y liberación ejecutan `BEGIN ... COMMIT` con bloqueo `SELECT ... FOR UPDATE` sobre `lockers` y están respaldadas por el índice único parcial `uq_locker_active_assignment ON locker_assignments (locker_id) WHERE status = 'active'`.
2. **Ventas e inventario (ADR-006)**: toda venta bloquea la fila del producto con `FOR UPDATE`, valida `status = 'active'` y `stock >= quantity`, descuenta `products.stock` y registra `product_sales` + `product_stock_movements` atómicamente.
3. **Precios congelados**: `member_services.price_applied` y `product_sales.unit_price` guardan el precio vigente al momento de la operación.
4. **Cobertura de membresías (ADR-004)**: `payments` almacena `coverage_start_date` y `coverage_end_date` con continuidad ante renovaciones anticipadas y `CHECK (coverage_end_date >= coverage_start_date)`.
5. **Idempotencia**: `database/schema.sql`, las migraciones en `database/migrations/` y la carga de demostración `database/seed_demo.sql` son idempotentes y se verifican ejecutándolas dos veces con `psql -v ON_ERROR_STOP=1`.

---

## Referencias relacionadas

- [Decisiones Arquitectónicas](../arquitectura/decisiones-arquitectonicas.md)
- [Arquitectura Objetivo](../arquitectura/arquitectura-objetivo.md)
- [Esquema SQL Fuente](../../database/schema.sql)
