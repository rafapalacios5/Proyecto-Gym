-- Script de datos de demostración idempotente (~30 registros por módulo) — Proyecto Gym
-- NO se ejecuta en CI (schema.sql mantiene las semillas mínimas exactas de pruebas).
-- Ejecutar en entornos de demostración después de schema.sql y las migraciones:
--   psql -v ON_ERROR_STOP=1 -d gimnasio_db -f database/seed_demo.sql

BEGIN;

-- ============================================================================
-- 1. Miembros (3 base + 27 demo = 30 miembros: 25 activos, 3 inactivos, 2 suspendidos)
-- ============================================================================
INSERT INTO members (name, email, phone, registration_date, status) VALUES
    ('Sofía Mendoza', 'sofia.mendoza@gymdemo.local', '0991100001', CURRENT_DATE - 320, 'active'),
    ('Mateo Herrera', 'mateo.herrera@gymdemo.local', '0991100002', CURRENT_DATE - 305, 'active'),
    ('Valentina Castro', 'valentina.castro@gymdemo.local', '0991100003', CURRENT_DATE - 290, 'active'),
    ('Sebastián Morales', 'sebastian.morales@gymdemo.local', '0991100004', CURRENT_DATE - 275, 'active'),
    ('Camila Paredes', 'camila.paredes@gymdemo.local', '0991100005', CURRENT_DATE - 260, 'active'),
    ('Diego Salazar', 'diego.salazar@gymdemo.local', '0991100006', CURRENT_DATE - 245, 'active'),
    ('Isabella Vega', 'isabella.vega@gymdemo.local', '0991100007', CURRENT_DATE - 230, 'active'),
    ('Andrés Cordero', 'andres.cordero@gymdemo.local', '0991100008', CURRENT_DATE - 215, 'active'),
    ('Lucía Zambrano', 'lucia.zambrano@gymdemo.local', '0991100009', CURRENT_DATE - 200, 'active'),
    ('Gabriel Ortiz', 'gabriel.ortiz@gymdemo.local', '0991100010', CURRENT_DATE - 185, 'active'),
    ('Paula Navarro', 'paula.navarro@gymdemo.local', '0991100011', CURRENT_DATE - 170, 'active'),
    ('Nicolás Benítez', 'nicolas.benitez@gymdemo.local', '0991100012', CURRENT_DATE - 155, 'active'),
    ('Daniela Ríos', 'daniela.rios@gymdemo.local', '0991100013', CURRENT_DATE - 140, 'active'),
    ('Alejandro Vargas', 'alejandro.vargas@gymdemo.local', '0991100014', CURRENT_DATE - 125, 'active'),
    ('Mariana Delgado', 'mariana.delgado@gymdemo.local', '0991100015', CURRENT_DATE - 110, 'active'),
    ('Esteban Acosta', 'esteban.acosta@gymdemo.local', '0991100016', CURRENT_DATE - 95, 'active'),
    ('Gabriela Romero', 'gabriela.romero@gymdemo.local', '0991100017', CURRENT_DATE - 85, 'active'),
    ('Fernando Silva', 'fernando.silva@gymdemo.local', '0991100018', CURRENT_DATE - 75, 'active'),
    ('Andrea Cabrera', 'andrea.cabrera@gymdemo.local', '0991100019', CURRENT_DATE - 65, 'active'),
    ('Javier Espinosa', 'javier.espinosa@gymdemo.local', '0991100020', CURRENT_DATE - 55, 'active'),
    ('Natalia Guerrero', 'natalia.guerrero@gymdemo.local', '0991100021', CURRENT_DATE - 45, 'active'),
    ('Ricardo Flores', 'ricardo.flores@gymdemo.local', '0991100022', CURRENT_DATE - 35, 'active'),
    ('Verónica León', 'veronica.leon@gymdemo.local', '0991100023', CURRENT_DATE - 240, 'inactive'),
    ('Héctor Ponce', 'hector.ponce@gymdemo.local', '0991100024', CURRENT_DATE - 210, 'inactive'),
    ('Mónica Tapia', 'monica.tapia@gymdemo.local', '0991100025', CURRENT_DATE - 180, 'inactive'),
    ('Cristian Ibarra', 'cristian.ibarra@gymdemo.local', '0991100026', CURRENT_DATE - 150, 'suspended'),
    ('Lorena Chávez', 'lorena.chavez@gymdemo.local', '0991100027', CURRENT_DATE - 120, 'suspended')
ON CONFLICT (email) DO NOTHING;

