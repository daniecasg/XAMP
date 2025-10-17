<?php
require 'db.php'; // Conexión PDO
session_start();

// Inicializar mensajes
$errorMessage = '';
$successMessage = '';

// Detectar modo de registro
$modoPublico = (isset($_GET['mode']) && $_GET['mode'] === 'user');

// Si el usuario NO es admin y NO es registro público, evitar acceso directo
if (!$modoPublico && (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin')) {
    header('Location: inicio.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $role = $modoPublico ? 'user' : trim($_POST['role'] ?? '');

    if (empty($username) || empty($password) || empty($role)) {
        $errorMessage = 'Por favor, complete todos los campos.';
    } else {
        try {
            $stmt = $conn->prepare("SELECT COUNT(*) FROM users WHERE username = :username");
            $stmt->bindParam(':username', $username, PDO::PARAM_STR);
            $stmt->execute();
            $userExists = $stmt->fetchColumn();

            if ($userExists) {
                $errorMessage = 'El nombre de usuario ya está en uso. Por favor, elija otro.';
            } else {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $insert = $conn->prepare("INSERT INTO users (username, password, role) VALUES (:username, :password, :role)");
                $insert->bindParam(':username', $username, PDO::PARAM_STR);
                $insert->bindParam(':password', $hashedPassword, PDO::PARAM_STR);
                $insert->bindParam(':role', $role, PDO::PARAM_STR);

                if ($insert->execute()) {
                    $successMessage = 'Usuario registrado exitosamente.';

                    // Si es modo público, redirigir al inicio de sesión
                    if ($modoPublico) {
                        header("refresh:2;url=inicio.php");
                    }
                } else {
                    $errorMessage = 'Hubo un error al registrar el usuario. Intente nuevamente.';
                }
            }
        } catch (PDOException $e) {
            $errorMessage = 'Error de base de datos: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registro de Usuarios</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="form-container">
        <?php if (!$modoPublico): ?>
            <a href="admin.php" class="back-button" aria-label="Regresar">
                <span style="font-size: 20px;">&#x2190;</span> 
                <span style="font-size: 14px;">Regresar</span>
            </a>
        <?php else: ?>
            <a href="inicio.php" class="back-button" aria-label="Regresar">
                <span style="font-size: 20px;">&#x2190;</span> 
                <span style="font-size: 14px;">Regresar</span>
            </a>
        <?php endif; ?>

        <h2>Registro de Usuarios</h2>

        <?php if ($errorMessage): ?>
            <p style="color: red; text-align: center;"><?php echo $errorMessage; ?></p>
        <?php elseif ($successMessage): ?>
            <p style="color: green; text-align: center;"><?php echo $successMessage; ?></p>
        <?php endif; ?>

        <form action="registro.php<?php echo $modoPublico ? '?mode=user' : ''; ?>" method="POST">
            <div class="form-group">
                <label for="username">Usuario:</label>
                <input type="text" id="username" name="username" placeholder="Ingrese el nombre de usuario" required>
            </div>

            <div class="form-group">
                <label for="password">Contraseña:</label>
                <div style="position: relative;">
                    <input type="password" id="password" name="password" placeholder="Ingrese su contraseña" required>
                    <span class="toggle-password" onclick="togglePassword()">🙈</span>
                </div>
            </div>

            <?php if (!$modoPublico): ?>
                <div class="form-group">
                    <label for="role">Rol:</label>
                    <select id="role" name="role" required>
                        <option value="" disabled selected>Seleccione el rol</option>
                        <option value="admin">Administrador</option>
                        <option value="user">Usuario</option>
                    </select>
                </div>
            <?php endif; ?>

            <div class="botones">
                <button type="submit" class="button green">Registrar</button>
            </div>
        </form>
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
