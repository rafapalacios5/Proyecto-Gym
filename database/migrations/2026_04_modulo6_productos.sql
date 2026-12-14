-- Migración idempotente Fase 4 — Módulo 6: Gestión de Productos del Gimnasio (ADR-006)
-- Decisión financiera aprobada: ventas en product_sales, separadas de payments y member_services.
-- Ejecutar con: psql -v ON_ERROR_STOP=1 -d gimnasio_db -f database/migrations/2026_04_modulo6_productos.sql

BEGIN;

-- 1. Catálogo e inventario de productos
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
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- 2. Ventas de productos (separadas de payments y member_services)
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

-- 3. Kardex auditable de movimientos de inventario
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

-- 4. Índices de consulta
CREATE INDEX IF NOT EXISTS idx_products_category_status
    ON products (category, status);

CREATE INDEX IF NOT EXISTS idx_product_sales_date
    ON product_sales (sale_date DESC);

CREATE INDEX IF NOT EXISTS idx_product_sales_product_member
    ON product_sales (product_id, member_id);

CREATE INDEX IF NOT EXISTS idx_stock_movements_product_date
    ON product_stock_movements (product_id, created_at DESC);

-- 5. Semilla idempotente de productos de ejemplo
INSERT INTO products (sku, name, category, description, price, stock, min_stock, status) VALUES
    ('SUP-001', 'Proteína Whey 2lb', 'Suplementos', 'Proteína concentrada sabor vainilla 2 lb', 45.00, 12, 5, 'active'),
    ('BEB-001', 'Bebida Isotónica 500ml', 'Bebidas', 'Hidratación con electrolitos', 2.50, 30, 10, 'active'),
    ('ACC-001', 'Guantes de Entrenamiento', 'Accesorios', 'Guantes acolchados con soporte de muñeca', 18.00, 8, 4, 'active'),
    ('IND-001', 'Camiseta Deportiva Dry-Fit', 'Indumentaria', 'Tela transpirable de secado rápido', 22.00, 4, 5, 'active')
ON CONFLICT (sku) DO NOTHING;

COMMIT;
