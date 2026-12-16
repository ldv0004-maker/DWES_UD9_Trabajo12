<?php
declare(strict_types=1);

/*
 * Configuración de la conexión.
 *
 * El entorno docker-lamp-dwes ya pasa al contenedor de PHP las variables
 * DB_HOST, DB_PORT, DB_USER y DB_PASS. Las leemos con getenv() para no
 * escribir credenciales en el código. Si no existen, usamos los valores
 * comunes de clase.
 *
 * Ojo: el host es "db" (el nombre del servicio en docker-compose),
 * NO "localhost". Desde dentro del contenedor de PHP, localhost es el
 * propio contenedor de PHP, donde no hay ningún MySQL.
 */
return [
    'host'    => getenv('DB_HOST') ?: 'db',
    'puerto'  => getenv('DB_PORT') ?: '3306',
    'bd'      => 'mercado_gremio',          // base de datos de esta unidad
    'usuario' => getenv('DB_USER') ?: 'dwes',
    'clave'   => getenv('DB_PASS') ?: 'dwes',
    'charset' => 'utf8mb4',
];