-- ============================================================================
-- 2. Instructores (3 base + 27 demo = 30 instructores, entidad de negocio ADR-003)
-- ============================================================================
INSERT INTO instructors (name, email, phone, specialization, hire_date, status) VALUES
    ('Roberto Mena', 'roberto.mena@gimnasio.local', '0982200001', 'Hipertrofia', '2023-04-01', 'active'),
    ('Carolina Torres', 'carolina.torres@gimnasio.local', '0982200002', 'Spinning', '2023-05-12', 'active'),
    ('Martín Aguilar', 'martin.aguilar@gimnasio.local', '0982200003', 'Fuerza y Powerlifting', '2023-06-05', 'active'),
    ('Elena Domínguez', 'elena.dominguez@gimnasio.local', '0982200004', 'Zumba y Baile Fitness', '2023-07-10', 'active'),
    ('Óscar Villacís', 'oscar.villacis@gimnasio.local', '0982200005', 'Boxeo Fitness', '2023-08-15', 'active'),
    ('Patricia Molina', 'patricia.molina@gimnasio.local', '0982200006', 'Entrenamiento Funcional', '2023-09-01', 'active'),
    ('Sergio Carrillo', 'sergio.carrillo@gimnasio.local', '0982200007', 'Calistenia', '2023-10-03', 'active'),
    ('Claudia Suárez', 'claudia.suarez@gimnasio.local', '0982200008', 'Movilidad y Estiramiento', '2023-11-11', 'active'),
    ('David Cevallos', 'david.cevallos@gimnasio.local', '0982200009', 'Entrenamiento HIIT', '2023-12-01', 'active'),
    ('Fernanda Ruales', 'fernanda.ruales@gimnasio.local', '0982200010', 'Pilates Reformer', '2024-01-14', 'active'),
    ('Jorge Maldonado', 'jorge.maldonado@gimnasio.local', '0982200011', 'Halterofilia', '2024-02-02', 'active'),
    ('Silvia Núñez', 'silvia.nunez@gimnasio.local', '0982200012', 'Yoga Vinyasa', '2024-03-08', 'active'),
    ('Raúl Escobar', 'raul.escobar@gimnasio.local', '0982200013', 'TRX y Suspensión', '2024-04-17', 'active'),
    ('Diana Quintero', 'diana.quintero@gimnasio.local', '0982200014', 'Glúteo y Core', '2024-05-20', 'active'),
    ('Iván Palacios', 'ivan.palacios@gimnasio.local', '0982200015', 'Atletismo y Resistencia', '2024-06-11', 'active'),
    ('Mabel Andrade', 'mabel.andrade@gimnasio.local', '0982200016', 'Body Pump', '2024-07-04', 'active'),
    ('Fabián Bustamante', 'fabian.bustamante@gimnasio.local', '0982200017', 'Kickboxing Fitness', '2024-08-19', 'active'),
    ('Adriana Jaramillo', 'adriana.jaramillo@gimnasio.local', '0982200018', 'GAP y Tonificación', '2024-09-09', 'active'),
    ('Bruno Alarcón', 'bruno.alarcon@gimnasio.local', '0982200019', 'Kettlebell Training', '2024-10-14', 'active'),
    ('Karina Velásquez', 'karina.velasquez@gimnasio.local', '0982200020', 'Aerobic Step', '2024-11-02', 'active'),
    ('Mauricio Freire', 'mauricio.freire@gimnasio.local', '0982200021', 'Fuerza Atlética', '2024-12-01', 'active'),
    ('Tatiana Córdova', 'tatiana.cordova@gimnasio.local', '0982200022', 'Yoga Restaurativo', '2025-01-10', 'active'),
    ('Leonardo Pineda', 'leonardo.pineda@gimnasio.local', '0982200023', 'Circuitos Metabólicos', '2025-02-05', 'active'),
    ('Juliana Narváez', 'juliana.narvaez@gimnasio.local', '0982200024', 'Barre Fitness', '2025-03-12', 'active'),
    ('Gustavo Proaño', 'gustavo.proano@gimnasio.local', '0982200025', 'Remo Indoor', '2023-06-22', 'inactive'),
    ('Melissa Romero', 'melissa.romero@gimnasio.local', '0982200026', 'Pilates Mat', '2023-08-03', 'inactive'),
    ('Eduardo Lema', 'eduardo.lema@gimnasio.local', '0982200027', 'Entrenamiento Militar', '2023-09-18', 'inactive')
ON CONFLICT (email) DO NOTHING;

-- ============================================================================
-- 3. Clases (3 base + 27 demo = 30 clases vinculadas a instructores reales)
-- ============================================================================
INSERT INTO classes (name, instructor, instructor_id, schedule_time, schedule_days, capacity, description)
SELECT v.name, v.instructor, i.id, v.schedule_time, v.schedule_days, v.capacity, v.description
FROM (
    VALUES
        ('Spinning Amanecer', 'Carolina Torres', '06:30:00'::TIME, 'Lunes, Miércoles, Viernes', 24, 'Ciclismo indoor con intervalos de resistencia'),
        ('Fuerza Base', 'Martín Aguilar', '07:00:00'::TIME, 'Martes, Jueves', 16, 'Técnica en sentadilla, press y peso muerto'),
        ('HIIT Quema Grasa', 'David Cevallos', '07:30:00'::TIME, 'Lunes, Miércoles, Viernes', 20, 'Intervalos de alta intensidad de 45 minutos'),
        ('Movilidad Articular', 'Claudia Suárez', '08:30:00'::TIME, 'Martes, Jueves, Sábado', 22, 'Trabajo de rango de movimiento y postura'),
        ('Zumba Energía', 'Elena Domínguez', '09:00:00'::TIME, 'Lunes, Miércoles, Viernes', 30, 'Coreografías cardiovasculares de ritmo latino'),
        ('Pilates Reformer', 'Fernanda Ruales', '09:30:00'::TIME, 'Martes, Jueves', 12, 'Fortalecimiento de core con máquinas reformer'),
        ('GAP Intensivo', 'Adriana Jaramillo', '10:30:00'::TIME, 'Lunes, Miércoles, Viernes', 20, 'Enfoque en glúteos, abdomen y piernas'),
        ('Yoga Vinyasa', 'Silvia Núñez', '11:00:00'::TIME, 'Martes, Jueves, Sábado', 18, 'Secuencias fluidas sincronizadas con respiración'),
        ('TRX Suspensión', 'Raúl Escobar', '12:00:00'::TIME, 'Lunes, Miércoles, Viernes', 14, 'Entrenamiento completo con correas de suspensión'),
        ('Funcional Express', 'Patricia Molina', '12:30:00'::TIME, 'Martes, Jueves', 18, 'Circuito funcional de 40 minutos al mediodía'),
        ('Body Pump', 'Mabel Andrade', '13:00:00'::TIME, 'Lunes, Miércoles, Viernes', 22, 'Resistencia muscular con barra y discos'),
        ('Glúteo y Core', 'Diana Quintero', '15:00:00'::TIME, 'Martes, Jueves', 20, 'Activación y tonificación de zona media'),
        ('Calistenia Progresiva', 'Sergio Carrillo', '16:00:00'::TIME, 'Lunes, Miércoles, Viernes', 15, 'Dominadas, fondos y control corporal'),
        ('Kettlebell Power', 'Bruno Alarcón', '16:30:00'::TIME, 'Martes, Jueves', 16, 'Swings, cargadas y fuerza explosiva con pesas rusas'),
        ('Boxeo Fitness', 'Óscar Villacís', '17:00:00'::TIME, 'Lunes, Miércoles, Viernes', 20, 'Combinaciones de saco, sombra y acondicionamiento'),
        ('Aerobic Step', 'Karina Velásquez', '17:30:00'::TIME, 'Martes, Jueves', 22, 'Cardio coordinativo sobre plataforma step'),
        ('Hipertrofia Tren Superior', 'Roberto Mena', '18:30:00'::TIME, 'Lunes, Miércoles', 16, 'Volumen controlado para pecho, espalda y brazos'),
        ('Spinning Nocturno', 'Carolina Torres', '19:00:00'::TIME, 'Martes, Jueves', 24, 'Sesión de escalada y sprints con música'),
        ('Kickboxing Cardio', 'Fabián Bustamante', '19:30:00'::TIME, 'Lunes, Miércoles, Viernes', 20, 'Golpeo técnico y resistencia aeróbica'),
        ('Halterofilia Técnica', 'Jorge Maldonado', '18:00:00'::TIME, 'Lunes, Miércoles', 12, 'Arranque y envión supervisado por bloques'),
        ('Circuitos Metabólicos', 'Leonardo Pineda', '20:00:00'::TIME, 'Martes, Jueves', 18, 'Estaciones cronometradas de acondicionamiento'),
        ('Yoga Restaurativo', 'Tatiana Córdova', '20:30:00'::TIME, 'Lunes, Miércoles, Viernes', 18, 'Descarga muscular y relajación al final del día'),
        ('Running Indoor', 'Iván Palacios', '06:00:00'::TIME, 'Martes, Jueves', 15, 'Series de velocidad y técnica de carrera en cinta'),
        ('Fuerza Atlética', 'Mauricio Freire', '17:00:00'::TIME, 'Martes, Jueves, Sábado', 16, 'Potencia de piernas, trineos y saltos pliométricos'),
        ('Barre Fitness', 'Juliana Narváez', '11:30:00'::TIME, 'Lunes, Miércoles, Viernes', 16, 'Trabajo isométrico de resistencia y equilibrio'),
        ('CrossFit Sábado Team', 'Pedro Rodríguez', '09:00:00'::TIME, 'Sábado', 24, 'WOD en parejas para toda la comunidad'),
        ('Estiramiento Dominical', 'Ana Martínez', '10:00:00'::TIME, 'Domingo', 25, 'Sesión guiada de flexibilidad y recuperación activa')
) AS v(name, instructor, schedule_time, schedule_days, capacity, description)
LEFT JOIN instructors i ON LOWER(TRIM(i.name)) = LOWER(TRIM(v.instructor))
ON CONFLICT (name, schedule_time, schedule_days) DO NOTHING;

