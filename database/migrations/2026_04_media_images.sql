-- Migración idempotente: soporte de imágenes locales para rutinas, dietas y productos
-- Compatible con CSP estricta ('self'): solo rutas locales /assets/img/{routines,diets,products}/*.jpg
-- Ejecutar con: psql -v ON_ERROR_STOP=1 -d gimnasio_db -f database/migrations/2026_04_media_images.sql

BEGIN;

ALTER TABLE workout_routines
    ADD COLUMN IF NOT EXISTS image_url VARCHAR(255);

ALTER TABLE diet_plans
    ADD COLUMN IF NOT EXISTS image_url VARCHAR(255);

ALTER TABLE products
    ADD COLUMN IF NOT EXISTS image_url VARCHAR(255);

-- Asignar imágenes por defecto a los 4 productos semilla base si aún no tienen una
UPDATE products SET image_url = '/assets/img/products/proteina.jpg'
WHERE sku = 'SUP-001' AND image_url IS NULL;

UPDATE products SET image_url = '/assets/img/products/bebida.jpg'
WHERE sku = 'BEB-001' AND image_url IS NULL;

UPDATE products SET image_url = '/assets/img/products/accesorios.jpg'
WHERE sku = 'ACC-001' AND image_url IS NULL;

UPDATE products SET image_url = '/assets/img/products/indumentaria.jpg'
WHERE sku = 'IND-001' AND image_url IS NULL;

COMMIT;
