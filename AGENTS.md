# AGENTS.md — Instrucciones Obligatorias para Agentes de Programación

Este archivo es el **único contrato técnico y punto de contexto principal** para cualquier agente de programación que trabaje en **Proyecto-Gym (G-Fit)**. Unifica las reglas obligatorias de arquitectura, código, base de datos, seguridad, Git y DevSecOps.

> **Skills instaladas**: Las Skills de desarrollo permanecen en su carpeta independiente `.agents/skills/`. Respétalas como apoyo técnico, pero **si una Skill contradice este archivo o las decisiones arquitectónicas aprobadas, prevalece `AGENTS.md`**.

---

## 1. Protocolo obligatorio antes de modificar código

Antes de crear, editar o eliminar cualquier archivo de código o configuración, el agente **debe obligatoriamente**:

1. Leer este archivo (`AGENTS.md`).
2. Leer [docs/arquitectura/arquitectura-objetivo.md](./docs/arquitectura/arquitectura-objetivo.md).
3. Leer [docs/arquitectura/decisiones-arquitectonicas.md](./docs/arquitectura/decisiones-arquitectonicas.md).
4. Revisar el estado real de Git (`git branch --show-current` y `git status --short`) y no sobrescribir cambios existentes ni ajenos.
5. Revisar los archivos reales relacionados con la tarea (código PHP, `database/schema.sql`, migraciones, vistas y el documento específico en `docs/modulos/`).
6. Comprobar que los cambios respetan la arquitectura aprobada y no contradicen ninguna decisión vigente.

---

## 2. Arquitectura y alcance innegociables

- **Arquitectura obligatoria**: **Arquitectura A — PHP 8.x tradicional + MVC + SSR + Nginx Reverse Proxy**.
  - **Nodo 1 (Cliente / Reverse Proxy)**: únicamente **Nginx** reenviando peticiones HTTP al Nodo 2 (sin PHP, sin PHP-FPM, sin PostgreSQL, sin credenciales de BD).
  - **Nodo 2 (Servidor de Aplicación)**: **Nginx + PHP-FPM + PHP 8.x (`pdo`, `pdo_pgsql`, `mbstring`) + PostgreSQL 14+** accesible exclusivamente en loopback/red interna del Nodo 2 (`localhost`).
- **Front Controller**: conservar `public/index.php` con listas blancas estrictas de controladores, acciones públicas y métodos HTTP (`GET`/`POST`).
- **No asumir implementación**: verificar siempre el código y el esquema reales antes de afirmar que algo está implementado o verificado.
- **No inventar requisitos ni resolver unilateralmente decisiones abiertas**: si una tarea depende de una decisión pendiente en [docs/arquitectura/decisiones-arquitectonicas.md](./docs/arquitectura/decisiones-arquitectonicas.md), detenerse y pedir confirmación.

---

## 3. Reglas obligatorias de desarrollo

### 3.1. Código y patrón MVC
- **Estructura estándar**: conservar `config/`, `models/`, `controllers/`, `views/`, `public/`, `database/`, `tests/` (y actualizar `deploy.yml` / scripts si se agregara algún directorio de producción).
- **Separación estricta MVC**:
  - **Modelos (`models/`)**: solo acceso a PostgreSQL (PDO) y lógica transaccional de persistencia. **Prohibido generar HTML** o leer `$_POST`/`$_GET`.
  - **Controladores (`controllers/`)**: recepción HTTP, verificación de método/sesión/RBAC/CSRF, validación de entradas, reglas de negocio, llamadas a modelos, PRG (`302`) y carga de vistas. **Prohibido escribir SQL directo**.
  - **Vistas (`views/`)**: presentación HTML5 SSR con salidas escapadas. **Prohibido ejecutar SQL**, instanciar modelos o contener reglas de negocio.
- **Reutilización**: reutilizar `members`, `classes`, `membership_types`, `payments`, `instructors`, layouts (`views/layouts/{header,footer}.php`), estilos (`public/assets/css/style.css`) y helpers (`Security`, `Validator`, `Auth`, `Permissions`, `Env`) sin duplicar funcionalidades.
- **Calidad y estándares**: compatibilidad con **PHP 8.x**, estándar **PSR-12** (`phpcs`), tipado apto para **PHPStan nivel 5** y PHPDoc claro en clases y métodos públicos. No agregar dependencias externas sin justificación aprobada.
- **Nomenclatura (compatible con Linux case-sensitive)**: inglés para código y BD (`PascalCase` para clases y archivos de clase, `camelCase` para métodos, `snake_case` para SQL); español para interfaz y documentación.

### 3.2. Base de datos (PostgreSQL + PDO)
- Toda conexión debe pasar por `Database::getInstance()->getConnection()` usando **PDO** con `PDO::ATTR_EMULATE_PREPARES => false`.
- Usar siempre **Prepared Statements** (`prepare()` + `execute()`) en toda consulta parametrizada; prohibido concatenar variables en SQL.
- Mantener integridad referencial declarativa (`PRIMARY KEY`, `FOREIGN KEY`, `NOT NULL`, `UNIQUE`, `CHECK`), desactivación lógica + `ON DELETE RESTRICT` en catálogos e índices explícitos sobre FKs y filtros frecuentes.
- Usar **transacciones explícitas** (`beginTransaction()` / `commit()` / `rollBack()`) y bloqueos **`FOR UPDATE`** en operaciones críticas o concurrentes (pagos/renovaciones, casilleros con `uq_locker_active_assignment`, ventas e inventario).
- Mantener la **separación financiera aprobada (ADR-008)**: `payments` solo membresías, `member_services` solo servicios y `product_sales` solo productos.
- Todo script SQL (`database/schema.sql`, migraciones y semillas) debe ser **100 % idempotente** (`IF NOT EXISTS`, `ON CONFLICT ... DO NOTHING`) y verificarse ejecutándolo dos veces seguidas con `psql -v ON_ERROR_STOP=1`.