-- ============================================================================
-- 4. Servicios (3 base + 27 demo = 30 servicios)
-- ============================================================================
INSERT INTO services (name, description, price, duration_minutes, status) VALUES
    ('Planificación de Entrenamiento', 'Diseño mensual de microciclos según metas deportivas', 30.00, 50, 'active'),
    ('Sesión de Masaje Deportivo', 'Descarga muscular focalizada post-entrenamiento', 40.00, 60, 'active'),
    ('Evaluación de Composición Corporal', 'Medición por bioimpedancia y pliegues con reporte', 25.00, 30, 'active'),
    ('Entrenamiento en Pareja', 'Sesión guiada personalizada para dos miembros', 55.00, 60, 'active'),
    ('Clase Privada de Boxeo', 'Técnica individual de golpeo, guardia y desplazamientos', 38.00, 60, 'active'),
    ('Clase Privada de Yoga', 'Práctica adaptada de postura, movilidad y respiración', 35.00, 60, 'active'),
    ('Clase Privada de Pilates', 'Sesión uno a uno enfocada en control central', 42.00, 55, 'active'),
    ('Baño de Contraste Térmico', 'Circuito de inmersión fría y recuperación muscular', 18.00, 25, 'active'),
    ('Alquiler de Toalla Premium', 'Paquete mensual de toalla higienizada por visita', 12.00, 15, 'active'),
    ('Estacionamiento Preferencial', 'Acceso mensual a parqueadero cubierto del gimnasio', 25.00, 30, 'active'),
    ('Locker VIP Mensual', 'Reserva exclusiva de casillero amplio todo el mes', 20.00, 30, 'active'),
    ('Orientación de Organización Alimentaria', 'Sesión administrativa para estructurar horarios de comidas', 28.00, 45, 'active'),
    ('Test de Fuerza Máxima', 'Protocolo seguro de medición de marcas básicas', 30.00, 60, 'active'),
    ('Test de Resistencia Aeróbica', 'Evaluación progresiva en cinta o remo indoor', 28.00, 45, 'active'),
    ('Sesión de Liberación Miofascial', 'Trabajo guiado con foam roller y pistola de percusión', 22.00, 35, 'active'),
    ('Entrenamiento Funcional Privado', 'Circuito 1 a 1 orientado a agilidad y potencia', 36.00, 60, 'active'),
    ('Técnica de Halterofilia', 'Corrección biomecánica de levantamientos olímpicos', 45.00, 60, 'active'),
    ('Sesión de Calistenia Privada', 'Progresiones personalizadas de dominadas y muscle-up', 35.00, 60, 'active'),
    ('Crioterapia Localizada', 'Aplicación controlada en zonas de alta carga', 24.00, 20, 'active'),
    ('Presoterapia de Piernas', 'Botas de compresión neumática para recuperación', 26.00, 30, 'active'),
    ('Inducción Completa de Máquinas', 'Recorrido guiado por toda la sala de musculación', 15.00, 45, 'active'),
    ('Preparación Carrera 10K', 'Seguimiento grupal semanal para corredores', 45.00, 75, 'active'),
    ('Preparación Hyrox Simulación', 'Entrenamiento combinado de estaciones y carrera', 40.00, 70, 'active'),
    ('Sesión de Estiramiento Asistido', 'Flexibilidad pasiva guiada para tren superior e inferior', 28.00, 40, 'active'),
    ('Guardería Deportiva por Hora', 'Zona supervisada para niños mientras entrenan los padres', 10.00, 60, 'active'),
    ('Pase de Invitado Diario', 'Acceso de un día para acompañante de miembro activo', 12.00, 120, 'active'),
    ('Taller de Movilidad de Cadera', 'Sesión grupal especial de fin de mes', 18.00, 50, 'inactive')
