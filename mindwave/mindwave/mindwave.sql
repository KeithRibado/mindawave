-- ============================================================
--  MindWave — Base de datos
--  Importar en phpMyAdmin o ejecutar con: mysql -u root -p < mindwave.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS mindwave CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE mindwave;

-- ----------------------------
--  Tabla: usuarios
-- ----------------------------
CREATE TABLE IF NOT EXISTS usuarios (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre          VARCHAR(100)  NOT NULL,
    email           VARCHAR(180)  NOT NULL UNIQUE,
    password        VARCHAR(255)  NOT NULL,
    rol             ENUM('user','admin') NOT NULL DEFAULT 'user',
    avatar          VARCHAR(255)  NULL,
    bio             TEXT          NULL,
    activo          TINYINT(1)    NOT NULL DEFAULT 1,
    fecha_registro  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ----------------------------
--  Tabla: categorias
-- ----------------------------
CREATE TABLE IF NOT EXISTS categorias (
    id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre  VARCHAR(80)  NOT NULL,
    color   VARCHAR(7)   NOT NULL DEFAULT '#6c63ff',
    icono   VARCHAR(50)  NOT NULL DEFAULT 'fa-heart'
) ENGINE=InnoDB;

-- ----------------------------
--  Tabla: recursos
-- ----------------------------
CREATE TABLE IF NOT EXISTS recursos (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    titulo       VARCHAR(200)  NOT NULL,
    descripcion  TEXT          NOT NULL,
    tipo         ENUM('articulo','audio','video','ejercicio') NOT NULL DEFAULT 'articulo',
    url          VARCHAR(500)  NULL,
    imagen       VARCHAR(255)  NULL,
    categoria_id INT UNSIGNED  NOT NULL,
    autor_id     INT UNSIGNED  NOT NULL,
    publicado    TINYINT(1)    NOT NULL DEFAULT 1,
    fecha        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (categoria_id) REFERENCES categorias(id) ON DELETE CASCADE,
    FOREIGN KEY (autor_id)     REFERENCES usuarios(id)   ON DELETE CASCADE
) ENGINE=InnoDB;

-- ----------------------------
--  Tabla: entradas_diario
-- ----------------------------
CREATE TABLE IF NOT EXISTS entradas_diario (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id     INT UNSIGNED NOT NULL,
    fecha          DATE         NOT NULL,
    estado_animo   TINYINT      NOT NULL COMMENT '1=muy mal, 5=muy bien',
    nota           TEXT         NULL,
    fecha_creacion DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_usuario_fecha (usuario_id, fecha),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ----------------------------
--  Tabla: valoraciones
-- ----------------------------
CREATE TABLE IF NOT EXISTS valoraciones (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id   INT UNSIGNED NOT NULL,
    recurso_id   INT UNSIGNED NOT NULL,
    puntuacion   TINYINT      NOT NULL COMMENT '1-5',
    fecha        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_val (usuario_id, recurso_id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)    ON DELETE CASCADE,
    FOREIGN KEY (recurso_id) REFERENCES recursos(id)    ON DELETE CASCADE
) ENGINE=InnoDB;

-- ----------------------------
--  Tabla: favoritos
-- ----------------------------
CREATE TABLE IF NOT EXISTS favoritos (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id   INT UNSIGNED NOT NULL,
    recurso_id   INT UNSIGNED NOT NULL,
    fecha        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_fav (usuario_id, recurso_id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)  ON DELETE CASCADE,
    FOREIGN KEY (recurso_id) REFERENCES recursos(id)  ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
--  Datos de ejemplo
-- ============================================================

-- Admin por defecto: admin@mindwave.com / Admin1234
INSERT INTO usuarios (nombre, email, password, rol) VALUES
('Administrador', 'admin@mindwave.com', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('María García',  'maria@ejemplo.com',  '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user'),
('Carlos López',  'carlos@ejemplo.com', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user');

-- Contraseña de todos los usuarios de ejemplo: password

INSERT INTO categorias (nombre, color, icono) VALUES
('Ansiedad',       '#e74c3c', 'fa-wind'),
('Depresión',      '#3498db', 'fa-cloud-rain'),
('Mindfulness',    '#27ae60', 'fa-leaf'),
('Autoestima',     '#f39c12', 'fa-star'),
('Relaciones',     '#9b59b6', 'fa-heart'),
('Sueño',          '#1abc9c', 'fa-moon');

INSERT INTO recursos (titulo, descripcion, tipo, url, categoria_id, autor_id) VALUES
('Respiración 4-7-8 para la ansiedad',     'Técnica de respiración que ayuda a reducir la ansiedad en minutos. Inhala 4s, retén 7s, exhala 8s.', 'ejercicio', NULL,                                             1, 1),
('Por qué meditamos — guía introductoria', 'Artículo que explica los beneficios científicos de la meditación diaria y cómo empezar desde cero.',  'articulo',  'https://www.psychologytoday.com',               3, 1),
('Meditación guiada 10 minutos',           'Audio de meditación guiada para principiantes. Ideal para empezar el día con calma y claridad mental.', 'audio',     'https://www.youtube.com/watch?v=ZToicYcHIOU',  3, 1),
('Construyendo autoestima saludable',      'Recurso con ejercicios prácticos para trabajar la autoestima y la imagen personal de forma gradual.',    'articulo',  NULL,                                             4, 1),
('Higiene del sueño: 10 claves',           'Guía completa con hábitos para mejorar la calidad del sueño y descansar mejor cada noche.',             'articulo',  NULL,                                             6, 1),
('Journaling terapéutico',                 'Cómo usar la escritura como herramienta de autoconocimiento y gestión emocional en el día a día.',      'ejercicio', NULL,                                             4, 1);

INSERT INTO entradas_diario (usuario_id, fecha, estado_animo, nota) VALUES
(2, DATE_SUB(CURDATE(), INTERVAL 6 DAY), 3, 'Día tranquilo, sin grandes sobresaltos.'),
(2, DATE_SUB(CURDATE(), INTERVAL 5 DAY), 2, 'Me costó concentrarme, me siento un poco perdida.'),
(2, DATE_SUB(CURDATE(), INTERVAL 4 DAY), 4, 'Hice la meditación por la mañana y noté la diferencia.'),
(2, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 4, 'Buen día en general. Salí a caminar.'),
(2, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 3, 'Regular. Noche de poco sueño.'),
(2, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 5, '¡Excelente día! Me siento con energía.'),
(2, CURDATE(),                            4, 'Bien, empezando con buen pie la semana.');
