<?php
/**
 * usuarios.php
 *  - Solo ADMIN (rol_id=2)
 *  - Listar, editar y eliminar usuarios
 *  - Todas las acciones quedan auditadas
 */
require_once "config.php";
require_once "includes/helpers.php";
if (!isset($_SESSION['usuario'])) { header("Location: index.php"); exit; }
$u = $_SESSION['usuario'];

// Restringir a ADMIN
if (!es_admin($u)) { header("Location: dashboard.php?err=No autorizado"); exit; }

$ok = ""; $errores = [];

// Utilidad para obtener un usuario por ID (para auditoría antes/después)
function get_user($conn, $id){
  $s=$conn->prepare("SELECT * FROM usuarios WHERE id=?"); $s->bind_param("i",$id); $s->execute();
  return $s->get_result()->fetch_assoc();
}

if ($_SERVER['REQUEST_METHOD']==='POST'){
  // Editar usuario
  if (($_POST['accion'] ?? '')==='editar_usuario'){
    $id = (int)$_POST['id'];
    if ($id === (int)$u['id']) { $errores[]="No puedes editarte a ti mismo aquí."; }
    $antes = get_user($conn,$id);
    if (!$antes) $errores[]="Usuario no encontrado.";
    $nombre = trim($_POST['nombre'] ?? '');
    $correo = trim($_POST['correo'] ?? '');
    $rol_id = (int)($_POST['rol_id'] ?? 1);
    $provincia_id = ($_POST['provincia_id'] !== '' ? (int)$_POST['provincia_id'] : null);
    if (!$errores){
      $sql = "UPDATE usuarios SET nombre=?, correo=?, rol_id=?, provincia_id=? WHERE id=?";
      $st = $conn->prepare($sql);
      // Nota: bind_param no admite NULL directo; usamos tipo 'i' y pasamos null permitiendo columna NULL
      if ($provincia_id===null){
        $null = null;
        $st->bind_param("ssisi",$nombre,$correo,$rol_id,$null,$id);
      } else {
        $st->bind_param("ssisi",$nombre,$correo,$rol_id,$provincia_id,$id);
      }
      if ($st->execute()){
        $desp = get_user($conn,$id);
        audit_log($conn, $u['id'], 'editar', 'usuarios', $id, $antes, $desp);
        $ok = "Usuario actualizado.";
      } else $errores[]="Error al actualizar: ".$st->error;
    }
  }

  // Eliminar usuario
  if (($_POST['accion'] ?? '')==='eliminar_usuario'){
    $id = (int)$_POST['id'];
    if ($id === (int)$u['id']) { $errores[]="No puedes eliminarte a ti mismo."; }
    $antes = get_user($conn,$id);
    if (!$antes) $errores[]="Usuario no encontrado.";
    if (!$errores){
      $st = $conn->prepare("DELETE FROM usuarios WHERE id=?");
      $st->bind_param("i",$id);
      if ($st->execute()){
        audit_log($conn, $u['id'], 'eliminar', 'usuarios', $id, $antes, null);
        $ok = "Usuario eliminado.";
      } else $errores[]="No se pudo eliminar.";
    }
  }
}

