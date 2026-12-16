<?php
declare(strict_types=1);

final class AventureroModelo
{
    public function __construct(private PDO $pdo) {}

    public function listar(): array
    {
        // Sin datos externos: query() es suficiente. Nunca devolvemos el hash.
        return $this->pdo->query(
            'SELECT id, usuario, nombre, clase, nivel, oro FROM aventureros ORDER BY nombre'
        )->fetchAll();
    }

    public function buscar(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, usuario, nombre, clase, nivel, oro FROM aventureros WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** Zurrón de un aventurero: JOIN entre zurron y objetos. */
    public function zurron(int $id): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT o.nombre, o.tipo, z.cantidad
               FROM zurron z
               JOIN objetos o ON o.id = z.objeto_id
              WHERE z.aventurero_id = ?
           ORDER BY o.nombre'
        );
        $stmt->execute([$id]);
        return $stmt->fetchAll();
    }

    /**
     * LOGIN SEGURO.
     * 1) Se busca al usuario con una sentencia preparada (el texto tecleado
     *    nunca forma parte del SQL).
     * 2) La contraseña se comprueba en PHP con password_verify() contra el hash.
     */
    public function login(string $usuario, string $clave): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, usuario, nombre, clase, password_hash FROM aventureros WHERE usuario = :usuario'
        );
        $stmt->execute([':usuario' => $usuario]);
        $fila = $stmt->fetch();

        if ($fila === false || !password_verify($clave, $fila['password_hash'])) {
            return null;
        }

        unset($fila['password_hash']);
        return $fila;
    }

    /**
     * LOGIN INSEGURO. SOLO PARA LA DEMO DE INYECCIÓN SQL.
     * Reproduce el patrón del temario: SQL concatenado y contraseñas en claro.
     * Devuelve también la consulta para enseñarla en pantalla.
     *
     * @return array{0: ?array, 1: string}
     */
    public function loginInseguro(string $usuario, string $clave): array
    {
        $sql = "SELECT id, usuario FROM legado_usuarios
                 WHERE usuario = '$usuario' AND password = '$clave'";   // ¡NUNCA!
        try {
            $fila = $this->pdo->query($sql)->fetch();
            return [$fila ?: null, $sql];
        } catch (PDOException $ex) {
            // Un error de sintaxis también le da pistas al atacante
            return [null, $sql . "\n\n-- ERROR: " . $ex->getMessage()];
        }
    }
}
