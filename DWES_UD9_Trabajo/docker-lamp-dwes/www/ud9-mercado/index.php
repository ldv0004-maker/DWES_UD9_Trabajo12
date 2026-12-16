<?php
declare(strict_types=1);
require __DIR__ . '/src/arranque.php';
$titulo = 'Mercado del Gremio · UD9';
require __DIR__ . '/vistas/cabecera.php';
?>
<p>El gremio abre su mercado: los aventureros compran armas, pociones y pergaminos con su oro.
Cada paso añade una técnica de acceso a datos sobre la misma base de datos <code>mercado_gremio</code>.</p>
<table>
    <tr><th>Paso</th><th>Qué se ve</th><th>CE (RA 6)</th></tr>
    <tr><td><a href="01_conexion.php">1 · Conexión</a></td><td>DSN, opciones de PDO, try/catch</td><td>a, b</td></tr>
    <tr><td><a href="02_catalogo.php">2 · Consultas</a></td><td>SELECT con filtros, ORDER BY con lista blanca, GROUP BY / HAVING</td><td>c, d</td></tr>
    <tr><td><a href="03_fetch.php">3 · Modos de fetch</a></td><td>Cómo llega cada fila a PHP</td><td>c, e</td></tr>
    <tr><td><a href="04_objetos.php">4 · CRUD</a></td><td>INSERT, UPDATE, DELETE con sentencias preparadas y validación</td><td>f</td></tr>
    <tr><td><a href="05_login.php">5 · Inyección SQL</a></td><td>Login concatenado frente a preparado + password_verify</td><td>b, c</td></tr>
    <tr><td><a href="06_comprar.php">6 · Transacción</a></td><td>Compra con BEGIN / COMMIT / ROLLBACK</td><td>g</td></tr>
    <tr><td><a href="07_csv.php">7 · Ficheros CSV</a></td><td>Importar con fgetcsv, exportar con fputcsv</td><td>e, f</td></tr>
    <tr><td><a href="08_grafica.php">8 · Visualización</a></td><td>Gráfica en SVG desde PHP y con Chart.js</td><td>d</td></tr>
    <tr><td><a href="09_mysqli.php">9 · Contraste mysqli</a></td><td>La misma consulta con mysqli</td><td>a</td></tr>
</table>
<p class="aviso info">¿Algo falla? Comprueba primero que has importado <code>sql/mercado_gremio.sql</code> (paso 1 te lo dice).</p>
<?php require __DIR__ . '/vistas/pie.php';
