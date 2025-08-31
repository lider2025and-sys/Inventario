<?php
/**
 * registro.php
 *  - Registro de usuarios
 *  - Valida duplicados (cedula/correo) antes de insertar
 *  - Muestra mensajes claros al usuario
 */

require_once "config.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  // Recuperar datos del formulario
  $nombre   = trim($_POST['nombre'] ?? '');
  $cedula   = trim($_POST['cedula'] ?? '');
  $correo   = trim($_POST['correo'] ?? '');
  $prov_id  = (int)($_POST['provincia'] ?? 0);
  $pass_raw = $_POST['password'] ?? '';

  // Validaciones sencillas
  if ($nombre === '' || $cedula === '' || $correo === '' || $pass_raw === '' || !$prov_id) {
    $error = "Completa todos los campos.";
  } else {
    // Encriptar contraseña
    $password = password_hash($pass_raw, PASSWORD_DEFAULT);

    // Verificar duplicados antes de insertar
    $chk = $conn->prepare("SELECT id, cedula, correo FROM usuarios WHERE cedula=? OR correo=? LIMIT 1");
    $chk->bind_param("ss", $cedula, $correo);
    $chk->execute();
    $dup = $chk->get_result()->fetch_assoc();

    if ($dup) {
      if ($dup['cedula'] === $cedula) $error = "La cédula ya está registrada.";
      elseif ($dup['correo'] === $correo) $error = "El correo ya está registrado.";
    } else {
      // Insertar usuario
      $sql = "INSERT INTO usuarios (nombre, cedula, correo, password, provincia_id) VALUES (?, ?, ?, ?, ?)";
      $stmt = $conn->prepare($sql);
      $stmt->bind_param("ssssi", $nombre, $cedula, $correo, $password, $prov_id);
      if ($stmt->execute()) {
        header("Location: index.php?msg=Registrado con éxito");
        exit;
      } else {
        $error = "Error al registrar: " . $stmt->error;
      }
    }
  }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Registro</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="vh-100 d-flex align-items-center justify-content-center"
      style="background: linear-gradient(rgba(0,50,120,.65), rgba(0,50,120,.65)),
             url('assets/img/fondo-login.jpg') center/cover no-repeat;">
  <div class="card p-4 shadow-lg" style="width: 420px; border-radius: 16px;">
    <h3 class="text-center text-primary mb-3">Registro de Usuario</h3>

    <?php if (!empty($error)): ?>
      <div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- Formulario de registro -->
    <form method="POST" novalidate>
      <div class="mb-3">
        <label class="form-label">Nombre</label>
        <input type="text" name="nombre" class="form-control" required value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>">
      </div>
      <div class="mb-3">
        <label class="form-label">Cédula</label>
        <input type="text" name="cedula" class="form-control" required value="<?= htmlspecialchars($_POST['cedula'] ?? '') ?>">
      </div>
      <div class="mb-3">
        <label class="form-label">Correo</label>
        <input type="email" name="correo" class="form-control" required value="<?= htmlspecialchars($_POST['correo'] ?? '') ?>">
      </div>
      <div class="mb-3">
        <label class="form-label">Provincia</label>
        <select name="provincia" class="form-select" required>
          <option value="">Seleccione provincia</option>
          <?php
          // Cargar provincias desde la BD
          $res = $conn->query("SELECT id, nombre FROM provincias ORDER BY nombre");
          $sel = $_POST['provincia'] ?? '';
          while ($row = $res->fetch_assoc()) {
            $s = ($sel == $row['id']) ? "selected" : "";
            echo "<option value='{$row['id']}' $s>".htmlspecialchars($row['nombre'])."</option>";
          }
          ?>
        </select>
      </div>
      <div class="mb-3">
        <label class="form-label">Contraseña</label>
        <input type="password" name="password" class="form-control" required>
      </div>
      <button class="btn btn-primary w-100">Registrar</button>
      <p class="text-center mt-3"><a href="index.php">Volver al login</a></p>
    </form>
  </div>

  <!-- Bootstrap JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
