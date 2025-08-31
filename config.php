<?php
/**
 * config.php
 *  - Conecta a MySQL (mysqli)
 *  - Activa charset UTF-8
 *  - Inicia sesión (session_start)
 *  - Este archivo se incluye en TODAS las páginas que lo necesitan
 */

// Parámetros de conexión
$host = "localhost";   // Servidor MySQL
$user = "root";        // Usuario de MySQL (XAMPP/Laragon suelen usar 'root')
$pass = "";            // Contraseña de MySQL (vacío por defecto en XAMPP)
$db   = "inventario_db"; // Nombre de la base de datos

// Conexión
$conn = new mysqli($host, $user, $pass, $db);

// Verificar error de conexión
if ($conn->connect_error) {
  die("Error de conexión: " . $conn->connect_error);
}

// Forzar conjunto de caracteres UTF-8 para evitar problemas con tildes/ñ
$conn->set_charset("utf8mb4");

// Iniciar sesión si no existe (para manejar login)
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
?>
