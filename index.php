<?php require_once "config.php"; ?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Login - Inventario</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="vh-100 d-flex align-items-center justify-content-center"
      style="background: linear-gradient(rgba(0,50,120,.65), rgba(0,50,120,.65)),
             url('assets/img/fondo-login.jpg') center/cover no-repeat;">
  <div class="card p-4 shadow-lg" style="width: 360px; border-radius: 16px;">
    <h3 class="text-center text-primary mb-3">Gestor de Inventario</h3>
    <?php if (!empty($_GET['msg'])): ?>
      <div class="alert alert-success py-2"><?= htmlspecialchars($_GET['msg']) ?></div>
    <?php endif; ?>
    <?php if (!empty($_GET['err'])): ?>
      <div class="alert alert-danger py-2"><?= htmlspecialchars($_GET['err']) ?></div>
    <?php endif; ?>

    <!-- Formulario de login -->
    <form method="POST" action="login.php" novalidate>
      <div class="mb-3">
        <label class="form-label">Correo</label>
        <input type="email" name="correo" class="form-control" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Contraseña</label>
        <input type="password" name="password" class="form-control" required>
      </div>
      <button class="btn btn-primary w-100">Ingresar</button>
    </form>
    <p class="text-center mt-3">¿No tienes cuenta? <a href="registro.php">Regístrate</a></p>
  </div>

  <!-- Bootstrap JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
