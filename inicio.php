<?php
session_start(); // Inicia la sesión
require 'db.php'; // Conexión PDO

// Si el usuario ya está logueado, redirigir a la página adecuada
if (isset($_SESSION['user_id'])) {
    header('Location: ' . ($_SESSION['role'] === 'admin' ? 'admin.php' : 'formulario.php'));
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($username) || empty($password)) {
        $error = "Por favor, complete todos los campos.";
    } else {
        try {
            $stmt = $conn->prepare("SELECT id, password, role FROM users WHERE username = :username");
            $stmt->bindParam(':username', $username, PDO::PARAM_STR);
            $stmt->execute();

            if ($stmt->rowCount() > 0) {
                $fila = $stmt->fetch(PDO::FETCH_ASSOC);

                if (password_verify($password, $fila['password'])) {
                    $_SESSION['user_id'] = $fila['id'];
                    $_SESSION['username'] = $username;
                    $_SESSION['role'] = $fila['role'];

                    // Redirigir según el rol
                    header('Location: ' . ($fila['role'] === 'admin' ? 'admin.php' : 'formulario.php'));
                    exit();
                } else {
                    $error = "Usuario o contraseña incorrectos.";
                }
            } else {
                $error = "Usuario o contraseña incorrectos.";
            }
        } catch (PDOException $e) {
            $error = "Error al consultar la base de datos: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Formulario de inicio de sesión para acceder a la plataforma Suplemart.">
    <title>Inicio de Sesión | Suplemart</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="form-container">
        <h2>Bienvenido</h2>

        <!-- Mostrar el mensaje de error si existe -->
        <?php if (isset($error)): ?>
            <p style="color: red; text-align: center;"><?= $error ?></p>
        <?php endif; ?>

        <form action="inicio.php" method="POST" novalidate>
            <div class="form-group">
                <label for="username">Nombre de usuario:</label>
                <input 
                    type="text" 
                    id="username" 
                    name="username" 
                    placeholder="Ingrese su nombre de usuario" 
                    required 
                    aria-required="true">
            </div>

            <div class="form-group">
                <label for="password">Contraseña:</label>
                <div style="position: relative;">
                    <input type="password" id="password" name="password" placeholder="Ingrese su contraseña" required aria-required="true">
                    <span class="toggle-password" onclick="togglePassword()">🙈</span>
                </div>
            </div>

            <button class="button green" type="submit">Iniciar Sesión</button>
        </form>

        <!-- 🔹 Botón para ir al registro -->
        <div class="register-link">
            <p>¿No tienes una cuenta?</p>
            <a href="registro.php?mode=user" class="button blue">Crear cuenta</a>
        </div>
    </div>

    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const icon = document.querySelector('.toggle-password');
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.textContent = '🐵';
            } else {
                passwordInput.type = 'password';
                icon.textContent = '🙈';
            }
        }
    </script>
</body>
</html>
