<?php
declare(strict_types=1);
require __DIR__ . '/src/arranque.php';
$titulo = 'Paso 3 · Cómo llegan las filas a PHP (modos de fetch)';

/** Clase sencilla para el modo FETCH_CLASS. */
class ObjetoMercado
{
    public int $id;
    public string $nombre;
    public int $precio;

    public function etiqueta(): string
    {
        return "{$this->nombre} ({$this->precio} de oro)";
    }
}

$pdo = Conexion::obtener();
$sql = 'SELECT id, nombre, precio FROM objetos ORDER BY id LIMIT 2';

$demos = [];

$demos['FETCH_ASSOC (el que usamos por defecto)'] = [
    '$stmt->fetch(PDO::FETCH_ASSOC);  // $fila[\'nombre\']',
    $pdo->query($sql)->fetch(PDO::FETCH_ASSOC),
];
$demos['FETCH_NUM · ¡los índices empiezan en 0!'] = [
    '$stmt->fetch(PDO::FETCH_NUM);    // $fila[0] es la 1.ª columna, $fila[1] la 2.ª',
    $pdo->query($sql)->fetch(PDO::FETCH_NUM),
];
$demos['FETCH_BOTH (el que usa PDO si no se configura nada)'] = [
    '$stmt->fetch(PDO::FETCH_BOTH);   // cada dato aparece dos veces',
    $pdo->query($sql)->fetch(PDO::FETCH_BOTH),
];
$demos['FETCH_OBJ'] = [
    '$stmt->fetch(PDO::FETCH_OBJ);    // $fila->nombre',
    $pdo->query($sql)->fetch(PDO::FETCH_OBJ),
];

$stmt = $pdo->query($sql);
$stmt->setFetchMode(PDO::FETCH_CLASS, ObjetoMercado::class);
$objeto = $stmt->fetch();
$demos['FETCH_CLASS (objetos de una clase nuestra)'] = [
    "\$stmt->setFetchMode(PDO::FETCH_CLASS, ObjetoMercado::class);\n\$o = \$stmt->fetch();\necho \$o->etiqueta();  // " . $objeto->etiqueta(),
    $objeto,
];
$demos['fetchAll(FETCH_COLUMN) · una sola columna'] = [
    '$pdo->query(\'SELECT nombre FROM objetos ...\')->fetchAll(PDO::FETCH_COLUMN);',
    $pdo->query('SELECT nombre FROM objetos ORDER BY id LIMIT 4')->fetchAll(PDO::FETCH_COLUMN),
];
$demos['fetchAll(FETCH_KEY_PAIR) · ideal para un <select>'] = [
    '$pdo->query(\'SELECT id, nombre FROM objetos ...\')->fetchAll(PDO::FETCH_KEY_PAIR);',
    $pdo->query('SELECT id, nombre FROM objetos ORDER BY id LIMIT 4')->fetchAll(PDO::FETCH_KEY_PAIR),
];
$demos['fetchColumn() · un único valor'] = [
    '$pdo->query(\'SELECT COUNT(*) FROM objetos\')->fetchColumn();',
    $pdo->query('SELECT COUNT(*) FROM objetos')->fetchColumn(),
];

require __DIR__ . '/vistas/cabecera.php';
?>
<p>Consulta de partida: <code><?= e($sql) ?></code></p>
<?php foreach ($demos as $nombre => [$codigo, $resultado]): ?>
    <h2><?= e($nombre) ?></h2>
    <div class="columnas">
        <pre><?= e($codigo) ?></pre>
        <pre><?= e(print_r($resultado, true)) ?></pre>
    </div>
<?php endforeach; ?>
<p class="aviso info">El temario usa <code>$row[1]</code> y <code>$row[2]</code> para la primera y la segunda columna. Es un error:
con <code>FETCH_NUM</code> son <code>$row[0]</code> y <code>$row[1]</code>.</p>
<?php require __DIR__ . '/vistas/pie.php';
