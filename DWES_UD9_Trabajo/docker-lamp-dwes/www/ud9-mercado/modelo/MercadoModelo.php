<?php
declare(strict_types=1);

/**
 * Operaciones del mercado que tocan varias tablas a la vez:
 * compras (transacción), estadísticas e importación/exportación CSV.
 */
final class MercadoModelo
{
    /** Pasos ejecutados en la última compra, para enseñarlos en pantalla. */
    public array $traza = [];

    public function __construct(private PDO $pdo) {}

    /**
     * Un aventurero compra $cantidad unidades de un objeto.
     *
     * Son CUATRO escrituras que tienen que ocurrir todas o ninguna:
     *   1. restar el oro al aventurero
     *   2. restar el stock al objeto
     *   3. meter el objeto en su zurrón
     *   4. registrar la compra
     *
     * @param bool $conTransaccion false = versión SIN transacción (para ver el problema)
     * @param bool $forzarFallo    true  = simula un fallo justo después de cobrar el oro
     * @throws DomainException si no hay oro o stock suficiente
     * @throws PDOException     si falla la base de datos
     */
    public function comprar(int $aventureroId, int $objetoId, int $cantidad, bool $conTransaccion = true, bool $forzarFallo = false): void
    {
        $this->traza = [];
        if ($cantidad < 1) {
            throw new DomainException('La cantidad debe ser al menos 1.');
        }

        if ($conTransaccion) {
            $this->pdo->beginTransaction();
            $this->traza[] = 'BEGIN TRANSACTION';
        }
        $bloqueo = $conTransaccion ? ' FOR UPDATE' : '';

        try {
            $stmt = $this->pdo->prepare('SELECT oro FROM aventureros WHERE id = :id' . $bloqueo);
            $stmt->execute([':id' => $aventureroId]);
            $aventurero = $stmt->fetch();

            $stmt = $this->pdo->prepare('SELECT precio, stock FROM objetos WHERE id = :id' . $bloqueo);
            $stmt->execute([':id' => $objetoId]);
            $objeto = $stmt->fetch();

            if ($aventurero === false || $objeto === false) {
                throw new DomainException('Aventurero u objeto no encontrado.');
            }

            $total = $objeto['precio'] * $cantidad;
            $this->traza[] = "Leo oro=$aventurero[oro], precio=$objeto[precio], stock=$objeto[stock]";

            if ($objeto['stock'] < $cantidad) {
                throw new DomainException('Stock insuficiente: quedan ' . $objeto['stock'] . ' unidades.');
            }
            if ($aventurero['oro'] < $total) {
                throw new DomainException("Oro insuficiente: cuesta $total y tienes {$aventurero['oro']}.");
            }

            $stmt = $this->pdo->prepare('UPDATE aventureros SET oro = oro - :total WHERE id = :id');
            $stmt->execute([':total' => $total, ':id' => $aventureroId]);
            $this->traza[] = "UPDATE aventureros: oro -= $total";

            if ($forzarFallo) {
                throw new RuntimeException('Fallo simulado tras cobrar');
            }

            $stmt = $this->pdo->prepare('UPDATE objetos SET stock = stock - :cantidad WHERE id = :id');
            $stmt->execute([':cantidad' => $cantidad, ':id' => $objetoId]);
            $this->traza[] = "UPDATE objetos: stock -= $cantidad";

            $stmt = $this->pdo->prepare(
                'INSERT INTO zurron (aventurero_id, objeto_id, cantidad) VALUES (:a, :o, :c) AS nuevo
                 ON DUPLICATE KEY UPDATE cantidad = zurron.cantidad + nuevo.cantidad'
            );
            $stmt->execute([':a' => $aventureroId, ':o' => $objetoId, ':c' => $cantidad]);
            $this->traza[] = 'INSERT/UPDATE zurron';

            $stmt = $this->pdo->prepare(
                'INSERT INTO compras (aventurero_id, objeto_id, cantidad, precio_unitario)
                 VALUES (:a, :o, :c, :p)'
            );
            $stmt->execute([':a' => $aventureroId, ':o' => $objetoId, ':c' => $cantidad, ':p' => $objeto['precio']]);
            $this->traza[] = 'INSERT compras';

            if ($conTransaccion) {
                $this->pdo->commit();
                $this->traza[] = 'COMMIT';
            }
        } catch (Throwable $ex) {
            if ($conTransaccion && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
                $this->traza[] = 'ROLLBACK';
            }
            throw $ex;
        }
    }

