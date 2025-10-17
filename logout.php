<?php
// inicia la sesión
session_start();

// destruye la sesión y elimina todas las variables de sesión
session_unset();
session_destroy();

// redirige al usuario a la página de inicio
header("Location: inicio.php");
exit();
?>