<?php
session_start(); //Inicia la sesión
require 'db.php'; // Conexión PDO

//  Usuario autenticado
if (empty($_SESSION['user_id'])) {
    header('Location: inicio.php');
    exit();
}

// Recupera el user_id desde la sesión
$user_id = $_SESSION['user_id'];

try {
    $stmt = $conn->prepare("SELECT username FROM users WHERE id = :user_id");
    $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->execute();

    $nombre_admin = $stmt->fetchColumn() ?: "Administrador";
} catch (PDOException $e) {
    die("Error al consultar la base de datos: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Administrador</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <h1>Bienvenido, <?php echo htmlspecialchars($nombre_admin, ENT_QUOTES, 'UTF-8'); ?>!</h1>
    <div class="dashboard">
        <button class="button blue" onclick="location.href='formulario.php'">Registrar</button>
        <button class="button blue" onclick="location.href='registro.php'">Registrar Usuarios</button>
        <button class="button blue" onclick="location.href='registradora.php'">Caja</button>
        <button class="button green" onclick="location.href='cambio_contraseña.php'">Cambiar Contraseña</button>
        <button class="button red" onclick="location.href='logout.php'">Cerrar Sesión</button>
    </div>
</body>
</html>