// Datos para la tabla
$users = $conn->query("SELECT u.*, r.nombre AS rol, p.nombre AS provincia FROM usuarios u 
LEFT JOIN roles r ON r.id=u.rol_id
LEFT JOIN provincias p ON p.id=u.provincia_id
ORDER BY u.created_at DESC");
$roles = $conn->query("SELECT id, nombre FROM roles ORDER BY id");
$provs = $conn->query("SELECT id, nombre FROM provincias ORDER BY nombre");
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Usuarios</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  
  <!-- Estilo personalizado directamente en el HTML -->
  <style>
    /* Fondo de la página con imagen */
    body {
      background: url('assets/img/fondo-usuarios.jpg') no-repeat center center/cover; /* Fondo con imagen */
      background-color: #f2f2f2; /* Fondo color por defecto si no se encuentra la imagen */
      color: #fff; /* Color de texto blanco */
      font-family: Arial, sans-serif; /* Fuente predeterminada */
      height: 100vh; /* Asegura que el fondo cubra toda la pantalla */
      margin: 0; /* Elimina márgenes para evitar desplazamientos */
    }

    /* Estilo del contenedor para mantener el contenido centrado */
    .container {
      background-color: rgba(255, 255, 255, 0.85);  /* Fondo semi-transparente */
      border-radius: 15px;  /* Bordes redondeados */
      box-shadow: 0px 0px 15px rgba(0, 0, 0, 0.1);  /* Sombra para resaltar el contenedor */
      padding: 30px;
      width: 100%;
      max-width: 800px;  /* Ancho máximo */
      margin: 0 auto;  /* Centrado horizontal */
    }
  </style>
</head>

<body>
  <div class="container py-4">
    <div class="d-flex align-items-center justify-content-between mb-3">
      <h2>Usuarios</h2>
      <a class="btn btn-secondary" href="dashboard.php">← Volver</a>
    </div>

    <!-- Mensajes de éxito y error -->
    <?php if ($ok): ?><div class="alert alert-success"><?= htmlspecialchars($ok) ?></div><?php endif; ?>
    <?php if ($errores): ?><div class="alert alert-danger"><?php foreach($errores as $e) echo "<div>".htmlspecialchars($e)."</div>"; ?></div><?php endif; ?>

    <table class="table table-bordered align-middle">
      <thead><tr><th>ID</th><th>Nombre</th><th>Correo</th><th>Rol</th><th>Provincia</th><th>Acciones</th></tr></thead>
      <tbody>
        <?php while($row=$users->fetch_assoc()): ?>
        <tr>
          <td><?= (int)$row['id'] ?></td>
          <td><?= htmlspecialchars($row['nombre']) ?></td>
          <td><?= htmlspecialchars($row['correo']) ?></td>
          <td><?= htmlspecialchars($row['rol']) ?></td>
          <td><?= htmlspecialchars($row['provincia'] ?? '') ?></td>
          <td>
            <!-- Botón editar abre modal con formulario -->
            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalEdit<?= (int)$row['id'] ?>">Editar</button>
            <!-- Form eliminar con confirmación -->
            <form method="POST" class="d-inline" onsubmit="return confirm('¿Eliminar usuario?');">
              <input type="hidden" name="accion" value="eliminar_usuario">
              <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
              <button class="btn btn-sm btn-danger">Eliminar</button>
            </form>
          </td>
        </tr>
       <!-- Modal de edición de usuario -->
<div class="modal fade" id="modalEdit<?= (int)$row['id'] ?>" tabindex="-1" aria-labelledby="modalEditLabel<?= (int)$row['id'] ?>" aria-hidden="true">
  <div class="modal-dialog">
    <form class="modal-content" method="POST">
      <div class="modal-header">
        <h5 class="modal-title" id="modalEditLabel<?= (int)$row['id'] ?>">Editar usuario #<?= (int)$row['id'] ?></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="accion" value="editar_usuario">
        <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">

        <div class="mb-2">
          <label class="form-label">Nombre</label>
          <input name="nombre" class="form-control" value="<?= htmlspecialchars($row['nombre']) ?>" required>
        </div>

        <div class="mb-2">
          <label class="form-label">Correo</label>
          <input type="email" name="correo" class="form-control" value="<?= htmlspecialchars($row['correo']) ?>" required>
        </div>

        <div class="mb-2">
          <label class="form-label">Rol</label>
          <select name="rol_id" class="form-select">
            <?php
            $roles->data_seek(0);
            while($r=$roles->fetch_assoc()){
              $sel = ($r['id']==$row['rol_id']) ? "selected" : "";
              echo "<option value='{$r['id']}' $sel>".htmlspecialchars($r['nombre'])."</option>";
            }
            ?>
          </select>
        </div>

        <div class="mb-2">
          <label class="form-label">Provincia</label>
          <select name="provincia_id" class="form-select">
            <option value="">(sin asignar)</option>
            <?php
            $provs->data_seek(0);
            while($p=$provs->fetch_assoc()){
              $sel = ($p['id']==$row['provincia_id']) ? "selected" : "";
              echo "<option value='{$p['id']}' $sel>".htmlspecialchars($p['nombre'])."</option>";
            }
            ?>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
        <button type="submit" class="btn btn-primary">Guardar cambios</button>
      </div>
    </form>
  </div>
</div>

        <?php endwhile; ?>
      </tbody>
    </table>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  </div>
</body>
</html>