    /** Oro gastado por cada aventurero (LEFT JOIN para incluir a quien no ha comprado). */
    public function oroGastadoPorAventurero(): array
    {
        return $this->pdo->query(
            'SELECT a.nombre, COALESCE(SUM(c.cantidad * c.precio_unitario), 0) AS gastado
               FROM aventureros a
          LEFT JOIN compras c ON c.aventurero_id = a.id
              WHERE a.usuario <> \'admin\'
           GROUP BY a.id, a.nombre
           ORDER BY gastado DESC'
        )->fetchAll();
    }

    public function ultimasCompras(int $limite = 10): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT c.id, c.fecha, a.nombre AS aventurero, o.nombre AS objeto,
                    c.cantidad, c.precio_unitario, c.cantidad * c.precio_unitario AS total
               FROM compras c
               JOIN aventureros a ON a.id = c.aventurero_id
               JOIN objetos o     ON o.id = c.objeto_id
           ORDER BY c.fecha DESC, c.id DESC
              LIMIT :limite'
        );
        // LIMIT necesita un entero: con bindValue + PARAM_INT funciona tenga o no
        // activada la emulación de sentencias preparadas
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Importa (o actualiza) objetos desde un CSV separado por ';'
     * Cabecera esperada: nombre;tipo;rareza;precio;stock;descripcion
     *
     * Todo el fichero va en UNA transacción: si una línea es incorrecta,
     * no se importa ninguna.
     *
     * @return array{insertados:int, actualizados:int, errores:list<string>}
     */
    public function importarCsv(string $ruta): array
    {
        $resultado = ['insertados' => 0, 'actualizados' => 0, 'errores' => []];
        $esperada  = ['nombre', 'tipo', 'rareza', 'precio', 'stock', 'descripcion'];

        $f = fopen($ruta, 'r');
        if ($f === false) {
            throw new DomainException('No se puede abrir el fichero CSV.');
        }

        try {
            $cabecera = fgetcsv($f, null, ';', '"', '');
            if ($cabecera === false) {
                throw new DomainException('El fichero CSV está vacío.');
            }
            $cabecera[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $cabecera[0]);
            $cabecera = array_map('trim', $cabecera);
            if ($cabecera !== $esperada) {
                throw new DomainException('Cabecera no válida. Se esperaba: ' . implode(';', $esperada));
            }

            $sql = 'INSERT INTO objetos (nombre, tipo, rareza, precio, stock, descripcion)
                    VALUES (:nombre, :tipo, :rareza, :precio, :stock, :descripcion) AS n
                    ON DUPLICATE KEY UPDATE
                        tipo = n.tipo, rareza = n.rareza, precio = n.precio,
                        stock = n.stock, descripcion = n.descripcion';
            $stmt = $this->pdo->prepare($sql);

            $this->pdo->beginTransaction();
            $numLinea = 1;
            while (($campos = fgetcsv($f, null, ';', '"', '')) !== false) {
                $numLinea++;
                if ($campos === [null]) {
                    continue; // línea en blanco
                }

                $datos = array_combine($esperada, array_pad($campos, count($esperada), ''));
                [$d, $errores] = ObjetoModelo::validar($datos);
                if ($errores) {
                    $resultado['errores'][] = "Línea $numLinea: " . implode(' ', $errores);
                    continue;
                }

                $stmt->execute([
                    ':nombre'      => $d['nombre'],
                    ':tipo'        => $d['tipo'],
                    ':rareza'      => $d['rareza'],
                    ':precio'      => $d['precio'],
                    ':stock'       => $d['stock'],
                    ':descripcion' => $d['descripcion'] !== '' ? $d['descripcion'] : null,
                ]);
                // rowCount(): 1 = insertado, 2 = actualizado (ON DUPLICATE KEY UPDATE)
                if ($stmt->rowCount() === 1) {
                    $resultado['insertados']++;
                } else {
                    $resultado['actualizados']++;
                }
            }
        } catch (Throwable $ex) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $ex;
        } finally {
            fclose($f);
        }

        if ($resultado['errores']) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            $resultado['insertados'] = 0;
            $resultado['actualizados'] = 0;
        } elseif ($this->pdo->inTransaction()) {
            $this->pdo->commit();
        }

        return $resultado;
    }
}
