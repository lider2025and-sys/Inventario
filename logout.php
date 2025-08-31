<?php
/**
 * logout.php
 *  - Cierra sesión y regresa al login
 */
require_once "config.php";
session_unset();      // Limpiar variables de sesión
session_destroy();    // Destruir sesión
header("Location: index.php?msg=Sesión cerrada");
exit;
?>
