# Guía de trabajo · UD9 Mercado del Gremio

Esta guía te lleva paso a paso para que puedas avanzar **por tu cuenta**. En cada paso tienes:

- 📖 **Lo que necesitas saber**, con un ejemplo que **no** es la solución, sino el mismo patrón aplicado a otra tabla.
- 🛠️ **Qué tienes que programar**, con el archivo y los `TODO`.
- ✅ **Cómo sabes que funciona**: una prueba concreta en el navegador.
- 💾 **El commit** que debes hacer al terminar.

> Antes de empezar, recorre el **SCORM del Tema 9** (Canvas), sobre todo los apartados 4 (Conexión), 5 (Inyección SQL), 6 (Resultados) y 7 (Transacciones). Esta guía da por hecho que lo has visto.

---

## Paso 0 · Preparar el proyecto (10 min)

1. Sigue el `README.md` para copiar la carpeta en `www/`, arrancar Docker e importar `sql/mercado_gremio.sql`.
2. Crea un repositorio **público** en GitHub llamado `dwes-ud9-mercado`.
3. Dentro de `www/ud9-mercado`:

   ```
   git init
   git add .
   git commit -m "Kit inicial UD9"
   git branch -M main
   git remote add origin https://github.com/TU_USUARIO/dwes-ud9-mercado.git
   git push -u origin main
   ```

4. Abre <http://localhost:8080/ud9-mercado/01_conexion.php>. Tiene que salir **"🛠️ Falta por programar · Paso 1"**. Es lo esperado.

---

## Paso 1 · Conectar con PDO (20 min) · CE b

📖 **Lo que necesitas saber**

Para conectar, PDO necesita un **DSN** (una cadena que dice qué SGBD, dónde está y qué base de datos usar), el usuario, la contraseña y unas opciones:

```php
// Ejemplo con OTRA base de datos (biblioteca), no la del ejercicio
$dsn = "mysql:host=db;port=3306;dbname=biblioteca;charset=utf8mb4";
$pdo = new PDO($dsn, 'usuario', 'clave', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);
```

- El host es **`db`**, el nombre del servicio en Docker. **No** es `localhost`: dentro del contenedor de PHP, `localhost` es el propio contenedor de PHP.
- `ERRMODE_EXCEPTION`: si una consulta falla, PHP lanza una excepción en lugar de fallar en silencio.
- `utf8mb4`: para que las tildes y los emojis lleguen bien.

🛠️ **Qué programar:** `src/Conexion.php`, TODO 1.1 y 1.2. Los datos están en el array `$c`, que sale de `config.php`.

✅ **Cómo sabes que funciona:** el paso 1 sale **en verde**, con 15 objetos y 6 aventureros. Ahora rompe el código a propósito: cambia `'bd' => 'mercado_gremio'` por `'mercado'` en `config.php` y lee el error que sale. Después déjalo como estaba.

💾 `git commit -am "Paso 1: conexión PDO"`

Ahora mira los pasos **3**, **8** y **9**: ya funcionan. Léelos para ver cómo llegan las filas a PHP.

---

## Paso 2 · Consultar con filtros (40 min) · CE c, d

📖 **Lo que necesitas saber**

**Nunca** se mete un dato del usuario dentro del texto SQL. Se pone un **marcador** y el valor viaja aparte:

```php
// Ejemplo: libros de un autor y con menos de X páginas
$sql = 'SELECT titulo FROM libros WHERE 1 = 1';
$parametros = [];
if ($autor !== null) {
    $sql .= ' AND autor = :autor';
    $parametros[':autor'] = $autor;
}
$stmt = $pdo->prepare($sql);
$stmt->execute($parametros);
$libros = $stmt->fetchAll();
```

- `WHERE 1 = 1` es un truco para poder añadir siempre `AND ...` sin preocuparte de si es el primer filtro.
- **Los nombres de columna NO pueden ir como marcador.** Por eso `ORDER BY` se elige de una lista cerrada (`self::ORDENES`) y nunca con lo que escribe el usuario.

🛠️ **Qué programar:** `modelo/ObjetoModelo.php`, método `listar()`, TODO 2.1 a 2.5.

