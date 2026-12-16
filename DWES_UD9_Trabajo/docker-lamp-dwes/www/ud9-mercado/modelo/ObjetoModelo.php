<?php
declare(strict_types=1);

/**
 * Acceso a la tabla objetos: consultas, alta, modificación y baja.
 * TODAS las consultas con datos externos usan sentencias preparadas.
 */
final class ObjetoModelo
{
    public const TIPOS   = ['Arma', 'Armadura', 'Poción', 'Pergamino', 'Herramienta'];
    public const RAREZAS = ['Común', 'Rara', 'Épica', 'Legendaria'];

    // Lista blanca para ORDER BY: los nombres de columna NO se pueden
    // pasar como parámetro (?), así que solo aceptamos valores conocidos.
    private const ORDENES = [
        'nombre'      => 'nombre ASC',
        'precio_asc'  => 'precio ASC',
        'precio_desc' => 'precio DESC',
        'stock'       => 'stock DESC',
    ];

    public function __construct(private PDO $pdo) {}

    /**
     * Catálogo con filtros opcionales. La consulta se construye por piezas,
     * pero los VALORES van siempre como parámetros con nombre.
     */
    public function listar(?string $tipo = null, ?int $precioMax = null, bool $soloStock = false, string $orden = 'nombre'): array
    {
        $sql = 'SELECT id, nombre, tipo, rareza, precio, stock FROM objetos WHERE 1 = 1';
        $parametros = [];

        if ($tipo !== null && in_array($tipo, self::TIPOS, true)) {
            $sql .= ' AND tipo = :tipo';
            $parametros[':tipo'] = $tipo;
        }
        if ($precioMax !== null) {
            $sql .= ' AND precio <= :precio_max';
            $parametros[':precio_max'] = $precioMax;
        }
        if ($soloStock) {
            $sql .= ' AND stock > 0';
        }

        // El ORDER BY sale de una lista blanca: los nombres de columna no van como parámetro.
        $sql .= ' ORDER BY ' . (self::ORDENES[$orden] ?? self::ORDENES['nombre']);

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($parametros);
        return $stmt->fetchAll();
    }

    /** Resumen por tipo: GROUP BY + funciones de agregado + HAVING. */
    public function resumenPorTipo(int $minimoObjetos = 1): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT tipo, COUNT(*) AS objetos, SUM(stock) AS unidades,
                    MIN(precio) AS mas_barato, MAX(precio) AS mas_caro,
                    ROUND(AVG(precio)) AS precio_medio
               FROM objetos
           GROUP BY tipo
             HAVING COUNT(*) >= :minimo
           ORDER BY tipo'
        );
        $stmt->execute([':minimo' => $minimoObjetos]);
        return $stmt->fetchAll();
    }

    public function buscar(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM objetos WHERE id = ?');
        $stmt->execute([$id]);
        $fila = $stmt->fetch();
        return $fila === false ? null : $fila;
    }

    /** INSERT. Devuelve el id generado por AUTO_INCREMENT. */
    public function crear(array $d): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO objetos (nombre, tipo, rareza, precio, stock, descripcion)
             VALUES (:nombre, :tipo, :rareza, :precio, :stock, :descripcion)'
        );
        $stmt->execute([
            ':nombre'      => $d['nombre'],
            ':tipo'        => $d['tipo'],
            ':rareza'      => $d['rareza'],
            ':precio'      => $d['precio'],
            ':stock'       => $d['stock'],
            ':descripcion' => $d['descripcion'] !== '' ? $d['descripcion'] : null,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    /** UPDATE. Devuelve cuántas filas han cambiado. */
    public function actualizar(int $id, array $d): int
    {
        $stmt = $this->pdo->prepare(
            'UPDATE objetos
                SET nombre = :nombre, tipo = :tipo, rareza = :rareza,
                    precio = :precio, stock = :stock, descripcion = :descripcion
              WHERE id = :id'
        );
        $stmt->execute([
            ':nombre'      => $d['nombre'],
            ':tipo'        => $d['tipo'],
            ':rareza'      => $d['rareza'],
            ':precio'      => $d['precio'],
            ':stock'       => $d['stock'],
            ':descripcion' => $d['descripcion'] !== '' ? $d['descripcion'] : null,
            ':id'          => $id,
        ]);
        // Si no cambia ningún dato, rowCount() devuelve 0.
        return $stmt->rowCount();
    }

    /**
     * DELETE. Si el objeto aparece en compras o en algún zurrón, la clave
     * ajena (ON DELETE RESTRICT) lo impide y MySQL lanza el error 1451.
     */
    public function borrar(int $id): int
    {
        // No captures aquí la PDOException: la trata objeto_borrar.php.
        $stmt = $this->pdo->prepare('DELETE FROM objetos WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->rowCount();
    }

    /**
     * Valida los datos de un formulario. Devuelve [datosLimpios, errores].
     * La validación en el servidor es obligatoria aunque haya validación en el cliente.
     */
    public static function validar(array $post): array
    {
        $d = [
            'nombre'      => trim($post['nombre'] ?? ''),
            'tipo'        => $post['tipo'] ?? '',
            'rareza'      => $post['rareza'] ?? '',
            'precio'      => filter_var($post['precio'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]),
            'stock'       => filter_var($post['stock'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]),
            'descripcion' => trim($post['descripcion'] ?? ''),
        ];
        $errores = [];
        if ($d['nombre'] === '' || mb_strlen($d['nombre']) > 80) $errores[] = 'El nombre es obligatorio (máximo 80 caracteres).';
        if (!in_array($d['tipo'], self::TIPOS, true))            $errores[] = 'Tipo no válido.';
        if (!in_array($d['rareza'], self::RAREZAS, true))        $errores[] = 'Rareza no válida.';
        if ($d['precio'] === false)                              $errores[] = 'El precio debe ser un entero mayor que 0.';
        if ($d['stock'] === false)                               $errores[] = 'El stock debe ser un entero mayor o igual que 0.';
        if (mb_strlen($d['descripcion']) > 255)                  $errores[] = 'La descripción admite 255 caracteres como máximo.';
        return [$d, $errores];
    }
}
