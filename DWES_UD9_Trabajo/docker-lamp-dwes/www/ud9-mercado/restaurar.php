<?php
declare(strict_types=1);
require __DIR__ . '/src/arranque.php';

// Vuelve a ejecutar el script SQL completo (borra y recrea mercado_gremio).
// Útil en clase después de la demo "sin transacción". No es algo que tenga
// una aplicación real.
try {
    Conexion::obtener()->exec(file_get_contents(__DIR__ . '/sql/mercado_gremio.sql'));
    Conexion::cerrar();
    unset($_SESSION['aventurero'], $_SESSION['ultima']);
    avisar('ok', 'Datos restaurados al estado inicial.');
} catch (PDOException $ex) {
    avisar('error', 'No se han podido restaurar: ' . $ex->getMessage());
}
redirigir('06_comprar.php');