✅ **Cómo sabes que funciona** (en el paso 2):
- Tipo *Poción* + precio máximo *100* → **2 objetos**.
- Marca *Solo con stock* → desaparece la *Brújula encantada*.
- Ordena por *Precio ↓* → el primero es el *Elixir del fénix*.
- Prueba en la URL `?orden=nombre;DROP TABLE objetos` → no pasa nada y se ordena por nombre. ¿Por qué?

💾 `git commit -am "Paso 2: consultas con filtros"`

---

## Paso 3 · Modos de fetch (10 min, solo lectura) · CE c, e

Abre el paso 3 y fíjate en cada modo. Contesta en tu `RESPUESTAS.md` (ver la sección *Entrega*):

1. Con `FETCH_NUM`, ¿qué índice tiene la **primera** columna? El temario dice `$row[1]`: ¿es correcto?
2. ¿Qué modo usarías para rellenar un `<select>` con id y nombre?

---

## Paso 4 · Alta, modificación y baja (45 min) · CE f

📖 **Lo que necesitas saber**

```php
// INSERT → lastInsertId() devuelve el id que generó AUTO_INCREMENT
$stmt = $pdo->prepare('INSERT INTO libros (titulo, paginas) VALUES (:titulo, :paginas)');
$stmt->execute([':titulo' => $titulo, ':paginas' => $paginas]);
$id = (int) $pdo->lastInsertId();

// UPDATE / DELETE → rowCount() dice cuántas filas han cambiado
$stmt = $pdo->prepare('DELETE FROM libros WHERE id = ?');
$stmt->execute([$id]);
$borradas = $stmt->rowCount();
```

- `fetch()` devuelve **`false`** si no encuentra la fila. En `buscar()` tienes que devolver `null` en ese caso.
- No captures las excepciones en el modelo: ya las tratan `objeto_form.php` y `objeto_borrar.php`. Míralos.

🛠️ **Qué programar:** `buscar()`, `crear()`, `actualizar()` y `borrar()` en `modelo/ObjetoModelo.php` (TODO 4.1 a 4.4).

✅ **Cómo sabes que funciona** (en el paso 4):
- Crea un objeto llamado `Martillo <b>de</b> Thor`. Debe verse **con las etiquetas como texto**, no en negrita. ¿Qué función lo consigue?
- Crea otro objeto con un nombre que ya exista → *"Ya existe un objeto con ese nombre"*.
- Edítalo sin cambiar nada → *"No había nada que cambiar"*. ¿Qué ha devuelto `rowCount()`?
- Borra la *Espada corta de acero* → no te deja (clave ajena). Borra tu martillo → sí.

💾 `git commit -am "Paso 4: CRUD de objetos"`

---

## Paso 5 · Inyección SQL y login seguro (30 min) · CE b, c

📖 **Lo que necesitas saber**

Primero **ataca** el login inseguro de la izquierda (es la tabla `legado_usuarios`, hecha a propósito como en el temario):
- Usuario `admin' -- ` (con un espacio al final) y cualquier contraseña.
- Contraseña `' OR '1'='1`.

Mira el SQL que se muestra y explica en `RESPUESTAS.md` **por qué** entra.

El login seguro hace dos cosas:
1. Busca al usuario con una **sentencia preparada**.
2. Comprueba la contraseña en PHP con `password_verify($claveTecleada, $hashGuardado)`. La contraseña **nunca** se compara en SQL y nunca se guarda en claro: se guarda el resultado de `password_hash()`.

🛠️ **Qué programar:** `modelo/AventureroModelo.php`, `login()`, TODO 5.1 a 5.3.

✅ **Cómo sabes que funciona:**
- `elira` / `gremio123` → *"Bienvenido, Elira Vientoclaro"* y su nombre arriba a la derecha.
- `elira` / `otra` → *"Usuario o contraseña incorrectos"*.
- Los dos ataques de antes en el login seguro → **no entran**.

💾 `git commit -am "Paso 5: login seguro"`

---

## Paso 6 · La compra como transacción (45 min) · CE g

📖 **Lo que necesitas saber**

Comprar son **4 escrituras**: restar el oro, restar el stock, meter el objeto en el zurrón y registrar la compra. O se hacen todas, o ninguna.

