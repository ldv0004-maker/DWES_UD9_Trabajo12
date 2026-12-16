# UD9 · Mercado del Gremio

El gremio abre su mercado: los aventureros compran armas, pociones y pergaminos con su oro.
En esta unidad vas a programar **el acceso a datos** de la aplicación con **PHP + PDO + MySQL**.
Las vistas (HTML) ya están hechas: tú te ocupas de hablar con la base de datos.

> 👉 **Empieza por [`GUIA_ALUMNO.md`](GUIA_ALUMNO.md)**: te explica cada paso, cómo comprobarlo y qué entregar.

## 1. Instalación (5 minutos)

1. Copia la carpeta `ud9-mercado` dentro de `www/` de tu entorno **docker-lamp-dwes**:

   ```
   docker-lamp-dwes/
   └── www/
       └── ud9-mercado/   ← aquí
   ```

2. Arranca el entorno (desde la carpeta `docker-lamp-dwes`):

   ```
   docker compose up -d --wait
   ```

3. Carga la base de datos. Elige **una** de estas dos formas:
   - **phpMyAdmin** → <http://localhost:8081> → pestaña *Importar* → `www/ud9-mercado/sql/mercado_gremio.sql`
   - **Terminal**, desde la carpeta `docker-lamp-dwes`:

     ```
     docker exec -i dwes-db mysql -udwes -pdwes < www/ud9-mercado/sql/mercado_gremio.sql
     ```

4. Abre <http://localhost:8080/ud9-mercado/>

> El script se puede ejecutar todas las veces que quieras: borra la base de datos y la vuelve a crear con los datos iniciales.

## 2. Qué hay que programar

Cada página te dirá **qué falta** y en qué archivo. Busca los comentarios `TODO` y sigue el orden:

| Paso | Archivo | Método |
|---|---|---|
| 1 · Conexión | `src/Conexion.php` | `obtener()` |
| 2 · Consultas | `modelo/ObjetoModelo.php` | `listar()` |
| 4 · CRUD | `modelo/ObjetoModelo.php` | `buscar()`, `crear()`, `actualizar()`, `borrar()` |
| 5 · Login seguro | `modelo/AventureroModelo.php` | `login()` |
| 6 · Transacción | `modelo/MercadoModelo.php` | `comprar()` |
| 7 · CSV | `modelo/MercadoModelo.php` | `importarCsv()` |

Los pasos 3, 8 y 9 ya funcionan en cuanto termines el paso 1: léelos y entiende qué hacen.

## 3. Reglas del módulo

- **Siempre PDO con sentencias preparadas.** Nunca concatenes datos del usuario en el SQL.
- **Las contraseñas nunca se guardan en claro:** `password_hash()` y `password_verify()`.
- **Todo lo que se pinta en HTML pasa por `e()`** (que usa `htmlspecialchars`).
- Desde PHP el servidor de MySQL es **`db`**, no `localhost`.

## 4. Usuarios de prueba

Login seguro (tabla `aventureros`): `brunilda`, `elira`, `tomas`, `sor_ines`, `lio`, `admin` · contraseña **`gremio123`**.

## 5. Contraste con Node.js + TypeScript (opcional)

La carpeta `node/` hace la misma consulta del catálogo con `mysql2`. Se ejecuta en tu equipo, fuera de Docker, y se conecta por el puerto **3307**:

```
cd www/ud9-mercado/node
npm install
npm run catalogo -- 100
```

## Estructura

```
ud9-mercado/
├── config.php          datos de conexión (lee las variables del entorno Docker)
├── src/                Conexion.php, funciones comunes y arranque
├── modelo/             TODO el acceso a datos está aquí
├── vistas/             cabecera y pie comunes
├── 01_…09_*.php        una página por paso
├── datos/              CSV de ejemplo para el paso 7
├── sql/                script de la base de datos
└── node/               contraste en Node.js + TypeScript
```