ON CONFLICT (name) DO NOTHING;

-- ============================================================================
-- 5. Casilleros (5 base + 25 demo = 30 casilleros: L-001 a L-030)
-- ============================================================================
INSERT INTO lockers (code, location, size, status, notes) VALUES
    ('L-006', 'Vestuario Hombres', 'medium', 'available', 'Fila A'),
    ('L-007', 'Vestuario Hombres', 'large', 'available', 'Fila A — amplio'),
    ('L-008', 'Vestuario Hombres', 'small', 'available', 'Fila B'),
    ('L-009', 'Vestuario Hombres', 'medium', 'available', 'Fila B'),
    ('L-010', 'Vestuario Hombres', 'large', 'available', 'Fila B — esquina'),
    ('L-011', 'Vestuario Mujeres', 'medium', 'available', 'Fila A'),
    ('L-012', 'Vestuario Mujeres', 'large', 'available', 'Fila A — amplio'),
    ('L-013', 'Vestuario Mujeres', 'small', 'available', 'Fila B'),
    ('L-014', 'Vestuario Mujeres', 'medium', 'available', 'Fila B'),
    ('L-015', 'Vestuario Mujeres', 'large', 'available', 'Fila B — esquina'),
    ('L-016', 'Zona Cardio', 'small', 'available', 'Cerca de cintas'),
    ('L-017', 'Zona Cardio', 'medium', 'available', 'Cerca de bicicletas'),
    ('L-018', 'Zona Cardio', 'medium', 'available', 'Pasillo norte'),
    ('L-019', 'Zona Pesas', 'large', 'available', 'Ideal para cinturón y vendas'),
    ('L-020', 'Zona Pesas', 'large', 'available', 'Junto a racks'),
    ('L-021', 'Zona Pesas', 'medium', 'available', 'Pasillo central'),
    ('L-022', 'Zona Funcional', 'medium', 'available', 'Frente al césped'),
    ('L-023', 'Zona Funcional', 'large', 'available', 'Espacio para mochila'),
    ('L-024', 'Zona Funcional', 'small', 'available', 'Llaves y celular'),
    ('L-025', 'Recepción VIP', 'large', 'available', 'Casillero preferencial'),
    ('L-026', 'Recepción VIP', 'large', 'available', 'Casillero preferencial'),
    ('L-027', 'Zona Sauna', 'medium', 'available', 'Resistente a humedad'),
    ('L-028', 'Zona Sauna', 'medium', 'available', 'Resistente a humedad'),
    ('L-029', 'Vestuario Hombres', 'small', 'maintenance', 'Bisagra en ajuste'),
    ('L-030', 'Vestuario Mujeres', 'medium', 'maintenance', 'Cambio de cerradura')
ON CONFLICT (code) DO NOTHING;

-- ============================================================================
-- 6. Productos (4 base + 26 demo = 30 productos con imágenes locales CSP 'self')
-- ============================================================================
UPDATE products SET image_url = '/assets/img/products/proteina.jpg' WHERE sku = 'SUP-001' AND image_url IS NULL;
UPDATE products SET image_url = '/assets/img/products/bebida.jpg' WHERE sku = 'BEB-001' AND image_url IS NULL;
UPDATE products SET image_url = '/assets/img/products/accesorios.jpg' WHERE sku = 'ACC-001' AND image_url IS NULL;
UPDATE products SET image_url = '/assets/img/products/indumentaria.jpg' WHERE sku = 'IND-001' AND image_url IS NULL;