### 3.3. Seguridad y control de acceso
- **Validación en servidor**: validar tipos, rangos, longitudes, listas blancas, rutas locales de imágenes (`Validator::isValidLocalImagePath()`) y existencia de FKs siempre en servidor; nunca confiar solo en HTML5/JS.
- **XSS y CSP**: escapar toda salida dinámica con `Security::e()` (`htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`) y mantener compatibilidad con CSP estricta (`default-src 'self'; style-src 'self'; script-src 'self'`, sin JS ni `style=` inline ni recursos externos).
- **CSRF y métodos HTTP**: proteger todos los formularios `POST` con `Security::csrfField()` y validación `hash_equals()`. **Prohibido** usar `GET` para eliminaciones o cambios de estado; responder `HTTP 405` si se usa un método indebido y aplicar PRG tras mutaciones.
- **Autenticación y roles definitivos (ADR-005)**: validar sesión y permisos siempre en servidor mediante `config/Permissions.php`. Existen exclusivamente **dos roles de acceso**: **`admin`** y **`employee`**. Los instructores son únicamente registros de negocio en `instructors` sin cuenta ni acceso al sistema.
- **Secretos y errores**: **prohibido** guardar secretos o contraseñas en Git (usar `.env` fuera de Git y variables de entorno) o exponer excepciones internas (`$e->getMessage()`, SQLSTATE, rutas) al usuario; registrar en logs y responder códigos HTTP semánticos (`400`, `403`, `404`, `405`, `500`).
- Detalle completo en [docs/seguridad/criterios-seguridad.md](./docs/seguridad/criterios-seguridad.md).

### 3.4. Git y DevSecOps
- Revisar `git status --short` y la rama activa antes de empezar; trabajar cambios grandes en ramas dedicadas sin mezclar módulos distintos y sin sobrescribir cambios ajenos.
- **No ejecutar `git commit`, `git push` ni `git merge` sin autorización expresa del usuario.**
- Ejecutar validaciones y pruebas ([docs/desarrollo/estrategia-pruebas.md](./docs/desarrollo/estrategia-pruebas.md)) antes de dar un cambio por terminado.
- **Prohibido ocultar fallos en CI** con `continue-on-error: true`, `|| true`, `@` supresor o exclusiones arbitrarias ([docs/seguridad/criterios-devsecops.md](./docs/seguridad/criterios-devsecops.md)).

---

## 4. Prohibiciones absolutas

- Migrar a SPA, React, Vue, Angular, Laravel, Symfony o Node.js sin aprobación expresa.
- Sustituir SSR por `fetch()`, AJAX, CORS o una API REST entre Nodo 1 y Nodo 2.
- Conectar el navegador o el Nodo 1 directamente a PostgreSQL, o almacenar credenciales de BD en el Nodo 1 o en Git.
- Exponer PostgreSQL a la red externa (`listen_addresses = '*'`).
- Incluir recomendaciones médicas o diagnósticos nutricionales en el módulo de alimentación y dietas.
- Declarar como implementado o probado algo que no ha sido verificado realmente.

---

## 5. Mapa de documentación vigente

- **Guías operativas en raíz**: `README.md` *(original del docente + sección opcional de Docker)*, `INSTRUCCIONES_EJECUCION.md`, `DESPLIEGUE_DOS_NODOS.md`, `DEVSECOPS.md`, `INFORME_SANEAMIENTO_FASE3.md`.
- **Arquitectura (`docs/arquitectura/`)**: [arquitectura-objetivo.md](./docs/arquitectura/arquitectura-objetivo.md), [comunicacion-dos-nodos.md](./docs/arquitectura/comunicacion-dos-nodos.md), [decisiones-arquitectonicas.md](./docs/arquitectura/decisiones-arquitectonicas.md).
- **Base de datos (`docs/base-datos/`)**: [diagrama-er.md](./docs/base-datos/diagrama-er.md) *(esquema real en `database/schema.sql` y `database/migrations/`)*.
- **Módulos funcionales (`docs/modulos/`)**: [servicios.md](./docs/modulos/servicios.md), [casilleros.md](./docs/modulos/casilleros.md), [rutinas-ejercicios.md](./docs/modulos/rutinas-ejercicios.md), [alimentacion-dietas.md](./docs/modulos/alimentacion-dietas.md), [accesos.md](./docs/modulos/accesos.md), [productos-gym.md](./docs/modulos/productos-gym.md).
- **Seguridad y DevSecOps (`docs/seguridad/`)**: [criterios-seguridad.md](./docs/seguridad/criterios-seguridad.md), [criterios-devsecops.md](./docs/seguridad/criterios-devsecops.md).
- **Desarrollo y pruebas (`docs/desarrollo/`)**: [plan-desarrollo.md](./docs/desarrollo/plan-desarrollo.md), [estrategia-pruebas.md](./docs/desarrollo/estrategia-pruebas.md).
