<?php
declare(strict_types=1);
require __DIR__ . '/src/arranque.php';
$titulo = 'Paso 2 · Consultar y publicar datos';

$modelo = new ObjetoModelo(Conexion::obtener());

// Filtros que llegan por GET (son datos externos: no se confía en ellos)
$tipo      = $_GET['tipo'] ?? '';
$precioMax = entero($_GET, 'precio_max');
$soloStock = isset($_GET['stock']);
$orden     = $_GET['orden'] ?? 'nombre';

$objetos = $modelo->listar($tipo !== '' ? $tipo : null, $precioMax, $soloStock, $orden);
$minimo  = entero($_GET, 'minimo') ?? 1;
$resumen = $modelo->resumenPorTipo($minimo);

require __DIR__ . '/vistas/cabecera.php';
?>
<form class="linea" method="get">
    <label>Tipo
        <select name="tipo">
            <option value="">(todos)</option>
            <?php foreach (ObjetoModelo::TIPOS as $t): ?>
                <option <?= $t === $tipo ? 'selected' : '' ?>><?= e($t) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Precio máximo <input type="number" name="precio_max" min="0" value="<?= e($precioMax) ?>"></label>
    <label>Ordenar por
        <select name="orden">
            <?php foreach (['nombre' => 'Nombre', 'precio_asc' => 'Precio ↑', 'precio_desc' => 'Precio ↓', 'stock' => 'Stock'] as $v => $t): ?>
                <option value="<?= $v ?>" <?= $v === $orden ? 'selected' : '' ?>><?= $t ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label><span><input type="checkbox" name="stock" <?= $soloStock ? 'checked' : '' ?>> Solo con stock</span></label>
    <button>Filtrar</button>
</form>

<p><?= count($objetos) ?> objeto(s) encontrados.</p>
<table>
    <tr><th>Objeto</th><th>Tipo</th><th>Rareza</th><th>Precio</th><th>Stock</th></tr>
    <?php foreach ($objetos as $o): ?>
        <tr>
            <td><?= e($o['nombre']) ?></td>
            <td><?= e($o['tipo']) ?></td>
            <td><?= e($o['rareza']) ?></td>
            <td class="num"><?= e($o['precio']) ?> 🪙</td>
            <td class="num <?= $o['stock'] == 0 ? 'agotado' : '' ?>"><?= $o['stock'] == 0 ? 'Agotado' : e($o['stock']) ?></td>
        </tr>
    <?php endforeach; ?>
</table>

<h2>Resumen por tipo (GROUP BY ... HAVING)</h2>
<form class="linea" method="get">
    <label>Tipos con al menos <input type="number" name="minimo" min="1" value="<?= e($minimo) ?>"> objetos</label>
    <button>Aplicar HAVING</button>
</form>
<table>
    <tr><th>Tipo</th><th>Objetos</th><th>Unidades</th><th>Más barato</th><th>Más caro</th><th>Precio medio</th></tr>
    <?php foreach ($resumen as $r): ?>
        <tr><td><?= e($r['tipo']) ?></td><td class="num"><?= e($r['objetos']) ?></td><td class="num"><?= e($r['unidades']) ?></td>
            <td class="num"><?= e($r['mas_barato']) ?></td><td class="num"><?= e($r['mas_caro']) ?></td><td class="num"><?= e($r['precio_medio']) ?></td></tr>
    <?php endforeach; ?>
</table>
<p class="aviso info">Fíjate en <code>ObjetoModelo::listar()</code>: los <strong>valores</strong> del filtro van como parámetros
(<code>:tipo</code>, <code>:precio_max</code>), pero la columna de <code>ORDER BY</code> no puede ir como parámetro, así que se elige de una lista blanca.</p>
<?php require __DIR__ . '/vistas/pie.php';
