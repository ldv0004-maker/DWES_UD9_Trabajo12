<?php
declare(strict_types=1);
require __DIR__ . '/src/arranque.php';
$titulo = 'Paso 9 · La misma consulta con mysqli (contraste)';

$c      = require __DIR__ . '/config.php';
$precio = entero($_GET, 'precio') ?? 200;

// ---- PDO (la referencia del módulo) ----
$stmt = Conexion::obtener()->prepare('SELECT nombre, precio FROM objetos WHERE precio <= ? ORDER BY precio');
$stmt->execute([$precio]);
$conPdo = $stmt->fetchAll();

// ---- mysqli orientado a objetos ----
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);   // errores como excepciones (por defecto desde PHP 8.1)
$mysqli = new mysqli($c['host'], $c['usuario'], $c['clave'], $c['bd'], (int) $c['puerto']);
$mysqli->set_charset('utf8mb4');
$st = $mysqli->prepare('SELECT nombre, precio FROM objetos WHERE precio <= ? ORDER BY precio');
$st->bind_param('i', $precio);            // 'i' = entero, 's' = cadena, 'd' = decimal
$st->execute();
$conMysqli = $st->get_result()->fetch_all(MYSQLI_ASSOC);
$st->close();
$mysqli->close();

require __DIR__ . '/vistas/cabecera.php';
?>
<form class="linea" method="get">
    <label>Precio máximo <input type="number" name="precio" value="<?= e($precio) ?>"></label>
    <button>Consultar</button>
</form>
<div class="columnas">
    <section>
        <h2>PDO</h2>
        <pre>$stmt = $pdo->prepare('... WHERE precio <= ?');
$stmt->execute([$precio]);
$filas = $stmt->fetchAll();</pre>
        <p><?= count($conPdo) ?> filas.</p>
    </section>
    <section>
        <h2>mysqli</h2>
        <pre>$st = $mysqli->prepare('... WHERE precio <= ?');
$st->bind_param('i', $precio);
$st->execute();
$filas = $st->get_result()->fetch_all(MYSQLI_ASSOC);</pre>
        <p><?= count($conMysqli) ?> filas.</p>
    </section>
</div>
<p class="aviso <?= $conPdo === $conMysqli ? 'ok' : 'error' ?>">
    <?= $conPdo === $conMysqli ? 'Las dos devuelven exactamente lo mismo.' : 'Los resultados no coinciden.' ?></p>
<table>
    <tr><th></th><th>PDO</th><th>mysqli</th></tr>
    <tr><td>Gestores</td><td>MySQL, PostgreSQL, SQLite, SQL Server, Oracle…</td><td>Solo MySQL / MariaDB</td></tr>
    <tr><td>Parámetros</td><td>Con nombre (<code>:precio</code>) o <code>?</code></td><td>Solo <code>?</code> + tipos en <code>bind_param</code></td></tr>
    <tr><td>Estilo</td><td>Orientado a objetos</td><td>Objetos o funciones (<code>mysqli_query</code>…)</td></tr>
    <tr><td><code>mysql_*</code> del temario</td><td colspan="2">Eliminadas en PHP 7 (2015). Ese código ya no funciona.</td></tr>
</table>
<?php require __DIR__ . '/vistas/pie.php';
