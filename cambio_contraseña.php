<?php
session_start(); //Inicia la sesión
require 'db.php'; // Conexión PDO

// Usuario Autenticado
if (empty($_SESSION['user_id'])) {
    header('Location: inicio.php');
    exit();
}

$error = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $current_password = trim($_POST['actual'] ?? '');
    $new_password = trim($_POST['nueva'] ?? '');

    // Validaciones de entrada
    if (empty($current_password) || empty($new_password)) {
        $error = "Por favor, complete todos los campos.";
    } elseif (strlen($new_password) < 5) {
        $error = "La nueva contraseña debe tener al menos 5 caracteres.";
    } else {
        try {
            // Consulta para obtener la contraseña actual
            $stmt = $conn->prepare("SELECT password FROM users WHERE id = :user_id");
            $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
            $stmt->execute();
            $hashed_password = $stmt->fetchColumn();

            // Verificar la contraseña actual
            if ($hashed_password && password_verify($current_password, $hashed_password)) {
                $new_hashed = password_hash($new_password, PASSWORD_DEFAULT);

                // Actualizar la contraseña
                $update = $conn->prepare("UPDATE users SET password = :new_password WHERE id = :user_id");
                $update->bindParam(':new_password', $new_hashed, PDO::PARAM_STR);
                $update->bindParam(':user_id', $user_id, PDO::PARAM_INT);

                if ($update->execute()) {
                    $success_message = "Contraseña actualizada exitosamente.";
                } else {
                    $error = "Error al actualizar la contraseña.";
                }
            } else {
                $error = "La contraseña actual no es correcta.";
            }
        } catch (PDOException $e) {
            $error = "Error al procesar la solicitud. Por favor, inténtelo de nuevo más tarde.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cambiar Contraseña</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="form-container">
        <?php
        if (isset($_SESSION['role'])) {
            $regresar_url = ($_SESSION['role'] === 'admin') ? 'admin.php' : 'formulario.php';
            echo '<a href="' . htmlspecialchars($regresar_url, ENT_QUOTES, 'UTF-8') . '" class="back-button" aria-label="Regresar">
                    <span style="font-size: 20px;">&#x2190;</span> 
                    <span style="font-size: 14px;">Regresar</span>
                  </a>';
        }
        ?>

        <h2>Cambiar Contraseña</h2>

        <?php if (!empty($error)): ?>
            <p style="color: red; text-align: center;"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <?php if (!empty($success_message)): ?>
            <p style="color: green; text-align: center;"><?= htmlspecialchars($success_message, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <form action="cambio_contraseña.php" method="POST">
            <div class="form-group">
                <label for="actual">Contraseña Actual:</label>
                <input type="password" name="actual" id="actual" placeholder="Ingrese su contraseña actual" required>
                <span class="toggle-password" onclick="togglePassword('actual')">🙈</span>
            </div>
            <div class="form-group">
                <label for="nueva">Nueva Contraseña:</label>
                <input type="password" name="nueva" id="nueva" placeholder="Ingrese su nueva contraseña" required>
                <span class="toggle-password" onclick="togglePassword('nueva')">🙈</span>
            </div>
            <div class="botones">
                <button type="submit" class="button blue">Actualizar Contraseña</button>
            </div>
        </form>
    </div>

    <script>
        /**
         * Alterna la visibilidad de la contraseña en un campo de entrada.
         * @param {string} fieldId - El ID del campo de entrada.
         */
        function togglePassword(fieldId) {
            const passwordInput = document.getElementById(fieldId);
            const icon = passwordInput.nextElementSibling;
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
