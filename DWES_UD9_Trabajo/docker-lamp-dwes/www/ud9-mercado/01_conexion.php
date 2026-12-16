<?php
declare(strict_types=1);
require __DIR__ . '/src/arranque.php';
$titulo = 'Paso 1 · Conectar con la base de datos';

$c = require __DIR__ . '/config.php';
$ok = false;
$info = [];
$error = '';
try {
    $pdo = Conexion::obtener();
    $ok = true;
    $info = $pdo->query(
        'SELECT VERSION() AS version, DATABASE() AS bd, CURRENT_USER() AS usuario,
                (SELECT COUNT(*) FROM objetos) AS objetos,
                (SELECT COUNT(*) FROM aventureros) AS aventureros'
    )->fetch();
} catch (PDOException $ex) {
    // En producción NO se enseña el mensaje al usuario: se registra en un log.
    $error = $ex->getMessage();
}

require __DIR__ . '/vistas/cabecera.php';
?>
<?php if ($ok): ?>
    <p class="aviso ok">Conexión correcta.</p>
    <table>
        <?php foreach ($info as $clave => $valor): ?>
            <tr><th><?= e($clave) ?></th><td><?= e($valor) ?></td></tr>
        <?php endforeach; ?>
    </table>
<?php else: ?>
    <p class="aviso error">No se ha podido conectar: <?= e($error) ?></p>
    <ul>
        <li><em>Unknown database 'mercado_gremio'</em> → falta importar <code>sql/mercado_gremio.sql</code>.</li>
        <li><em>getaddrinfo ... db</em> → no estás dentro del entorno Docker (¿has arrancado <code>docker compose up -d</code>?).</li>
        <li><em>Access denied</em> → revisa usuario y contraseña en <code>.env</code> del entorno.</li>
    </ul>
<?php endif; ?>

<h2>Cadena de conexión (DSN) usada</h2>
<pre>mysql:host=<?= e($c['host']) ?>;port=<?= e($c['puerto']) ?>;dbname=<?= e($c['bd']) ?>;charset=<?= e($c['charset']) ?></pre>

<h2>El código (src/Conexion.php)</h2>
<pre><?= e(file_get_contents(__DIR__ . '/src/Conexion.php')) ?></pre>
<?php require __DIR__ . '/vistas/pie.php';
