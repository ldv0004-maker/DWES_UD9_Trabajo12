<?php
declare(strict_types=1);
require __DIR__ . '/src/arranque.php';

$modelo  = new ObjetoModelo(Conexion::obtener());
$id      = entero($_GET, 'id');
$errores = [];

// Valores iniciales: vacío (alta) o los de la BD (edición)
$datos = ['nombre' => '', 'tipo' => 'Arma', 'rareza' => 'Común', 'precio' => '', 'stock' => 0, 'descripcion' => ''];
if ($id !== null) {
    $datos = $modelo->buscar($id) ?? redirigir('04_objetos.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$datos, $errores] = ObjetoModelo::validar($_POST);
    if (!$errores) {
        try {
            if ($id === null) {
                $nuevoId = $modelo->crear($datos);
                avisar('ok', "Objeto creado con id $nuevoId.");
            } else {
                $cambios = $modelo->actualizar($id, $datos);
                avisar('ok', $cambios ? 'Objeto actualizado.' : 'No había nada que cambiar.');
            }
            redirigir('04_objetos.php');     // PRG: Post → Redirect → Get
        } catch (PDOException $ex) {
            // errorInfo[1] es el código de error de MySQL
            $errores[] = ($ex->errorInfo[1] ?? 0) === 1062
                ? 'Ya existe un objeto con ese nombre.'
                : 'Error al guardar en la base de datos.';
        }
    }
}

$titulo = $id === null ? 'Nuevo objeto' : 'Editar objeto';
require __DIR__ . '/vistas/cabecera.php';
?>
<?php foreach ($errores as $err): ?>
    <p class="aviso error"><?= e($err) ?></p>
<?php endforeach; ?>
<!-- novalidate: desactiva la validación del navegador para comprobar la del servidor -->
<form class="bloque" method="post" novalidate>
    <label>Nombre <input name="nombre" maxlength="80" required value="<?= e($datos['nombre']) ?>"></label>
    <label>Tipo
        <select name="tipo"><?php foreach (ObjetoModelo::TIPOS as $t): ?>
            <option <?= $t === $datos['tipo'] ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
        </select>
    </label>
    <label>Rareza
        <select name="rareza"><?php foreach (ObjetoModelo::RAREZAS as $r): ?>
            <option <?= $r === $datos['rareza'] ? 'selected' : '' ?>><?= e($r) ?></option><?php endforeach; ?>
        </select>
    </label>
    <label>Precio <input type="number" name="precio" min="1" required value="<?= e($datos['precio'] === false ? '' : $datos['precio']) ?>"></label>
    <label>Stock <input type="number" name="stock" min="0" required value="<?= e($datos['stock'] === false ? '' : $datos['stock']) ?>"></label>
    <label>Descripción <textarea name="descripcion" maxlength="255"><?= e($datos['descripcion'] ?? '') ?></textarea></label>
    <div><button>Guardar</button> <a href="04_objetos.php">Cancelar</a></div>
</form>
<?php require __DIR__ . '/vistas/pie.php';
