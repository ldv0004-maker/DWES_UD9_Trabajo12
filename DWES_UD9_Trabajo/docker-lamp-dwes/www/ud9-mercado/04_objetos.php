<?php
declare(strict_types=1);
require __DIR__ . '/src/arranque.php';
$titulo = 'Paso 4 · Gestionar el catálogo (CRUD)';

$objetos = (new ObjetoModelo(Conexion::obtener()))->listar();

require __DIR__ . '/vistas/cabecera.php';
?>
<p><a href="objeto_form.php"><button>+ Nuevo objeto</button></a></p>
<table>
    <tr><th>Id</th><th>Objeto</th><th>Tipo</th><th>Precio</th><th>Stock</th><th>Acciones</th></tr>
    <?php foreach ($objetos as $o): ?>
        <tr>
            <td class="num"><?= e($o['id']) ?></td>
            <td><?= e($o['nombre']) ?></td>
            <td><?= e($o['tipo']) ?></td>
            <td class="num"><?= e($o['precio']) ?></td>
            <td class="num"><?= e($o['stock']) ?></td>
            <td>
                <a href="objeto_form.php?id=<?= e($o['id']) ?>">Editar</a>
                <!-- Borrar SIEMPRE por POST: un enlace GET lo podría disparar un buscador o una precarga -->
                <form method="post" action="objeto_borrar.php" style="display:inline"
                      onsubmit="return confirm('¿Borrar <?= e(addslashes($o['nombre'])) ?>?');">
                    <input type="hidden" name="id" value="<?= e($o['id']) ?>">
                    <button class="peligro">Borrar</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
<p class="aviso info">Prueba a borrar la <em>Espada corta de acero</em>: aparece en compras, así que la clave ajena lo impide.
Después crea un objeto nuevo y bórralo: ese sí se puede.</p>
<?php require __DIR__ . '/vistas/pie.php';
