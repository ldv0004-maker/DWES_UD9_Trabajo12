<?php
declare(strict_types=1);
require __DIR__ . '/src/arranque.php';

$stmt = Conexion::obtener()->query(
    'SELECT c.id, c.fecha, a.nombre AS aventurero, o.nombre AS objeto,
            c.cantidad, c.precio_unitario, c.cantidad * c.precio_unitario AS total
       FROM compras c
       JOIN aventureros a ON a.id = c.aventurero_id
       JOIN objetos o     ON o.id = c.objeto_id
   ORDER BY c.fecha'
);

// Cabeceras HTTP: el navegador lo descarga como fichero en vez de mostrarlo
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="compras_' . date('Ymd') . '.csv"');

$salida = fopen('php://output', 'w');          // escribe directamente en la respuesta
fwrite($salida, "\xEF\xBB\xBF");               // BOM: Excel reconoce las tildes
fputcsv($salida, ['id', 'fecha', 'aventurero', 'objeto', 'cantidad', 'precio_unitario', 'total'], ';', '"', '');
while ($fila = $stmt->fetch()) {               // fila a fila: no carga todo en memoria
    fputcsv($salida, $fila, ';', '"', '');
}
fclose($salida);
