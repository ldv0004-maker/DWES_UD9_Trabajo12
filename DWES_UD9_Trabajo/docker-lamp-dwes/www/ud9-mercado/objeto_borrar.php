<?php
declare(strict_types=1);
require __DIR__ . '/src/arranque.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($id = entero($_POST, 'id')) === null) {
    redirigir('04_objetos.php');
}

try {
    $borradas = (new ObjetoModelo(Conexion::obtener()))->borrar($id);
    avisar($borradas ? 'ok' : 'info', $borradas ? 'Objeto borrado.' : 'Ese objeto ya no existía.');
} catch (PDOException $ex) {
    if (($ex->errorInfo[1] ?? 0) === 1451) {
        avisar('error', 'No se puede borrar: el objeto aparece en compras o en algún zurrón (clave ajena).');
    } else {
        avisar('error', 'Error al borrar en la base de datos.');
    }
}
redirigir('04_objetos.php');
