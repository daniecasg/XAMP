<?php
require 'db.php'; // Conexión PDO

$datos = [];
$tiendaSeleccionada = $_GET['tienda'] ?? '';
$usuarioSeleccionado = $_GET['usuario'] ?? '';

// Consulta con filtros dinámicos
try {
    $sql = "SELECT 
                u.username AS nombre_usuario,
                c.fecha,
                c.ingreso_efectivo AS ingreso,
                c.egreso_efectivo AS egreso,
                (c.ingreso_efectivo - c.egreso_efectivo) AS total,
                c.ventas_tarjeta AS tarjeta,
                c.transferencia
            FROM caja_registradora c
            LEFT JOIN users u ON c.user_id = u.id
            WHERE 1=1"; // Para poder concatenar condiciones dinámicamente

    $params = [];

    if (!empty($tiendaSeleccionada)) {
        $sql .= " AND c.tienda = :tienda";
        $params[':tienda'] = $tiendaSeleccionada;
    }

    if (!empty($usuarioSeleccionado)) {
        $sql .= " AND u.username = :usuario";
        $params[':usuario'] = $usuarioSeleccionado;
    }

    $sql .= " ORDER BY c.fecha ASC";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $datos = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error al obtener los datos: " . $e->getMessage());
}

// Consulta para totales por tienda
try {
    $stmt_totales = $conn->prepare("
        SELECT 
            tienda,
            SUM(ingreso_efectivo) AS total_ingresos,
            SUM(egreso_efectivo) AS total_egresos,
            SUM(ingreso_efectivo) - SUM(egreso_efectivo) AS total_general
        FROM caja_registradora
        GROUP BY tienda
    ");
    $stmt_totales->execute();
    $totales_tiendas = $stmt_totales->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error al obtener los totales: " . $e->getMessage());
}

// Obtener lista de usuarios normales (sin admin) para autocompletar
try {
    $stmt_users = $conn->prepare("SELECT username FROM users WHERE role = 'user' ORDER BY username ASC");
    $stmt_users->execute();
    $usuarios = $stmt_users->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    die("Error al obtener la lista de usuarios: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperación de Datos - Caja Registradora</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .filter-form div {
            display: flex;
            flex-direction: column;
        }
        input[type="text"], select {
            padding: 0.4em 0.6em;
            border-radius: 5px;
            border: 1px solid #ccc;
        }
    </style>
</head>
<body>
    <div>
        <h2 style="text-align:center;">Recuperación de Datos</h2>
        <p style="text-align:center;">Sección de recuperación de datos de la caja registradora.</p>

        <a href="admin.php" class="back-button" aria-label="Regresar" style="display:block; text-align:center; margin-bottom:1em;">
            <span style="font-size: 20px;">&#x2190;</span> 
            <span style="font-size: 14px;">Regresar</span>
        </a>

        <!-- Formulario de filtros combinados -->
        <form method="GET" class="filter-form">
            <!-- Filtro por tienda -->
            <div>
                <label for="tienda">Tienda:</label>
                <select name="tienda" id="tienda" onchange="this.form.submit()">
                    <option value="">Todas</option>
                    <option value="Escondida" <?= $tiendaSeleccionada === 'Escondida' ? 'selected' : '' ?>>Escondida</option>
                    <option value="Cuarta" <?= $tiendaSeleccionada === 'Cuarta' ? 'selected' : '' ?>>Cuarta</option>
                </select>
            </div>

            <!-- Filtro por usuario con autocompletar -->
            <div>
                <label for="usuario">Usuario:</label>
                <input list="usuarios" name="usuario" id="usuario" value="<?= htmlspecialchars($usuarioSeleccionado) ?>" onchange="this.form.submit()" placeholder="Buscar usuario">
                <datalist id="usuarios">
                    <?php foreach ($usuarios as $usuario) : ?>
                        <option value="<?= htmlspecialchars($usuario) ?>"></option>
                    <?php endforeach; ?>
                </datalist>
            </div>
        </form>

        <h2 style="text-align:center;">Totales por Tienda</h2>
        <table>
            <thead>
                <tr>
                    <th>Ingresos</th>
                    <th>Egresos</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($totales_tiendas as $total): ?>
                    <tr>
                        <td>$<?= number_format($total['total_ingresos'], 2) ?></td>
                        <td>$<?= number_format($total['total_egresos'], 2) ?></td>
                        <td>$<?= number_format($total['total_general'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <h1 style="text-align:center;">Datos de la Caja Registradora</h1>
        <table>
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Fecha</th>
                    <th>Ingreso</th>
                    <th>Egreso</th>
                    <th>Total</th>
                    <th>Tarjeta</th>
                    <th>Transferencia</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($datos)) : ?>
                    <?php foreach ($datos as $row) : ?>
                        <tr>
                            <td><?= htmlspecialchars($row['nombre_usuario']) ?></td>
                            <td><?= htmlspecialchars($row['fecha']) ?></td>
                            <td><?= htmlspecialchars($row['ingreso']) ?></td>
                            <td><?= htmlspecialchars($row['egreso']) ?></td>
                            <td><?= htmlspecialchars($row['total']) ?></td>
                            <td><?= htmlspecialchars($row['tarjeta']) ?></td>
                            <td><?= htmlspecialchars($row['transferencia']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else : ?>
                    <tr><td colspan="7" style="text-align:center;">No se encontraron datos</td></tr>
                <?php endif; ?>
            </tbody>
        </table>

        <form action="logout.php" method="POST" class="botones" style="text-align:center; margin-top:1em;">
            <button type="submit" class="button red">Cerrar Sesión</button>
        </form>
    </div>
</body>
</html>
