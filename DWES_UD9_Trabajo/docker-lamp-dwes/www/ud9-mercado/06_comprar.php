<?php
declare(strict_types=1);
require __DIR__ . '/src/arranque.php';
$titulo = 'Paso 6 · Comprar en el mercado (transacciones)';

$pdo        = Conexion::obtener();
$mercado    = new MercadoModelo($pdo);
$aventureros = (new AventureroModelo($pdo))->listar();
$objetos    = $pdo->query('SELECT id, nombre, precio, stock FROM objetos ORDER BY nombre')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aId      = entero($_POST, 'aventurero') ?? 0;
    $oId      = entero($_POST, 'objeto') ?? 0;
    $cantidad = entero($_POST, 'cantidad') ?? 0;
    $conTx    = !isset($_POST['sin_transaccion']);
    $fallo    = isset($_POST['fallo']);

    try {
        $mercado->comprar($aId, $oId, $cantidad, $conTx, $fallo);
        avisar('ok', 'Compra realizada.');
    } catch (DomainException $ex) {
        avisar('error', $ex->getMessage());          // regla de negocio
    } catch (Throwable $ex) {
        avisar('error', $ex->getMessage());          // fallo técnico (aquí, el simulado)
    }
    $_SESSION['traza'] = $mercado->traza;
    $_SESSION['ultima'] = ['aventurero' => $aId, 'objeto' => $oId, 'cantidad' => $cantidad, 'sin' => !$conTx, 'fallo' => $fallo];
    redirigir('06_comprar.php');
}

$traza  = $_SESSION['traza'] ?? [];
$ultima = $_SESSION['ultima'] ?? ['aventurero' => $_SESSION['aventurero']['id'] ?? 0, 'objeto' => 0, 'cantidad' => 1, 'sin' => false, 'fallo' => false];
unset($_SESSION['traza']);

require __DIR__ . '/vistas/cabecera.php';
?>
<form class="linea" method="post">
    <label>Aventurero
        <select name="aventurero"><?php foreach ($aventureros as $a): ?>
            <option value="<?= e($a['id']) ?>" <?= $a['id'] == $ultima['aventurero'] ? 'selected' : '' ?>><?= e($a['nombre']) ?> (<?= e($a['oro']) ?> 🪙)</option><?php endforeach; ?>
        </select>
    </label>
    <label>Objeto
        <select name="objeto"><?php foreach ($objetos as $o): ?>
            <option value="<?= e($o['id']) ?>" <?= $o['id'] == $ultima['objeto'] ? 'selected' : '' ?>><?= e($o['nombre']) ?> · <?= e($o['precio']) ?> 🪙 · quedan <?= e($o['stock']) ?></option><?php endforeach; ?>
        </select>
    </label>
    <label>Cantidad <input type="number" name="cantidad" min="1" value="<?= e($ultima['cantidad']) ?>" style="width:5rem"></label>
    <label><span><input type="checkbox" name="fallo" <?= $ultima['fallo'] ? 'checked' : '' ?>> Simular fallo tras cobrar</span></label>
    <label><span><input type="checkbox" name="sin_transaccion" <?= $ultima['sin'] ? 'checked' : '' ?>> Hacerlo SIN transacción</span></label>
    <button>Comprar</button>
</form>

<?php if ($traza): ?>
    <h2>Qué ha pasado en la base de datos</h2>
    <ol class="traza"><?php foreach ($traza as $paso): ?><li><?= e($paso) ?></li><?php endforeach; ?></ol>
<?php endif; ?>

<div class="columnas">
    <div>
        <h2>Oro de los aventureros</h2>
        <table><?php foreach ($aventureros as $a): ?>
            <tr><td><?= e($a['nombre']) ?></td><td class="num"><?= e($a['oro']) ?></td></tr><?php endforeach; ?>
        </table>
    </div>
    <div>
        <h2>Últimas compras</h2>
        <table>
            <tr><th>Aventurero</th><th>Objeto</th><th>Ud.</th><th>Total</th></tr>
            <?php foreach ($mercado->ultimasCompras(6) as $c): ?>
                <tr><td><?= e($c['aventurero']) ?></td><td><?= e($c['objeto']) ?></td><td class="num"><?= e($c['cantidad']) ?></td><td class="num"><?= e($c['total']) ?></td></tr>
            <?php endforeach; ?>
        </table>
    </div>
</div>

<h2>Guion de la demo</h2>
<ol>
    <li>Compra normal: el oro baja, el stock baja y aparece la compra.</li>
    <li>Marca <em>Simular fallo</em>: hay ROLLBACK y el oro <strong>no</strong> cambia.</li>
    <li>Marca también <em>SIN transacción</em>: el aventurero pierde el oro y no recibe nada. Ese es el problema que resuelven las transacciones.</li>
    <li>Intenta comprar la <em>Brújula encantada</em> (stock 0) o el <em>Elixir del fénix</em> con Lío (95 de oro).</li>
</ol>
<p><a href="restaurar.php">↺ Restaurar los datos iniciales</a></p>
<?php require __DIR__ . '/vistas/pie.php';
