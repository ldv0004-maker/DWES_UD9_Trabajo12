import type { RowDataPacket } from 'mysql2/promise';
import { pool } from './conexion.js';

// Tipo de cada fila: TypeScript sabe qué campos tiene
interface Objeto extends RowDataPacket {
  nombre: string;
  tipo: string;
  precio: number;
  stock: number;
}

const precioMax = Number(process.argv[2] ?? 200);

// execute() = sentencia preparada (equivale a prepare + execute de PDO)
const [filas] = await pool.execute<Objeto[]>(
  'SELECT nombre, tipo, precio, stock FROM objetos WHERE precio <= ? ORDER BY precio',
  [precioMax],
);

console.log(`Objetos de ${precioMax} de oro o menos:`);
console.table(filas.map(({ nombre, tipo, precio, stock }) => ({ nombre, tipo, precio, stock })));

await pool.end();
