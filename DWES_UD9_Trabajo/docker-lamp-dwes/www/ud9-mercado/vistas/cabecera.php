<?php
/** @var string $titulo */
$actual = basename($_SERVER['SCRIPT_NAME']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo) ?> · Mercado del Gremio</title>
    <link rel="stylesheet" href="estilo.css">
</head>
<body>
<header>
    <a class="marca" href="index.php">⚔️ Mercado del Gremio</a>
    <?php if (isset($_SESSION['aventurero'])): ?>
        <span class="sesion">Sesión: <strong><?= e($_SESSION['aventurero']['nombre']) ?></strong>
            · <a href="05_login.php?salir=1">Salir</a></span>
    <?php endif; ?>
</header>
<nav>
    <?php foreach (PASOS as $pagina => $texto): ?>
        <a href="<?= $pagina ?>" class="<?= $pagina === $actual ? 'activo' : '' ?>"><?= e($texto) ?></a>
    <?php endforeach; ?>
</nav>
<main>
    <h1><?= e($titulo) ?></h1>
    <?php foreach (avisos() as $a): ?>
        <p class="aviso <?= e($a['tipo']) ?>"><?= e($a['texto']) ?></p>
    <?php endforeach; ?>
