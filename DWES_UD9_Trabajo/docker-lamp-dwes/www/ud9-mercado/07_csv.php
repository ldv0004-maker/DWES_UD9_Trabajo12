<?php
declare(strict_types=1);
require __DIR__ . '/src/arranque.php';
$titulo = 'Paso 7 · Importar y exportar con ficheros CSV';

$ejemplos = [
    'catalogo_nuevo.csv'     => 'Catálogo nuevo (inserta 3 y actualiza 2)',
    'catalogo_con_error.csv' => 'Catálogo con errores (no importa nada)',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ruta = null;
    if (isset($ejemplos[$_POST['ejemplo'] ?? ''])) {
        $ruta = __DIR__ . '/datos/' . $_POST['ejemplo'];       // nombre de una lista blanca
    } elseif (($_FILES['fichero']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK
              && is_uploaded_file($_FILES['fichero']['tmp_name'])
              && $_FILES['fichero']['size'] <= 1_000_000) {
        $ruta = $_FILES['fichero']['tmp_name'];
    }

    if ($ruta === null) {
        avisar('error', 'Elige un ejemplo o sube un CSV de menos de 1 MB.');
    } else {
        try {
            $r = (new MercadoModelo(Conexion::obtener()))->importarCsv($ruta);
            if ($r['errores']) {
                avisar('error', 'No se ha importado nada (ROLLBACK). ' . implode(' ', $r['errores']));
            } else {
                avisar('ok', "Importación correcta: {$r['insertados']} nuevos y {$r['actualizados']} actualizados.");
            }
        } catch (DomainException | RuntimeException $ex) {
            avisar('error', $ex->getMessage());
        }
    }
    redirigir('07_csv.php');
}

require __DIR__ . '/vistas/cabecera.php';
?>
<div class="columnas">
    <section>
        <h2>Importar objetos (fgetcsv)</h2>
        <form class="bloque" method="post" enctype="multipart/form-data">
            <label>Usar un ejemplo
                <select name="ejemplo">
                    <option value="">(subiré mi fichero)</option>
                    <?php foreach ($ejemplos as $f => $t): ?><option value="<?= e($f) ?>"><?= e($t) ?></option><?php endforeach; ?>
                </select>
            </label>
            <label>…o subir un CSV <input type="file" name="fichero" accept=".csv,text/csv"></label>
            <button>Importar</button>
        </form>
        <p>Formato: separado por <code>;</code>, con cabecera <code>nombre;tipo;rareza;precio;stock;descripcion</code>.
           Si el nombre ya existe, se actualiza.</p>
    </section>
    <section>
        <h2>Exportar compras (fputcsv)</h2>
        <p>Descarga todas las compras en un CSV que se abre directamente en Excel.</p>
        <p><a href="exportar_compras.php"><button type="button">⬇ Descargar compras.csv</button></a></p>
    </section>
</div>

<?php foreach ($ejemplos as $f => $t): ?>
    <h2><?= e($f) ?></h2>
    <pre><?= e(file_get_contents(__DIR__ . '/datos/' . $f)) ?></pre>
<?php endforeach; ?>

<h2>Modos de fopen() que conviene recordar</h2>
<table>
    <tr><th>Modo</th><th>Qué hace</th><th>Si el fichero existe</th><th>Si no existe</th></tr>
    <tr><td><code>r</code></td><td>Solo lectura</td><td>Lee desde el principio</td><td>Error</td></tr>
    <tr><td><code>w</code></td><td>Solo escritura</td><td><strong>Lo vacía</strong></td><td>Lo crea</td></tr>
    <tr><td><code>a</code></td><td>Añadir al final</td><td>Escribe al final</td><td>Lo crea</td></tr>
    <tr><td><code>x</code></td><td>Crear y escribir</td><td>Error</td><td>Lo crea</td></tr>
</table>
<?php require __DIR__ . '/vistas/pie.php';
