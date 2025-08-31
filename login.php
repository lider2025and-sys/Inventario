<?php
/**
 * login.php
 *  - Procesa el POST del formulario de index.php
 *  - Verifica correo/contraseña
 *  - Crea sesión y redirige a dashboard.php
 */

require_once "config.php";

// Si no llega por POST, regresamos al login
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
  header("Location: index.php");
  exit;
}

// Tomar variables del formulario
$correo = $_POST['correo'] ?? '';
$pass   = $_POST['password'] ?? '';

// Preparar SELECT con JOIN a roles para traer el nombre del rol
$sql = "SELECT u.id, u.nombre, u.cedula, u.correo, u.password, u.rol_id, u.provincia_id, r.nombre AS rol
        FROM usuarios u
        JOIN roles r ON r.id = u.rol_id
        WHERE u.correo = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $correo);
$stmt->execute();
$res = $stmt->get_result();

// Si existe el usuario y la contraseña es correcta, guardamos en sesión
if ($res && $res->num_rows === 1) {
  $user = $res->fetch_assoc();
  if (password_verify($pass, $user['password'])) {
    $_SESSION['usuario'] = [
      'id' => (int)$user['id'],
      'nombre' => $user['nombre'] ?: $user['correo'],
      'correo' => $user['correo'],
      'rol_id' => (int)$user['rol_id'],
      'rol' => $user['rol'],
      'provincia_id' => $user['provincia_id'] ? (int)$user['provincia_id'] : null
    ];
    header("Location: dashboard.php");
    exit;
  }
}

// Si falla, volvemos con error
header("Location: index.php?err=Credenciales inválidas");
exit;
?>