INSERT INTO products (sku, name, category, description, price, stock, min_stock, status, image_url) VALUES
    ('SUP-002', 'Creatina Monohidratada 300g', 'Suplementos', 'Micronizada sin sabor — 60 servicios', 28.00, 18, 5, 'active', '/assets/img/products/proteina.jpg'),
    ('SUP-003', 'Proteína Isolate Chocolate 2lb', 'Suplementos', 'Aislado de suero de rápida absorción', 56.00, 10, 4, 'active', '/assets/img/products/proteina.jpg'),
    ('SUP-004', 'BCAA 2:1:1 Frutos Rojos 300g', 'Suplementos', 'Aminoácidos ramificados intra-entreno', 26.50, 14, 5, 'active', '/assets/img/products/proteina.jpg'),
    ('SUP-005', 'Pre-Entreno Nitro Lime 30 Serv', 'Suplementos', 'Fórmula energética con beta-alanina y cafeína', 34.00, 9, 4, 'active', '/assets/img/products/proteina.jpg'),
    ('SUP-006', 'Glutamina Pura 250g', 'Suplementos', 'Apoyo para recuperación tras sesiones intensas', 24.00, 11, 4, 'active', '/assets/img/products/proteina.jpg'),
    ('SUP-007', 'Electrolitos en Polvo Limón', 'Suplementos', 'Reposición de minerales sin azúcar añadida', 19.50, 16, 5, 'active', '/assets/img/products/proteina.jpg'),
    ('BEB-002', 'Agua Mineral Sport 750ml', 'Bebidas', 'Botella ergonómica con tapa deportiva', 1.50, 48, 15, 'active', '/assets/img/products/bebida.jpg'),
    ('BEB-003', 'Bebida Energética Zero 355ml', 'Bebidas', 'Sin calorías con vitaminas del complejo B', 3.25, 25, 8, 'active', '/assets/img/products/bebida.jpg'),
    ('BEB-004', 'Batido Proteico Listo 330ml', 'Bebidas', '25g de proteína lista para tomar sabor café', 4.50, 20, 8, 'active', '/assets/img/products/bebida.jpg'),
    ('BEB-005', 'Agua de Coco Natural 500ml', 'Bebidas', 'Hidratación natural fuente de potasio', 2.80, 22, 8, 'active', '/assets/img/products/bebida.jpg'),
    ('ACC-002', 'Shaker Mezclador 700ml Negro', 'Accesorios', 'Libre de BPA con rejilla anti-grumos', 12.00, 19, 5, 'active', '/assets/img/products/accesorios.jpg'),
    ('ACC-003', 'Straps de Levantamiento Algodón', 'Accesorios', 'Agarre reforzado para peso muerto y remos', 14.50, 15, 4, 'active', '/assets/img/products/accesorios.jpg'),
    ('ACC-004', 'Cinturón Lumbar Neopreno', 'Accesorios', 'Soporte abdominal con cierre de velcro doble', 32.00, 7, 3, 'active', '/assets/img/products/accesorios.jpg'),
    ('ACC-005', 'Cuerda de Saltar Velocidad Pro', 'Accesorios', 'Cable de acero recubierto con rodamientos', 16.00, 13, 4, 'active', '/assets/img/products/accesorios.jpg'),
    ('ACC-006', 'Toalla Microfibra Gimnasio', 'Accesorios', 'Secado rápido 50x100cm color grafito', 11.00, 24, 6, 'active', '/assets/img/products/accesorios.jpg'),
    ('ACC-007', 'Candado de Combinación 4 Dígitos', 'Accesorios', 'Cuerpo metálico ideal para casilleros', 9.50, 3, 5, 'active', '/assets/img/products/accesorios.jpg'),
    ('IND-002', 'Short Deportivo Training Negro', 'Indumentaria', 'Tela ligera con bolsillos con cierre', 24.00, 12, 4, 'active', '/assets/img/products/indumentaria.jpg'),
    ('IND-003', 'Leggings Compresión Alta', 'Indumentaria', 'Cintura alta con ajuste anatómico', 34.00, 10, 4, 'active', '/assets/img/products/indumentaria.jpg'),
    ('IND-004', 'Sudadera con Capucha Gym Studio', 'Indumentaria', 'Algodón peinado edición oficial del gimnasio', 42.00, 6, 3, 'active', '/assets/img/products/indumentaria.jpg'),
    ('IND-005', 'Medias Deportivas Pack x3', 'Indumentaria', 'Refuerzo en talón y arco plantar', 13.00, 20, 6, 'active', '/assets/img/products/indumentaria.jpg'),
    ('EQP-001', 'Set Bandas Elásticas Resistencia x5', 'Equipamiento', 'Cinco niveles con anclaje de puerta y bolsa', 29.00, 11, 4, 'active', '/assets/img/products/equipamiento.jpg'),
    ('EQP-002', 'Colchoneta Yoga Antideslizante 6mm', 'Equipamiento', 'Espuma TPE de alta densidad con correa', 27.00, 9, 3, 'active', '/assets/img/products/equipamiento.jpg'),
    ('EQP-003', 'Rodillo Foam Roller Texturizado', 'Equipamiento', 'Recuperación miofascial de 33 cm', 21.00, 8, 3, 'active', '/assets/img/products/equipamiento.jpg'),
    ('EQP-004', 'Mancuernas Neopreno Par 4kg', 'Equipamiento', 'Recubrimiento antideslizante para casa', 36.00, 0, 2, 'active', '/assets/img/products/equipamiento.jpg'),
    ('SNK-001', 'Barra Proteica Chocolate Mani 60g', 'Snacks Fit', '20g de proteína y bajo contenido de azúcar', 3.50, 35, 10, 'active', '/assets/img/products/snacks.jpg'),
    ('SNK-002', 'Mix Frutos Secos Energía 100g', 'Snacks Fit', 'Almendras, nueces, arándanos y semillas', 4.00, 26, 8, 'inactive', '/assets/img/products/snacks.jpg')
ON CONFLICT (sku) DO NOTHING;

-- ============================================================================
-- 7. Bloques relacionales idempotentes (30 registros por cada entidad dependiente)
--    Pagos (ADR-004), Contrataciones de Servicios, Asignaciones de Casilleros,
--    Rutinas + 120 Ejercicios, Dietas + 150 Comidas, Accesos, Ventas + Kardex.
-- ============================================================================
DO $$
DECLARE
    v_member_ids INTEGER[];
    v_active_member_ids INTEGER[];
    v_inactive_member_ids INTEGER[];
    v_instructor_ids INTEGER[];
    v_service_ids INTEGER[];
    v_product_ids INTEGER[];
    v_locker_ids INTEGER[];
    v_mt_mensual INTEGER;
    v_mt_trimestral INTEGER;
    v_mt_anual INTEGER;
    v_operator_user_id INTEGER;

    i INTEGER;
    v_mid INTEGER;
    v_iid INTEGER;
    v_sid INTEGER;
    v_pid INTEGER;
    v_lid INTEGER;
    v_rid INTEGER;
    v_dpid INTEGER;
    v_sale_id INTEGER;
    v_pay_id INTEGER;
    v_mt_id INTEGER;
    v_amount NUMERIC(10, 2);
    v_cov_start DATE;
    v_cov_end DATE;
    v_method VARCHAR(50);
    v_price NUMERIC(10, 2);
    v_qty INTEGER;
    v_stock_now INTEGER;
    v_tag TEXT;

    v_routine_imgs TEXT[] := ARRAY[
        '/assets/img/routines/hipertrofia.jpg',
        '/assets/img/routines/fuerza.jpg',
        '/assets/img/routines/cardio.jpg',
        '/assets/img/routines/funcional.jpg',
        '/assets/img/routines/calistenia.jpg',
        '/assets/img/routines/movilidad.jpg'
    ];
    v_routine_titles TEXT[] := ARRAY[
        'Hipertrofia Torso-Pierna',
        'Fuerza Base 5x5',
        'Acondicionamiento Cardio HIIT',
        'Circuito Funcional Completo',
        'Calistenia y Control Corporal',
        'Movilidad y Estabilidad Core'
    ];
    v_routine_goals TEXT[] := ARRAY[
        'Incremento de masa muscular magra',
        'Mejora de marcas en básicos compuestos',
        'Resistencia cardiovascular y quema calórica',
        'Potencia, agilidad y coordinación',
        'Dominio de ejercicios con peso corporal',
        'Postura, flexibilidad y prevención de sobrecargas'
    ];
    v_levels TEXT[] := ARRAY['beginner', 'intermediate', 'advanced'];

    v_diet_imgs TEXT[] := ARRAY[
        '/assets/img/diets/balanceado.jpg',
        '/assets/img/diets/proteico.jpg',
        '/assets/img/diets/definicion.jpg',
        '/assets/img/diets/volumen.jpg',
        '/assets/img/diets/vegetariano.jpg',
        '/assets/img/diets/recuperacion.jpg'
    ];
    v_diet_titles TEXT[] := ARRAY[
        'Plan Semanal Balanceado',
        'Esquema Alto en Proteína',
        'Organización Ligera 5 Comidas',
        'Menú Energético de Volumen',
        'Plan Vegetariano Equilibrado',
        'Pauta de Hidratación y Recuperación'
    ];
    v_diet_goals TEXT[] := ARRAY[
        'Organización diaria de 5 comidas equilibradas',
        'Priorizar fuentes proteicas en horarios regulares',
        'Porciones ligeras con vegetales y proteína magra',
        'Aporte calórico organizado para entrenamientos intensos',
        'Combinación variada de legumbres, granos y vegetales',
        'Comidas ligeras y batidos naturales post-entreno'
    ];
    v_diet_kcal INTEGER[] := ARRAY[2100, 2400, 1800, 2850, 2000, 2200];
