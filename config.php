<?php
// Configuración para Render/Docker - Usa variables de entorno
$pg_host = getenv('PG_HOST') ?: 'postgres_db';
$pg_db = getenv('PG_DB') ?: 'escuela_db';
$pg_user = getenv('PG_USER') ?: 'postgres';
$pg_pass = getenv('PG_PASSWORD') ?: 'postgres123';

$mongo_uri = getenv('MONGO_URI') ?: 'mongodb://mongo_db:27017';
$mongo_db = 'escuela_db';
$mongo_collection = 'estudiantes';

// Cargar autoload de Composer con ruta absoluta
require_once __DIR__ . '/vendor/autoload.php';

use MongoDB\Client;

// Conexión PostgreSQL
try {
    $pdo = new PDO("pgsql:host=$pg_host;dbname=$pg_db", $pg_user, $pg_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Crear tabla si no existe
    $pdo->exec("CREATE TABLE IF NOT EXISTS estudiantes (
        id SERIAL PRIMARY KEY,
        nombre VARCHAR(100) NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        edad INT,
        carrera VARCHAR(100),
        fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
} catch(PDOException $e) {
    error_log("Error PostgreSQL: " . $e->getMessage());
    die("Error de conexión a PostgreSQL: " . $e->getMessage());
}

// Conexión MongoDB
try {
    $mongo = new Client($mongo_uri);
    $collection = $mongo->selectDatabase($mongo_db)->selectCollection($mongo_collection);
    // Crear índice único en email
    $collection->createIndex(['email' => 1], ['unique' => true]);
} catch(Exception $e) {
    error_log("Error MongoDB: " . $e->getMessage());
    die("Error de conexión a MongoDB: " . $e->getMessage());
}
?>