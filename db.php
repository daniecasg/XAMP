<?php
$host = 'localhost';
$port = 3308;
$dbname = 'suplemart';
$username = 'root';
$password = '';

try {
    // Crear una conexión PDO con opciones adicionales para mayor seguridad
    $conn = new PDO(
        "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, // Manejo de errores con excepciones
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, // Modo de obtención predeterminado como array asociativo
            PDO::ATTR_EMULATE_PREPARES => false, // Deshabilitar emulación de consultas preparadas
        ]
    );
} catch (PDOException $e) {
    // Manejo seguro de errores
    die("Error de conexión a la base de datos. Por favor, inténtelo más tarde.");
}
?>
