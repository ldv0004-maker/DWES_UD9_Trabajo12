<?php
declare(strict_types=1);
require __DIR__ . '/src/arranque.php';
$titulo = 'Paso 5 · Inyección SQL: login inseguro frente a login seguro';

$modelo = new AventureroModelo(Conexion::obtener());

if (isset($_GET['salir'])) {
    unset($_SESSION['aventurero']);
    session_regenerate_id(true);
    avisar('info', 'Sesión cerrada.');
    redirigir('05_login.php');
}

$inseguro = null;   // [fila|null, sql]
$seguro   = null;   // fila|null
$form     = $_POST['form'] ?? '';
$usuario  = (string) ($_POST['usuario'] ?? '');
$clave    = (string) ($_POST['clave'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($form === 'inseguro') {
        $inseguro = $modelo->loginInseguro($usuario, $clave);
    } elseif ($form === 'seguro') {
        $seguro = $modelo->login($usuario, $clave);
        if ($seguro !== null) {
            session_regenerate_id(true);          // evita la fijación de sesión
            $_SESSION['aventurero'] = $seguro;
            avisar('ok', "Bienvenido, {$seguro['nombre']}.");
            redirigir('05_login.php');
        }
    }
}

require __DIR__ . '/vistas/cabecera.php';
?>
<div class="columnas">
    <section class="peligro-caja">
        <h2>❌ Login inseguro (como en el temario)</h2>
        <p>Tabla <code>legado_usuarios</code>: contraseñas en claro y SQL concatenado.</p>
        <form class="bloque" method="post">
            <input type="hidden" name="form" value="inseguro">
            <label>Usuario <input name="usuario" value="<?= $form === 'inseguro' ? e($usuario) : '' ?>"></label>
            <label>Contraseña <input name="clave" value="<?= $form === 'inseguro' ? e($clave) : '' ?>"></label>
            <button class="peligro">Entrar</button>
        </form>
        <p>Prueba como usuario <code>admin' -- </code> (con espacio final) y cualquier contraseña,
           o como contraseña <code>' OR '1'='1</code>.</p>
        <?php if ($inseguro !== null): ?>
            <h3>SQL que ha llegado a MySQL</h3>
            <pre><?= e($inseguro[1]) ?></pre>
            <?php if ($inseguro[0]): ?>
                <p class="aviso error">Ha entrado como <strong><?= e($inseguro[0]['usuario']) ?></strong> sin saber su contraseña.</p>
            <?php else: ?>
                <p class="aviso info">Acceso denegado.</p>
            <?php endif; ?>
        <?php endif; ?>
    </section>

    <section>
        <h2>✅ Login seguro</h2>
        <p>Tabla <code>aventureros</code>: sentencia preparada + <code>password_verify()</code>.
           Usuarios: <code>brunilda</code>, <code>elira</code>, <code>tomas</code>… Contraseña: <code>gremio123</code>.</p>
        <form class="bloque" method="post">
            <input type="hidden" name="form" value="seguro">
            <label>Usuario <input name="usuario" value="<?= $form === 'seguro' ? e($usuario) : '' ?>"></label>
            <label>Contraseña <input type="password" name="clave"></label>
            <button>Entrar</button>
        </form>
        <?php if ($form === 'seguro' && $seguro === null): ?>
            <p class="aviso error">Usuario o contraseña incorrectos.</p>
            <p>Si has probado la inyección: el texto <code><?= e($usuario) ?></code> se ha enviado como un
               <strong>dato</strong>, separado de la consulta. MySQL ha buscado un usuario que se llame literalmente así.</p>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/vistas/pie.php';
