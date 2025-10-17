<?php
session_start(); // Inicia la sesión
require 'db.php'; // Conexión PDO

// Usuario autenticado
if (!isset($_SESSION['user_id'])) {
    die("Acceso no autorizado. <a href='inicio.html'>Iniciar sesión</a>");
}

$error = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fecha = trim($_POST['fecha'] ?? '');
    $hora = trim($_POST['hora'] ?? '');
    $ingreso_efectivo = floatval($_POST['ingreso_efectivo'] ?? 0);
    $egreso_efectivo = floatval($_POST['egreso_efectivo'] ?? 0);
    $ventas_tarjeta = floatval($_POST['ventas_tarjeta'] ?? 0);
    $transferencia = floatval($_POST['transferencia'] ?? 0);
    $tienda = htmlspecialchars(trim($_POST['tienda'] ?? ''), ENT_QUOTES, 'UTF-8');

    if (empty($fecha) || empty($hora) || empty($tienda)) {
        $error = "Por favor, complete todos los campos obligatorios.";
    } else {
        // User_id de la sesión
        $user_id = $_SESSION['user_id'];

        try {
            // Prepara la consulta SQL para insertar los datos en la tabla 'caja_registradora'
            $stmt = $conn->prepare("INSERT INTO caja_registradora (fecha, hora, ingreso_efectivo, egreso_efectivo, ventas_tarjeta, transferencia, tienda, user_id) 
                                    VALUES (:fecha, :hora, :ingreso_efectivo, :egreso_efectivo, :ventas_tarjeta, :transferencia, :tienda, :user_id)");

            // Asociacón de los valores a los parámetros
            $stmt->bindParam(':fecha', $fecha);
            $stmt->bindParam(':hora', $hora);
            $stmt->bindParam(':ingreso_efectivo', $ingreso_efectivo);
            $stmt->bindParam(':egreso_efectivo', $egreso_efectivo);
            $stmt->bindParam(':ventas_tarjeta', $ventas_tarjeta);
            $stmt->bindParam(':transferencia', $transferencia);
            $stmt->bindParam(':tienda', $tienda);
            $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);

            // Ejecución a la consulta
            if ($stmt->execute()) {
                $success_message = "Datos registrados correctamente.";
            } else {
                $error = "Error al registrar los datos.";
            }
        } catch (PDOException $e) {
            $error = "Error al registrar los datos. Por favor, inténtelo más tarde.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Formulario de Registro</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="form-container">
        <!-- Mostrar la flecha solo si el usuario es administrador -->
        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
            <a href="admin.php" class="back-button" aria-label="Regresar">
                &#x2190; <span style="font-size: 14px;">Regresar</span>
            </a>
        <?php endif; ?>
        
        <h2>Registro</h2>
        
        <!-- Mostrar el mensaje de éxito o error si existe -->
        <?php if (!empty($success_message)): ?>
            <p style="color: green; text-align: center;"><?= htmlspecialchars($success_message, ENT_QUOTES, 'UTF-8') ?></p>
        <?php elseif (!empty($error)): ?>
            <p style="color: red; text-align: center;"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <!-- Formulario Principal -->
        <form action="formulario.php" method="POST" id="formulario-principal">
            <!-- Fecha y Hora -->
            <div class="form-group date-time-group">
                <div>
                    <label for="fecha">Fecha:</label>
                    <input type="date" id="fecha" name="fecha" readonly>
                </div>
                <div>
                    <label for="hora">Hora:</label>
                    <input type="time" id="hora" name="hora" readonly>
                </div>
            </div>

            <!-- Ingreso de efectivo -->
            <div class="form-group">
                <label for="ingreso_efectivo">Ingreso de Efectivo:</label>
                <input type="text" id="ingreso_efectivo" name="ingreso_efectivo" placeholder="Ingrese el monto" oninput="this.value=this.value.replace(/[^0-9.]/g,'')" required>
            </div>

            <!-- Egreso de efectivo -->
            <div class="form-group">
                <label for="egreso_efectivo">Egreso de Efectivo:</label>
                <input type="text" id="egreso_efectivo" name="egreso_efectivo" placeholder="Ingrese el monto" oninput="this.value=this.value.replace(/[^0-9.]/g,'')" required>
            </div>

            <!-- Ventas con tarjeta -->
            <div class="form-group">
                <label for="ventas_tarjeta">Ventas con Tarjeta:</label>
                <input type="text" id="ventas_tarjeta" name="ventas_tarjeta" placeholder="Ingrese el monto" oninput="this.value=this.value.replace(/[^0-9.]/g,'')">
            </div>

            <!-- Transferencia -->
            <div class="form-group">
                <label for="transferencia">Transferencia:</label>
                <input type="text" id="transferencia" name="transferencia" placeholder="Ingrese el monto" oninput="this.value=this.value.replace(/[^0-9.]/g,'')">
            </div>

            <!-- Tienda -->
            <div class="form-group">
                <label for="tienda">Tienda:</label>
                <select id="tienda" name="tienda" required>
                    <option value="" disabled selected>Seleccione la tienda</option>
                    <option value="Escondida">Escondida</option>
                    <option value="Cuarta">Cuarta</option>
                </select>
            </div>

            <!-- Botón de Enviar -->
            <div class="botones">
                <button type="submit" class="button green">Enviar</button>
            </div>
        </form>

        <!-- Mostrar el botón de Cambiar Contraseña solo si el usuario no es administrador -->
        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'user'): ?>
            <div class="botones">
                <button onclick="location.href='cambio_contraseña.php'" class="button blue">Cambiar Contraseña</button>
            </div>
        <?php endif; ?>

        <!-- Botón de Cerrar Sesión -->
        <form action="logout.php" method="GET" class="botones">
            <button type="submit" class="button red">Cerrar Sesión</button>
        </form>
    </div>

    <script>
        // Establecer la fecha y hora actual en los campos correspondientes
        document.addEventListener('DOMContentLoaded', () => {
            const fechaInput = document.getElementById('fecha');
            const horaInput = document.getElementById('hora');
            const ahora = new Date();

            fechaInput.value = ahora.toISOString().split('T')[0];
            horaInput.value = ahora.toTimeString().slice(0, 5);
        });

        // Asegurar valores predeterminados para campos opcionales
        document.getElementById('formulario-principal').addEventListener('submit', function () {
            const tarjeta = document.getElementById('ventas_tarjeta');
            const transferencia = document.getElementById('transferencia');

            if (tarjeta.value === '') tarjeta.value = 0;
            if (transferencia.value === '') transferencia.value = 0;
        });
    </script>
</body>
</html>
