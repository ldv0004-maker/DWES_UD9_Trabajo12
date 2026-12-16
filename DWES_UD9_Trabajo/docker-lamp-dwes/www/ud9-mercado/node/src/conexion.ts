import mysql from 'mysql2/promise';

/*
 * Node se ejecuta en TU equipo, fuera de Docker: por eso el host es
 * 127.0.0.1 y el puerto el 3307 (MYSQL_PORT del .env de docker-lamp-dwes),
 * no db:3306 como desde PHP.
 */
export const pool = mysql.createPool({
  host: process.env.DB_HOST ?? '127.0.0.1',
  port: Number(process.env.DB_PORT ?? 3307),
  user: process.env.DB_USER ?? 'dwes',
  password: process.env.DB_PASS ?? 'dwes',
  database: 'mercado_gremio',
  charset: 'utf8mb4',
  connectionLimit: 5,
});
