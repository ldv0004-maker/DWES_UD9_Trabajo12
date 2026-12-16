<?php
declare(strict_types=1);
require __DIR__ . '/src/arranque.php';
$titulo = 'Paso 8 · Visualizar los datos';

$pdo    = Conexion::obtener();
$gasto  = (new MercadoModelo($pdo))->oroGastadoPorAventurero();
$porTipo = $pdo->query(
    'SELECT o.tipo, SUM(c.cantidad) AS unidades
       FROM compras c JOIN objetos o ON o.id = c.objeto_id
   GROUP BY o.tipo ORDER BY unidades DESC'
)->fetchAll(PDO::FETCH_KEY_PAIR);

// ---- Gráfica 1: SVG generado en el servidor por PHP ----
$ancho = 640; $altoBarra = 34; $margen = 230;
$max   = max(array_column($gasto, 'gastado') ?: [1]) ?: 1;
$alto  = count($gasto) * $altoBarra + 10;

require __DIR__ . '/vistas/cabecera.php';
?>
<div class="columnas">
<section>
    <h2>1 · SVG generado con PHP</h2>
    <p>El servidor calcula cada barra y envía el dibujo ya hecho. No necesita JavaScript.</p>
    <svg viewBox="0 0 <?= $ancho ?> <?= $alto ?>" width="100%" role="img" aria-label="Oro gastado por aventurero">
        <?php foreach ($gasto as $i => $fila):
            $y = $i * $altoBarra + 5;
            $w = (int) round(($ancho - $margen - 60) * $fila['gastado'] / $max); ?>
            <text x="<?= $margen - 8 ?>" y="<?= $y + 20 ?>" text-anchor="end" font-size="14"><?= e($fila['nombre']) ?></text>
            <rect x="<?= $margen ?>" y="<?= $y ?>" width="<?= $w ?>" height="<?= $altoBarra - 8 ?>" fill="#b8860b" rx="4"/>
            <text x="<?= $margen + $w + 6 ?>" y="<?= $y + 20 ?>" font-size="14"><?= e($fila['gastado']) ?></text>
        <?php endforeach; ?>
    </svg>
</section>
<section>
    <h2>2 · Chart.js (biblioteca en el cliente)</h2>
    <p>PHP solo envía los datos en JSON; el navegador dibuja la gráfica en un <code>&lt;canvas&gt;</code>.</p>
    <canvas id="grafica" height="260"></canvas>
</section>
</div>

<h2>Los datos que PHP le pasa a JavaScript</h2>
<pre><?= e(json_encode($porTipo, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<script>
    // json_encode con JSON_HEX_TAG evita que un dato con "</script>" rompa la página
    const datos = <?= json_encode($porTipo, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;
    new Chart(document.getElementById('grafica'), {
        type: 'doughnut',
        data: {
            labels: Object.keys(datos),
            datasets: [{ label: 'Unidades vendidas', data: Object.values(datos).map(Number) }]
        }
    });
</script>
<?php require __DIR__ . '/vistas/pie.php';
