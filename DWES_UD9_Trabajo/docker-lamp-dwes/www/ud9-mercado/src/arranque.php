<?php
declare(strict_types=1);

// Se incluye al principio de cada página: carga funciones y modelos.
require_once __DIR__ . '/funciones.php';
require_once __DIR__ . '/../modelo/ObjetoModelo.php';
require_once __DIR__ . '/../modelo/AventureroModelo.php';
require_once __DIR__ . '/../modelo/MercadoModelo.php';

const PASOS = [
    '01_conexion.php' => '1 · Conexión',
    '02_catalogo.php' => '2 · Consultas',
    '03_fetch.php'    => '3 · Modos de fetch',
    '04_objetos.php'  => '4 · CRUD',
    '05_login.php'    => '5 · Inyección SQL',
    '06_comprar.php'  => '6 · Transacción',
    '07_csv.php'      => '7 · Ficheros CSV',
    '08_grafica.php'  => '8 · Visualización',
    '09_mysqli.php'   => '9 · Contraste mysqli',
];