BEGIN
    SELECT ARRAY(SELECT id FROM members ORDER BY id ASC) INTO v_member_ids;
    SELECT ARRAY(SELECT id FROM members WHERE status = 'active' ORDER BY id ASC) INTO v_active_member_ids;
    SELECT ARRAY(SELECT id FROM members WHERE status <> 'active' ORDER BY id ASC) INTO v_inactive_member_ids;
    SELECT ARRAY(SELECT id FROM instructors WHERE status = 'active' ORDER BY id ASC) INTO v_instructor_ids;
    SELECT ARRAY(SELECT id FROM services WHERE status = 'active' ORDER BY id ASC) INTO v_service_ids;
    SELECT ARRAY(SELECT id FROM products WHERE status = 'active' ORDER BY id ASC) INTO v_product_ids;
    SELECT ARRAY(SELECT id FROM lockers ORDER BY code ASC) INTO v_locker_ids;

    SELECT id INTO v_mt_mensual FROM membership_types WHERE name = 'Mensual' LIMIT 1;
    SELECT id INTO v_mt_trimestral FROM membership_types WHERE name = 'Trimestral' LIMIT 1;
    SELECT id INTO v_mt_anual FROM membership_types WHERE name = 'Anual' LIMIT 1;
    SELECT id INTO v_operator_user_id FROM users WHERE role = 'employee' ORDER BY id ASC LIMIT 1;
    IF v_operator_user_id IS NULL THEN
        SELECT id INTO v_operator_user_id FROM users ORDER BY id ASC LIMIT 1;
    END IF;

    -- ------------------------------------------------------------------------
    -- 7.1 Pagos de membresías (30 registros ADR-004: 22 vigentes, 8 vencidos)
    -- ------------------------------------------------------------------------
    FOR i IN 1..30 LOOP
        v_tag := '[DEMO-PAY-' || LPAD(i::TEXT, 2, '0') || ']';
        IF NOT EXISTS (SELECT 1 FROM payments WHERE notes LIKE v_tag || '%') THEN
            IF i <= 22 THEN
                v_mid := v_active_member_ids[((i - 1) % array_length(v_active_member_ids, 1)) + 1];
                IF i % 3 = 1 THEN
                    v_mt_id := v_mt_mensual;
                    v_amount := 50.00;
                    v_cov_start := CURRENT_DATE - (i % 12);
                    v_cov_end := v_cov_start + 29;
                ELSIF i % 3 = 2 THEN
                    v_mt_id := v_mt_trimestral;
                    v_amount := 135.00;
                    v_cov_start := CURRENT_DATE - (10 + (i % 20));
                    v_cov_end := v_cov_start + 89;
                ELSE
                    v_mt_id := v_mt_anual;
                    v_amount := 500.00;
                    v_cov_start := CURRENT_DATE - (25 + (i % 40));
                    v_cov_end := v_cov_start + 364;
                END IF;
            ELSE
                -- 8 pagos históricos vencidos (para demostrar historial y accesos denegados)
                v_mid := v_member_ids[((21 + (i - 22)) % array_length(v_member_ids, 1)) + 1];
                v_mt_id := v_mt_mensual;
                v_amount := 50.00;
                v_cov_start := CURRENT_DATE - (65 + (i - 22) * 5);
                v_cov_end := v_cov_start + 29;
            END IF;

            v_method := (ARRAY['cash', 'card', 'transfer'])[((i - 1) % 3) + 1];

            INSERT INTO payments (
                member_id, membership_type_id, amount, payment_date,
                coverage_start_date, coverage_end_date, payment_method, notes
            ) VALUES (
                v_mid, v_mt_id, v_amount, v_cov_start,
                v_cov_start, v_cov_end, v_method,
                v_tag || ' Pago de membresía registrado en carga de demostración'
            );
        END IF;
    END LOOP;

    -- ------------------------------------------------------------------------
    -- 7.2 Contrataciones de servicios (30 registros en member_services)
    -- ------------------------------------------------------------------------
    FOR i IN 1..30 LOOP
        v_tag := '[DEMO-SRV-' || LPAD(i::TEXT, 2, '0') || ']';
        IF NOT EXISTS (SELECT 1 FROM member_services WHERE notes LIKE v_tag || '%') THEN
            v_mid := v_active_member_ids[((i - 1) % array_length(v_active_member_ids, 1)) + 1];
            v_sid := v_service_ids[((i - 1) % array_length(v_service_ids, 1)) + 1];
            SELECT price INTO v_price FROM services WHERE id = v_sid;

            INSERT INTO member_services (
                member_id, service_id, start_date, end_date, price_applied, status, notes
            ) VALUES (
                v_mid,
                v_sid,
                CURRENT_DATE - (i * 2),
                CASE WHEN i <= 18 THEN CURRENT_DATE + (30 - (i % 15)) ELSE CURRENT_DATE - (i % 10) END,
                v_price,
                CASE WHEN i <= 18 THEN 'active' WHEN i <= 26 THEN 'completed' ELSE 'cancelled' END,
                v_tag || ' Contratación de servicio adicional'
            );
        END IF;
    END LOOP;

    -- ------------------------------------------------------------------------
    -- 7.3 Asignaciones de casilleros (12 activas + 18 históricas liberadas = 30)
    --     Respeta uq_locker_active_assignment y sincroniza lockers.status
    -- ------------------------------------------------------------------------
    FOR i IN 1..30 LOOP
        v_tag := '[DEMO-LCK-' || LPAD(i::TEXT, 2, '0') || ']';
        IF NOT EXISTS (SELECT 1 FROM locker_assignments WHERE notes LIKE v_tag || '%') THEN
            v_mid := v_active_member_ids[((i - 1) % array_length(v_active_member_ids, 1)) + 1];
            IF i <= 12 THEN
                -- Casilleros L-006..L-017 (posiciones 6..17 en orden por code)
                SELECT id INTO v_lid FROM lockers WHERE code = 'L-' || LPAD((i + 5)::TEXT, 3, '0');
                IF v_lid IS NOT NULL AND NOT EXISTS (
                    SELECT 1 FROM locker_assignments WHERE locker_id = v_lid AND status = 'active'
                ) THEN
                    INSERT INTO locker_assignments (
                        locker_id, member_id, assigned_at, expected_end_date, released_at, status, notes
                    ) VALUES (
                        v_lid,
                        v_mid,
                        CURRENT_TIMESTAMP - ((i * 2) || ' days')::INTERVAL,
                        CURRENT_DATE + (20 + i),
                        NULL,
                        'active',
                        v_tag || ' Asignación activa vigente'
                    );
                    UPDATE lockers SET status = 'occupied', updated_at = CURRENT_TIMESTAMP WHERE id = v_lid;
                END IF;
            ELSE
                -- 18 asignaciones históricas ya liberadas
                v_lid := v_locker_ids[((i - 1) % 24) + 1];
                INSERT INTO locker_assignments (
                    locker_id, member_id, assigned_at, expected_end_date, released_at, status, notes
                ) VALUES (
                    v_lid,
                    v_mid,
                    CURRENT_TIMESTAMP - ((30 + i) || ' days')::INTERVAL,
                    CURRENT_DATE - (i - 5),
                    CURRENT_TIMESTAMP - ((10 + (i % 15)) || ' days')::INTERVAL,
                    'released',
                    v_tag || ' Asignación histórica liberada en recepción'
                );
            END IF;
        END IF;
    END LOOP;

    -- ------------------------------------------------------------------------
    -- 7.4 Rutinas de ejercicios (30 rutinas con imagen + 4 ejercicios c/u = 120)
    -- ------------------------------------------------------------------------
    FOR i IN 1..30 LOOP
        v_tag := '[DEMO-RTN-' || LPAD(i::TEXT, 2, '0') || ']';
        IF NOT EXISTS (SELECT 1 FROM workout_routines WHERE notes LIKE v_tag || '%') THEN
            v_mid := v_active_member_ids[((i - 1) % array_length(v_active_member_ids, 1)) + 1];
            v_iid := v_instructor_ids[((i - 1) % array_length(v_instructor_ids, 1)) + 1];

            INSERT INTO workout_routines (
                member_id, instructor_id, name, goal, level,
                start_date, end_date, status, notes, image_url
            ) VALUES (
                v_mid,
                v_iid,
                v_routine_titles[((i - 1) % 6) + 1] || ' #' || LPAD(i::TEXT, 2, '0'),
                v_routine_goals[((i - 1) % 6) + 1],
                v_levels[((i - 1) % 3) + 1],
                CURRENT_DATE - (i * 2),
                CASE WHEN i <= 24 THEN CURRENT_DATE + 45 ELSE CURRENT_DATE - 3 END,
                CASE WHEN i <= 24 THEN 'active' ELSE 'finished' END,
                v_tag || ' Planificación semanal estructurada por bloques de carga',
                v_routine_imgs[((i - 1) % 6) + 1]
            ) RETURNING id INTO v_rid;

            INSERT INTO routine_exercises (
                routine_id, day_of_week, exercise_name, sets, reps, rest_seconds, display_order, notes
            ) VALUES
                (v_rid, 1, 'Press de banca con barra', 4, '8-10', 90, 1, 'Controlar fase excéntrica de 2 segundos'),
                (v_rid, 2, 'Sentadilla trasera libre', 4, '8-10', 120, 1, 'Mantener espalda neutra y profundidad controlada'),
                (v_rid, 4, 'Remo con mancuerna a un brazo', 3, '10-12', 75, 1, 'Retracción escapular en cada repetición'),
                (v_rid, 5, 'Plancha abdominal isométrica', 3, '45 seg', 45, 1, 'Activar glúteos y respiración constante');
        END IF;
    END LOOP;

    -- ------------------------------------------------------------------------
    -- 7.5 Planes alimenticios (30 planes con imagen + 5 comidas c/u = 150)
    --     Sin instructor_id (ADR-003) y estrictamente organizativos (sin diagnóstico)
    -- ------------------------------------------------------------------------
    FOR i IN 1..30 LOOP
        v_tag := '[DEMO-DIE-' || LPAD(i::TEXT, 2, '0') || ']';
        IF NOT EXISTS (SELECT 1 FROM diet_plans WHERE notes LIKE v_tag || '%') THEN
            v_mid := v_active_member_ids[((i - 1) % array_length(v_active_member_ids, 1)) + 1];

            INSERT INTO diet_plans (
                member_id, name, goal, daily_calories_target,
                start_date, end_date, status, notes, image_url
            ) VALUES (
                v_mid,
                v_diet_titles[((i - 1) % 6) + 1] || ' #' || LPAD(i::TEXT, 2, '0'),
                v_diet_goals[((i - 1) % 6) + 1],
                v_diet_kcal[((i - 1) % 6) + 1],
                CURRENT_DATE - (i * 2),
                CASE WHEN i <= 24 THEN CURRENT_DATE + 30 ELSE CURRENT_DATE - 2 END,
                CASE WHEN i <= 24 THEN 'active' ELSE 'finished' END,
                v_tag || ' Registro administrativo orientativo de horarios y comidas semanales',
                v_diet_imgs[((i - 1) % 6) + 1]
            ) RETURNING id INTO v_dpid;

            INSERT INTO diet_meals (diet_plan_id, day_of_week, meal_type, description, calories, notes) VALUES
                (v_dpid, 1, 'breakfast', 'Avena cocida con leche descremada, plátano y claras revueltas', 460, 'Hidratarse con agua al despertar'),
                (v_dpid, 1, 'mid_morning', 'Yogur natural con puñado de almendras y frutos rojos', 240, 'Colación de media mañana'),
                (v_dpid, 1, 'lunch', 'Pechuga de pollo a la plancha, arroz integral y ensalada verde', 640, 'Porción equilibrada de carbohidratos'),
                (v_dpid, 1, 'afternoon_snack', 'Tostada integral con aguacate y queso fresco', 290, 'Pre-entrenamiento ligero'),
                (v_dpid, 1, 'dinner', 'Filete de salmón al horno con brócoli y camote asado', 520, 'Cena 2 horas antes de descansar')
            ON CONFLICT (diet_plan_id, day_of_week, meal_type) DO NOTHING;
        END IF;
    END LOOP;

    -- ------------------------------------------------------------------------
    -- 7.6 Registros de acceso (30 registros: 20 allowed — 6 en sala, 14 salidos — + 10 denied)
    -- ------------------------------------------------------------------------
    FOR i IN 1..30 LOOP
        v_tag := '[DEMO-ACC-' || LPAD(i::TEXT, 2, '0') || ']';
        IF NOT EXISTS (SELECT 1 FROM access_logs WHERE notes LIKE v_tag || '%') THEN
            IF i <= 20 THEN
                v_mid := v_active_member_ids[((i - 1) % 20) + 1];
                SELECT id INTO v_pay_id
                FROM payments
                WHERE member_id = v_mid
                  AND coverage_start_date <= CURRENT_DATE
                  AND coverage_end_date >= CURRENT_DATE
                ORDER BY coverage_end_date DESC
                LIMIT 1;

                INSERT INTO access_logs (
                    member_id, payment_id, registered_by_user_id,
                    entry_at, exit_at, access_status, denial_reason, notes
                ) VALUES (
                    v_mid,
                    v_pay_id,
                    v_operator_user_id,
                    CASE WHEN i <= 6
                        THEN CURRENT_TIMESTAMP - ((i * 18) || ' minutes')::INTERVAL
                        ELSE CURRENT_TIMESTAMP - ((i * 3) || ' hours')::INTERVAL
                    END,
                    CASE WHEN i <= 6
                        THEN NULL
                        ELSE CURRENT_TIMESTAMP - ((i * 3 - 1) || ' hours')::INTERVAL
                    END,
                    'allowed',
                    NULL,
                    v_tag || CASE WHEN i <= 6 THEN ' Ingreso activo en instalaciones' ELSE ' Visita completada' END
                );
            ELSE
                -- 10 accesos denegados con motivo explícito y exit_at NULL
                v_mid := v_inactive_member_ids[((i - 21) % array_length(v_inactive_member_ids, 1)) + 1];
                INSERT INTO access_logs (
                    member_id, payment_id, registered_by_user_id,
                    entry_at, exit_at, access_status, denial_reason, notes
                ) VALUES (
                    v_mid,
                    NULL,
                    v_operator_user_id,
                    CURRENT_TIMESTAMP - (((i - 19) * 4) || ' hours')::INTERVAL,
                    NULL,
                    'denied',
                    CASE WHEN i % 2 = 0
                        THEN 'Membresía vencida o sin cobertura vigente'
                        ELSE 'Estado del miembro no habilitado para ingreso'
                    END,
                    v_tag || ' Control en torno de recepción'
                );
            END IF;
        END IF;
    END LOOP;

    -- ------------------------------------------------------------------------
    -- 7.7 Ventas de productos (30 ventas) + Movimientos de Kardex (30+ registros)
    --     Financieramente separadas de payments y member_services
    -- ------------------------------------------------------------------------
    FOR i IN 1..30 LOOP
        v_tag := '[DEMO-SAL-' || LPAD(i::TEXT, 2, '0') || ']';
        IF NOT EXISTS (SELECT 1 FROM product_sales WHERE notes LIKE v_tag || '%') THEN
            v_pid := v_product_ids[((i - 1) % array_length(v_product_ids, 1)) + 1];
            v_mid := CASE WHEN i % 5 = 0 THEN NULL ELSE v_active_member_ids[((i - 1) % array_length(v_active_member_ids, 1)) + 1] END;
            v_qty := ((i - 1) % 3) + 1;
            v_method := (ARRAY['cash', 'card', 'transfer'])[((i - 1) % 3) + 1];

            SELECT price, stock INTO v_price, v_stock_now FROM products WHERE id = v_pid;

            INSERT INTO product_sales (
                product_id, member_id, sold_by_user_id, quantity,
                unit_price, total_amount, payment_method, sale_date, notes
            ) VALUES (
                v_pid,
                v_mid,
                v_operator_user_id,
                v_qty,
                v_price,
                ROUND(v_price * v_qty, 2),
                v_method,
                CURRENT_TIMESTAMP - ((i * 6) || ' hours')::INTERVAL,
                v_tag || ' Venta registrada en mostrador'
            ) RETURNING id INTO v_sale_id;

            INSERT INTO product_stock_movements (
                product_id, sale_id, user_id, movement_type,
                quantity_change, stock_before, stock_after, reason, created_at
            ) VALUES (
                v_pid,
                v_sale_id,
                v_operator_user_id,
                'sale',
                -v_qty,
                v_stock_now + v_qty,
                v_stock_now,
                v_tag || ' Descuento por venta #' || v_sale_id,
                CURRENT_TIMESTAMP - ((i * 6) || ' hours')::INTERVAL
            );
        END IF;
    END LOOP;
END
$$;

COMMIT;
