-- =====================================================================
--  UD9 · Mercado del Gremio
--  Base de datos de ejemplo para el Tema 9 (acceso a datos con PDO)
--  MySQL 8.4 · utf8mb4
--
--  Cómo cargarla (elige una):
--   a) phpMyAdmin (http://localhost:8081) → pestaña Importar → este archivo
--   b) Terminal, desde la carpeta docker-lamp-dwes:
--        docker exec -i dwes-db mysql -udwes -pdwes < www/ud9-mercado/sql/mercado_gremio.sql
--
--  Se puede ejecutar tantas veces como haga falta: borra y vuelve a crear
--  la base de datos, así que sirve también para "resetear" los datos.
-- =====================================================================

-- Imprescindible si se carga desde la consola: sin esto las tildes se corrompen
SET NAMES utf8mb4;

DROP DATABASE IF EXISTS mercado_gremio;
CREATE DATABASE mercado_gremio
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_0900_ai_ci;

USE mercado_gremio;

-- ---------------------------------------------------------------------
-- Aventureros: miembros del gremio que compran en el mercado.
-- password_hash guarda el resultado de password_hash() de PHP.
-- El oro no puede quedar en negativo (CHECK, MySQL 8.0.16 o superior).
-- ---------------------------------------------------------------------
CREATE TABLE aventureros (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario       VARCHAR(30)  NOT NULL UNIQUE,
  nombre        VARCHAR(60)  NOT NULL,
  clase         ENUM('Guerrero','Maga','Explorador','Clérigo','Bardo') NOT NULL,
  nivel         TINYINT UNSIGNED NOT NULL DEFAULT 1,
  oro           INT UNSIGNED NOT NULL DEFAULT 0,
  password_hash VARCHAR(255) NOT NULL,
  CONSTRAINT chk_nivel CHECK (nivel BETWEEN 1 AND 50)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Objetos a la venta en el mercado. El stock tampoco puede ser negativo.
-- ---------------------------------------------------------------------
CREATE TABLE objetos (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre      VARCHAR(80)  NOT NULL UNIQUE,
  tipo        ENUM('Arma','Armadura','Poción','Pergamino','Herramienta') NOT NULL,
  rareza      ENUM('Común','Rara','Épica','Legendaria') NOT NULL DEFAULT 'Común',
  precio      INT UNSIGNED NOT NULL,
  stock       INT UNSIGNED NOT NULL DEFAULT 0,
  descripcion VARCHAR(255) NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Zurrón: qué objetos tiene cada aventurero y cuántas unidades.
-- Relación N:M entre aventureros y objetos.
-- ---------------------------------------------------------------------
CREATE TABLE zurron (
  aventurero_id INT UNSIGNED NOT NULL,
  objeto_id     INT UNSIGNED NOT NULL,
  cantidad      INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (aventurero_id, objeto_id),
  CONSTRAINT fk_zurron_aventurero FOREIGN KEY (aventurero_id)
    REFERENCES aventureros(id) ON DELETE CASCADE,
  CONSTRAINT fk_zurron_objeto FOREIGN KEY (objeto_id)
    REFERENCES objetos(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Compras: registro histórico de cada operación del mercado.
-- precio_unitario se copia en el momento de la compra (si el precio del
-- objeto cambia después, el histórico no se altera).
-- ---------------------------------------------------------------------
CREATE TABLE compras (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  aventurero_id   INT UNSIGNED NOT NULL,
  objeto_id       INT UNSIGNED NOT NULL,
  cantidad        INT UNSIGNED NOT NULL,
  precio_unitario INT UNSIGNED NOT NULL,
  fecha           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_compras_aventurero FOREIGN KEY (aventurero_id)
    REFERENCES aventureros(id) ON DELETE CASCADE,
  CONSTRAINT fk_compras_objeto FOREIGN KEY (objeto_id)
    REFERENCES objetos(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- TABLA HEREDADA: SOLO PARA LA DEMO DE INYECCIÓN SQL (paso 5).
-- Reproduce el patrón del temario: contraseñas EN CLARO y login que
-- concatena SQL. NUNCA se hace así. La aplicación real usa la tabla
-- aventureros con password_hash() y sentencias preparadas.
-- ---------------------------------------------------------------------
CREATE TABLE legado_usuarios (
  id       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario  VARCHAR(30) NOT NULL UNIQUE,
  password VARCHAR(30) NOT NULL
) ENGINE=InnoDB;

INSERT INTO legado_usuarios (usuario, password) VALUES
('admin', 'S3cr3t0-Maestre!'),
('brunilda', 'martillo'),
('elira', 'vientoclaro');

-- ---------------------------------------------------------------------
-- Datos de prueba
-- Contraseña de TODOS los aventureros: gremio123
-- (hash generado con password_hash('gremio123', PASSWORD_DEFAULT))
-- ---------------------------------------------------------------------
INSERT INTO aventureros (usuario, nombre, clase, nivel, oro, password_hash) VALUES
('brunilda', 'Brunilda Martillo de Hierro', 'Guerrero',    12, 850, '$2y$10$9I85pUibJRsHCrfbUEMZ0eJRa.N01kNbHc1JYVvNk91VNwX.MtYJO'),
('elira',    'Elira Vientoclaro',           'Maga',        15, 1200,'$2y$10$9I85pUibJRsHCrfbUEMZ0eJRa.N01kNbHc1JYVvNk91VNwX.MtYJO'),
('tomas',    'Tomás el Rastreador',         'Explorador',   7, 320, '$2y$10$9I85pUibJRsHCrfbUEMZ0eJRa.N01kNbHc1JYVvNk91VNwX.MtYJO'),
('sor_ines', 'Sor Inés de la Llama',        'Clérigo',     10, 640, '$2y$10$9I85pUibJRsHCrfbUEMZ0eJRa.N01kNbHc1JYVvNk91VNwX.MtYJO'),
('lio',      'Lío Cuerdaplata',             'Bardo',        4, 95,  '$2y$10$9I85pUibJRsHCrfbUEMZ0eJRa.N01kNbHc1JYVvNk91VNwX.MtYJO'),
('admin',    'Maestre del Gremio',          'Guerrero',    50, 9999,'$2y$10$9I85pUibJRsHCrfbUEMZ0eJRa.N01kNbHc1JYVvNk91VNwX.MtYJO');

INSERT INTO objetos (nombre, tipo, rareza, precio, stock, descripcion) VALUES
('Espada corta de acero',      'Arma',        'Común',      120, 10, 'Ligera y fiable. La primera espada de casi todo aventurero.'),
('Hacha de guerra enana',      'Arma',        'Rara',       340,  4, 'Forjada en las minas del norte.'),
('Arco largo de tejo',         'Arma',        'Común',      150,  6, 'Alcance excelente para exploradores.'),
('Bastón de roble rúnico',     'Arma',        'Épica',      780,  2, 'Canaliza la magia arcana.'),
('Cota de malla',              'Armadura',    'Común',      200,  8, 'Protección media sin perder movilidad.'),
('Escudo del bastión',         'Armadura',    'Rara',       310,  3, 'Resiste el aliento de un dragón joven.'),
('Capa élfica',                'Armadura',    'Épica',      650,  1, 'Casi invisible entre los árboles.'),
('Poción de curación',         'Poción',      'Común',       25, 40, 'Recupera 2d4+2 puntos de vida.'),
('Poción de maná',             'Poción',      'Común',       30, 35, 'Restaura energía mágica.'),
('Elixir del fénix',           'Poción',      'Legendaria', 1500, 1, 'Devuelve a la vida una vez.'),
('Pergamino de bola de fuego', 'Pergamino',   'Rara',       220,  5, 'Un solo uso. Apunta lejos.'),
('Pergamino de teletransporte','Pergamino',   'Épica',      560,  2, 'Te lleva a la sede del gremio.'),
('Cuerda de seda (15 m)',      'Herramienta', 'Común',       10, 25, 'Imprescindible en cualquier mazmorra.'),
('Kit de ganzúas',             'Herramienta', 'Común',       45, 12, 'Para cerraduras que no quieren abrirse.'),
('Brújula encantada',          'Herramienta', 'Rara',       180,  0, 'Señala siempre al tesoro más cercano. AGOTADA.');

INSERT INTO zurron (aventurero_id, objeto_id, cantidad) VALUES
(1, 1, 1), (1, 5, 1), (1, 8, 3),
(2, 4, 1), (2, 9, 5),
(3, 3, 1), (3, 13, 2), (3, 14, 1),
(4, 8, 6), (4, 6, 1),
(5, 13, 1);

INSERT INTO compras (aventurero_id, objeto_id, cantidad, precio_unitario, fecha) VALUES
(1, 1, 1, 120, '2026-11-02 10:15:00'),
(1, 5, 1, 200, '2026-11-02 10:17:00'),
(1, 8, 3,  25, '2026-11-10 18:40:00'),
(2, 4, 1, 780, '2026-11-05 12:00:00'),
(2, 9, 5,  30, '2026-11-12 09:30:00'),
(3, 3, 1, 150, '2026-11-03 16:20:00'),
(3, 13, 2, 10, '2026-11-03 16:22:00'),
(3, 14, 1, 45, '2026-11-20 11:05:00'),
(4, 8, 6,  25, '2026-11-08 13:45:00'),
(4, 6, 1, 310, '2026-11-25 17:10:00'),
(5, 13, 1, 10, '2026-11-28 19:00:00');
