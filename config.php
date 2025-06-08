<?php
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root'); // Cambia por tu usuario de MySQL
define('DB_PASSWORD', '');     // Cambia por tu contraseña de MySQL
define('DB_NAME', 'videojuegos2');

// Intentar conectar a la base de datos MySQL
$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Verificar la conexión
if ($conn->connect_error) {
    die("ERROR: No se pudo conectar. " . $conn->connect_error);
}
?>