<?php
/**
 * dashboard.php
 *  - Vista principal post-login
 *  - Sidebar izquierda y usuario arriba a la derecha
 */
require_once "config.php";
require_once "includes/helpers.php";
if (!isset($_SESSION['usuario'])) { header("Location: index.php"); exit; }
$usuario = $_SESSION['usuario'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Dashboard - Inventario</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="d-flex">
  <!-- Sidebar (menú lateral) -->
  <aside class="sidebar bg-dark text-white p-3">
    <h4 class="text-center mb-4">Inventario</h4>
    <ul class="nav flex-column gap-1">
      <li class="nav-item"><a href="dashboard.php" class="nav-link text-white">📊 Panel</a></li>
      <li class="nav-item"><a href="inventario.php" class="nav-link text-white">🗂️ Equipos</a></li>
      <?php if (!bloquear_modulo_usuarios($usuario)): ?>
        <li class="nav-item"><a href="usuarios.php" class="nav-link text-white">🛅 Usuarios</a></li>
      <?php endif; ?>
    </ul>
  </aside>

  <!-- Contenido principal -->
  <main class="flex-grow-1">
    <!-- Barra superior con usuario -->
    <nav class="navbar navbar-light bg-light px-3 shadow-sm">
      <span class="navbar-text">Bienvenido, <b><?= htmlspecialchars($usuario['nombre']) ?></b></span>
      <div class="dropdown ms-auto">
        <button class="btn btn-outline-primary dropdown-toggle" type="button" data-bs-toggle="dropdown">
          <?= htmlspecialchars($usuario['correo']) ?>
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
          <li><span class="dropdown-item-text">Rol: <b><?= htmlspecialchars($usuario['rol']) ?></b></span></li>
          <li><a class="dropdown-item text-danger" href="logout.php">Cerrar sesión</a></li>
        </ul>
      </div>
    </nav>

    <!-- Fondo de dashboard personalizable -->
    <section class="p-4"
             style="background: url('assets/img/fondo-dashboard.jpg') center/cover no-repeat; min-height: calc(100vh - 56px);">
      <div class="bg-white rounded-3 shadow p-4">
        <h2 class="mb-3">Panel Principal</h2>
        <p class="mb-0">Gestiona tu inventario, exporta reportes y administra tus equipos.</p>
      </div>

      <!-- Carrusel de imágenes -->
      <div id="carouselExampleCaptions" class="carousel slide mt-4" data-bs-ride="carousel">
        <div class="carousel-indicators">
          <button type="button" data-bs-target="#carouselExampleCaptions" data-bs-slide-to="0" class="active" aria-current="true" aria-label="Slide 1"></button>
          <button type="button" data-bs-target="#carouselExampleCaptions" data-bs-slide-to="1" aria-label="Slide 2"></button>
          <button type="button" data-bs-target="#carouselExampleCaptions" data-bs-slide-to="2" aria-label="Slide 3"></button>
        </div>
        <div class="carousel-inner">
          <div class="carousel-item active">
            <img src="assets/img/fondo-carrucel1.jpg" class="d-block w-100" alt="...">
            <div class="carousel-caption d-none d-md-block">
              <h5>Imagen 1</h5>
              
            </div>
          </div>
          <div class="carousel-item">
            <img src="assets/img/fondo-carrucel2.jpg" class="d-block w-100" alt="...">
            <div class="carousel-caption d-none d-md-block">
              <h5>Imagen 2</h5>
              
            </div>
          </div>
          <div class="carousel-item">
            <img src="assets/img/imagen3.jpg" class="d-block w-100" alt="...">
            <div class="carousel-caption d-none d-md-block">
              <h5>Imagen 3</h5>
              
            </div>
          </div>
        </div>
        <button class="carousel-control-prev" type="button" data-bs-target="#carouselExampleCaptions" data-bs-slide="prev">
          <span class="carousel-control-prev-icon" aria-hidden="true"></span>
          <span class="visually-hidden">Previous</span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#carouselExampleCaptions" data-bs-slide="next">
          <span class="carousel-control-next-icon" aria-hidden="true"></span>
          <span class="visually-hidden">Next</span>
        </button>
      </div>
    </section>
  </main>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
