# Arquitectura Actual del Proyecto (Estado Post-Fase 4)

> **Referencia histórica**: El estado previo al saneamiento se conserva intacto en [AUDITORIA_TECNICA_FASE1.md](../../AUDITORIA_TECNICA_FASE1.md) y el informe de saneamiento en [INFORME_SANEAMIENTO_FASE3.md](../../INFORME_SANEAMIENTO_FASE3.md). Este documento refleja únicamente el estado real integrado en `main` (`9e11f09`, PRs #1 a #7).

---

## 1. Arquitectura implementada

El sistema opera bajo **Arquitectura A: PHP 8.x tradicional + MVC + SSR + PostgreSQL vía PDO**, sin SPA, sin frameworks externos y sin API REST paralela entre nodos:

- **Nodo 1 (Reverse Proxy)**: `deploy-cliente.sh` prepara **Nginx Reverse Proxy** hacia el Nodo 2 (sin PHP, sin PostgreSQL ni credenciales).
- **Nodo 2 (Servidor de Aplicación)**: `deploy-servidor.sh` prepara **Nginx + PHP-FPM + aplicación MVC SSR + PostgreSQL local (`127.0.0.1:5432`)** con `.env` fuera de Git.

---

## 2. Inventario real por capa (`main` — `9e11f09`)

| Capa | Componentes reales verificados en el repositorio | Estado |
| :--- | :--- | :--- |
| **Front Controller** | `public/index.php`, `public/.htaccess` | Lista blanca de **12 controladores**, acciones públicas y métodos HTTP (`GET`/`POST`), cabeceras de seguridad, sesiones endurecidas, RBAC en servidor y manejo controlado de `Throwable`. |
| **Configuración y seguridad** | `config/autoload.php`, `config/Env.php`, `config/database.php`, `config/Security.php`, `config/Validator.php`, `config/Permissions.php`, `config/Auth.php` | Variables de entorno (sin credenciales en Git), CSRF, escape `Security::e()`, validadores de servidor y matriz RBAC centralizada (`admin`, `employee`, `instructor`). |
| **Modelos (17)** | Base + Fase 3: `User`, `Member`, `ClassModel` (`Class.php`), `Payment`, `Instructor`. Fase 4: `Service`, `MemberService`, `Locker`, `LockerAssignment`, `WorkoutRoutine`, `RoutineExercise`, `DietPlan`, `DietMeal`, `AccessLog`, `Product`, `ProductSale`, `ProductStockMovement`. | PDO con Prepared Statements (`ATTR_EMULATE_PREPARES => false`); transacciones + `FOR UPDATE` en pagos, casilleros y ventas/stock (**ADR-006**); separación financiera (`payments`, `member_services`, `product_sales`). |
| **Controladores (12)** | `AuthController`, `UserController`, `MemberController`, `ClassController`, `PaymentController`, `InstructorController`, `ServiceController`, `LockerController`, `RoutineController`, `DietController`, `AccessController`, `ProductController`. | Autorización en servidor, validación de entradas, CSRF en mutaciones `POST` y patrón PRG. |
| **Vistas SSR (14 grupos)** | `views/{layouts,errors,auth,users,members,classes,payments,instructors,services,lockers,routines,diets,access,products}/*` | HTML5 SSR con salidas escapadas, formularios `POST` con CSRF y sin JavaScript inline (compatible con CSP). |
| **Base de datos (18 tablas)** | `database/schema.sql`, `database/seed_users.php` y 7 migraciones idempotentes (`2026_03_fase3_saneamiento.sql` y `2026_04_modulo1_servicios.sql` .. `2026_04_modulo6_productos.sql`). | 6 tablas base/Fase 3 (`users`, `members`, `instructors`, `classes`, `membership_types`, `payments`) + 12 tablas Fase 4 (`services`, `member_services`, `lockers`, `locker_assignments`, `workout_routines`, `routine_exercises`, `diet_plans`, `diet_meals`, `access_logs`, `products`, `product_sales`, `product_stock_movements`). |
| **Pruebas y DevSecOps** | `tests/Unit/*` (9 suites), `tests/Integration/*` (7 suites), `.github/workflows/{ci-cd,security,deploy}.yml`, `run-pipeline.sh`. | `CI/CD Pipeline - DevSecOps` (PHP 8.1, PSR-12, PHPStan nivel 5, Composer Audit, SAST, PostgreSQL 14 e idempotencia, PHPUnit) en verde en `main`. |

---

## 3. Estado de verificación y pendientes (reservado para Fase 5)

- **Implementado y verificado en CI (GitHub Actions)**:
  - Saneamiento de seguridad, autenticación, RBAC, vigencia de membresías (**ADR-004**) e Instructores (**ADR-003**).
  - Los 6 módulos funcionales de Fase 4 integrados en `main` mediante PRs #2 a #7.
- **Pendiente de verificación en ejecución real (Fase 5 — Integración y Despliegue)**:
  - Re-validación en verde del workflow `Deploy Package` tras la corrección del pipe `tar -tzf | head` en `.github/workflows/deploy.yml`.
  - Pruebas funcionales E2E en navegador sobre los 12 módulos y los 3 roles.
  - Despliegue y demostración real en dos nodos independientes (Nodo 1 Reverse Proxy -> Nodo 2 Aplicación + PostgreSQL local) con captura de evidencias.
