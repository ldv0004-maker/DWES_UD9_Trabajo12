<?php
declare(strict_types=1);

require_once __DIR__ . '/Conexion.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Pendiente: lo lanza un método que todavía hay que programar.
 * Así la página muestra qué falta en lugar de un error en blanco.
 */
final class Pendiente extends LogicException {}

set_exception_handler(function (Throwable $ex): void {
    http_response_code(500);
    $esPendiente = $ex instanceof Pendiente;
    echo '<!DOCTYPE html><meta charset="UTF-8"><link rel="stylesheet" href="estilo.css"><main>';
    echo '<h1>' . ($esPendiente ? '🛠️ Falta por programar' : '💥 Error') . '</h1>';
    echo '<p class="aviso ' . ($esPendiente ? 'info' : 'error') . '">' . htmlspecialchars($ex->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>';
    echo '<p><code>' . htmlspecialchars(basename($ex->getFile()), ENT_QUOTES, 'UTF-8') . ':' . $ex->getLine() . '</code> · <a href="index.php">Volver</a></p></main>';
});

/** Escapa un texto antes de pintarlo en HTML (evita XSS). */
function e(string|int|float|null $texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

/** Guarda un mensaje para mostrarlo en la siguiente página (patrón PRG). */
function avisar(string $tipo, string $texto): void
{
    $_SESSION['avisos'][] = ['tipo' => $tipo, 'texto' => $texto];
}

/** Recupera y borra los mensajes pendientes. */
function avisos(): array
{
    $lista = $_SESSION['avisos'] ?? [];
    unset($_SESSION['avisos']);
    return $lista;
}

function redirigir(string $url): never
{
    header("Location: $url");
    exit;
}

/** Lee un entero de $_GET/$_POST, o null si no viene o no es válido. */
function entero(array $origen, string $clave): ?int
{
    $v = filter_var($origen[$clave] ?? null, FILTER_VALIDATE_INT);
    return $v === false ? null : $v;
}