```php
try {
    $pdo->beginTransaction();
    // ... varias consultas ...
    $pdo->commit();            // se guardan todas a la vez
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();      // se deshace todo lo hecho desde beginTransaction
    }
    throw $ex;                 // ¡importante! que la página se entere del fallo
}
```

`SELECT ... FOR UPDATE` bloquea las filas leídas hasta el `commit()`: si dos aventureros compran el último objeto a la vez, el segundo espera.

🛠️ **Qué programar:** `modelo/MercadoModelo.php`, `comprar()`. Los pasos a) a i) están en el TODO 6. Ve añadiendo textos a `$this->traza[]` para ver en pantalla qué pasa.

✅ **Cómo sabes que funciona** (en el paso 6, siguiendo su *Guion de la demo*):
1. Compra normal: baja el oro, baja el stock y aparece en *Últimas compras*.
2. Marca **Simular fallo** → ROLLBACK: el oro **no** cambia.
3. Marca **Simular fallo** + **SIN transacción** → Lío pierde el oro y no recibe nada. Explica en `RESPUESTAS.md` qué ha pasado.
4. Brújula encantada (stock 0) → error de stock. Elixir del fénix con Lío → error de oro.
5. Pulsa **↺ Restaurar los datos iniciales** al terminar.

💾 `git commit -am "Paso 6: compra con transacción"`

---

## Paso 7 · Importar un CSV (30 min) · CE e, f

📖 **Lo que necesitas saber**

```php
$f = fopen($ruta, 'r');                                   // r = solo lectura
while (($campos = fgetcsv($f, null, ';', '"', '')) !== false) {
    // $campos es un array con las columnas de esa línea
}
fclose($f);
```

- El separador es `;` porque Excel en español guarda así los CSV.
- Excel añade al principio un carácter invisible (el **BOM**) que hay que quitar de la cabecera.
- Todo el fichero va en **una transacción**: si una línea está mal, no se importa ninguna.

🛠️ **Qué programar:** `modelo/MercadoModelo.php`, `importarCsv()`, TODO 7.1 a 7.5. Puedes reutilizar `ObjetoModelo::validar()`.

✅ **Cómo sabes que funciona:**
- *Catálogo con errores* → *"No se ha importado nada (ROLLBACK). Línea 3: … Línea 4: …"*.
- *Catálogo nuevo* → *"3 nuevos y 2 actualizados"*. Comprueba en el paso 2 que la *Poción de curación* cuesta ahora 22.
- El botón *Descargar compras.csv* ya funciona: ábrelo en Excel.

💾 `git commit -am "Paso 7: importación CSV"`

---

## Entrega y evaluación

Esta tarea **cuenta para nota**: es el entregable del **RA 6**. Se corrige con una rúbrica de 7 criterios (CE b a h), sobre 10 puntos, que puedes ver en la tarea de Canvas. Cada prueba ✅ de esta guía es una de las cosas que se comprueban al corregir.


1. Crea en la raíz del proyecto un archivo **`RESPUESTAS.md`** con:
   - las respuestas a las preguntas de los pasos 3, 5 y 6;
   - **una captura** de cada paso funcionando (pasos 1, 2, 4, 5, 6 y 7);
   - qué te ha costado más y cómo lo has resuelto.
2. `git commit -am "Respuestas"` y `git push`.
3. En Canvas, entrega **la URL de tu repositorio**.

Se revisa **el último commit dentro de plazo**. Haz un commit por paso: el historial demuestra que el trabajo es tuyo.

> **IA:** la única permitida en el módulo es el cuaderno de NotebookLM del profesor. Si la usas, indícalo en `RESPUESTAS.md`.

## Si te atascas

| Mensaje | Causa probable |
|---|---|
| `getaddrinfo for db failed` | Docker está parado: `docker compose up -d --wait` |
| `Unknown database 'mercado_gremio'` | No has importado `sql/mercado_gremio.sql` |
| `SQLSTATE[HY093] Invalid parameter number` | Los `:marcadores` del SQL no coinciden con las claves del array de `execute()` |
| `Trying to access array offset on value of type bool` | `fetch()` ha devuelto `false` (no hay fila) y no lo has comprobado |
| La compra dice "realizada" aunque falle | Te falta `throw $ex;` después del `rollBack()` |
| Has roto los datos | Paso 6 → **↺ Restaurar los datos iniciales** |
