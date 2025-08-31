<?php
/**
 * inventario.php
 *  - Crear equipos (con foto)
 *  - Reportar daño (usuario)
 *  - Solicitar baja (usuario)
 *  - Aprobar/Rechazar bajas (admin/supervisor/admin_inv)
 *  - Editar/Eliminar equipos (admin/supervisor/admin_inv)
 *  - Exportar (Excel/CSV/PDF/Imprimir) con DataTables
 *  - Importar CSV (botón a importar_csv.php)
 */
require_once "config.php";
require_once "includes/helpers.php";
if (!isset($_SESSION['usuario'])) { header("Location: index.php"); exit; }
$u = $_SESSION['usuario'];

// Para mensajes en la UI
$errores = []; 
$ok = "";

// Utilidad: obtener equipo por ID (para auditoría)
function inv_by_id(mysqli $conn, $id){
  $st = $conn->prepare("SELECT * FROM inventario WHERE id=?");
  $st->bind_param("i",$id); $st->execute();
  return $st->get_result()->fetch_assoc() ?: null;
}

// Quien puede editar/eliminar: admin, supervisor, admin_inv de su provincia
function puede_editar_equipo($u, $equipo){
  if (puede_ver_todo($u)) return true;
  if (es_admin_inv($u) && !empty($u['provincia_id']) && (int)$u['provincia_id'] === (int)($equipo['provincia_id'] ?? 0)) return true;
  return false;
}

/* ================== ACCIONES ================== */

/* Crear equipo */
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST['accion'] ?? '') === 'crear') {
  $descripcion = trim($_POST['descripcion'] ?? '');
  $marbete     = trim($_POST['marbete'] ?? '');
  $serie       = trim($_POST['serie'] ?? '');
  $categoria   = trim($_POST['categoria'] ?? '');
  $estado      = trim($_POST['estado'] ?? 'Operativo');
  $prov_id     = (int)($_POST['provincia_id'] ?? 0);

  if ($descripcion === '') $errores[] = "La descripción es obligatoria.";

  // Subida de foto (opcional)
  $ruta_foto = null;
  if (!empty($_FILES['foto']['name'])) {
    $dir = __DIR__ . "/uploads/"; if (!is_dir($dir)) { @mkdir($dir, 0775, true); }
    $ext_permitidas = ['jpg','jpeg','png','gif','webp'];
    $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $ext_permitidas)) {
      $errores[] = "Formato de imagen no permitido.";
    } else {
      $nombre_unico = "eq_" . time() . "_" . bin2hex(random_bytes(4)) . "." . $ext;
      if (move_uploaded_file($_FILES['foto']['tmp_name'], $dir.$nombre_unico)) {
        $ruta_foto = "uploads/" . $nombre_unico; // Ruta relativa que guardamos en BD
      } else {
        $errores[] = "No se pudo subir la imagen.";
      }
    }
  }

  // Restringir creación fuera de su provincia al admin_inventario
  if (!$errores) {
    if (es_admin_inv($u) && !empty($u['provincia_id']) && $prov_id && $prov_id != $u['provincia_id']) {
      $errores[] = "No puedes registrar equipos en otra provincia.";
    } else {
      $sql = "INSERT INTO inventario (usuario_id, descripcion, marbete, serie, categoria, estado, provincia_id, foto)
              VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
      $stmt = $conn->prepare($sql);
      $uid = (int)$u['id'];
      $stmt->bind_param("isssssis", $uid, $descripcion, $marbete, $serie, $categoria, $estado, $prov_id, $ruta_foto);
      if ($stmt->execute()) {
        audit_log($conn, $u['id'], 'crear', 'inventario', $conn->insert_id, null,
          ['usuario_id'=>$uid,'descripcion'=>$descripcion,'marbete'=>$marbete,'serie'=>$serie,'categoria'=>$categoria,'estado'=>$estado,'provincia_id'=>$prov_id,'foto'=>$ruta_foto]);
        $ok = "Equipo creado correctamente.";
      } else {
        $errores[] = "Error al guardar: " . $stmt->error;
      }
    }
  }
}

/* Reportar daño (usuario) */
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['accion'] ?? '')==='reportar_dano') {
  $inv_id = (int)$_POST['inventario_id'];
  $motivo = trim($_POST['motivo'] ?? '');
  if (!$inv_id || $motivo==='') $errores[] = "Faltan datos para el reporte.";
  // Validar titularidad del equipo
  $owner = $conn->prepare("SELECT usuario_id FROM inventario WHERE id=?");
  $owner->bind_param("i",$inv_id); $owner->execute();
  $ow = $owner->get_result()->fetch_assoc();
  if (!$ow || $ow['usuario_id']!=$u['id']) $errores[] = "Solo el titular puede reportar daño.";
  // Evidencia opcional (imagen)
  $ruta = null;
  if (!empty($_FILES['evidencia']['name'])) {
    $dir = __DIR__ . "/uploads/"; if (!is_dir($dir)) @mkdir($dir,0775,true);
    $exts = ['jpg','jpeg','png','gif','webp'];
    $ext = strtolower(pathinfo($_FILES['evidencia']['name'], PATHINFO_EXTENSION));
    if (in_array($ext,$exts)){
      $fn = "evi_".time()."_".bin2hex(random_bytes(3)).".$ext";
      if (move_uploaded_file($_FILES['evidencia']['tmp_name'], $dir.$fn)) $ruta = "uploads/$fn";
    }
  }
  if (!$errores){
    $ins = $conn->prepare("INSERT INTO reportes_dano (inventario_id, usuario_id, motivo, evidencia_foto) VALUES (?,?,?,?)");
    $ins->bind_param("iiss",$inv_id,$u['id'],$motivo,$ruta);
    if ($ins->execute()){
      audit_log($conn, $u['id'], 'crear', 'reportes_dano', $conn->insert_id, null,
        ['inventario_id'=>$inv_id,'motivo'=>$motivo,'evidencia_foto'=>$ruta]);
      $ok = "Reporte de daño enviado.";
    } else $errores[] = "No se pudo enviar el reporte.";
  }
}

/* Solicitar baja (usuario) */
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['accion'] ?? '')==='solicitar_baja') {
  $inv_id = (int)$_POST['inventario_id'];
  $motivo = trim($_POST['motivo'] ?? '');
  if (!$inv_id || $motivo==='') $errores[] = "Faltan datos para la baja.";
  // Validar titularidad
  $q = $conn->prepare("SELECT usuario_id FROM inventario WHERE id=?");
  $q->bind_param("i",$inv_id); $q->execute();
  $ow = $q->get_result()->fetch_assoc();
  if (!$ow || $ow['usuario_id']!=$u['id']) $errores[] = "Solo el titular puede solicitar la baja.";
  if (!$errores){
    $ins = $conn->prepare("INSERT INTO bajas (inventario_id, solicitada_por, motivo) VALUES (?,?,?)");
    $ins->bind_param("iis",$inv_id,$u['id'],$motivo);
    if ($ins->execute()){
      audit_log($conn, $u['id'], 'crear', 'bajas', $conn->insert_id, null,
        ['inventario_id'=>$inv_id,'motivo'=>$motivo,'estado'=>'pendiente']);
      $ok = "Baja solicitada y enviada a aprobación.";
    } else $errores[] = "No se pudo registrar la baja.";
  }
}

/* Aprobar/Rechazar baja (admin, supervisor, admin_inv por provincia) */
if ($_SERVER['REQUEST_METHOD']==='POST' && in_array(($_POST['accion'] ?? ''), ['aprobar_baja','rechazar_baja'])) {
  $baja_id = (int)$_POST['baja_id'];
  $accion  = $_POST['accion'];
  // Buscar baja + equipo (para validar provincia)
  $b = $conn->prepare("SELECT b.id, b.inventario_id, b.estado, i.provincia_id FROM bajas b JOIN inventario i ON i.id=b.inventario_id WHERE b.id=?");
  $b->bind_param("i",$baja_id); $b->execute(); $B = $b->get_result()->fetch_assoc();
  if (!$B) $errores[] = "Baja no encontrada.";
  $permitido = false;
  if (puede_ver_todo($u)) $permitido = true;
  elseif (es_admin_inv($u) && $u['provincia_id'] && $u['provincia_id']==$B['provincia_id']) $permitido = true;
  if (!$permitido) $errores[] = "No autorizado.";
  if (!$errores){
    $nuevo_estado = ($accion==='aprobar_baja') ? 'aprobada' : 'rechazada';
    $antes = $B;
    $upd = $conn->prepare("UPDATE bajas SET estado=?, resuelta_por=?, resuelta_en=NOW() WHERE id=?");
    $upd->bind_param("sii",$nuevo_estado,$u['id'],$baja_id);
    if ($upd->execute()){
      // Si se aprueba la baja, marcar equipo como "Dado de baja"
      if ($nuevo_estado==='aprobada'){
        $inv_old = inv_by_id($conn, $B['inventario_id']);
        $qi = $conn->prepare("UPDATE inventario SET estado='Dado de baja', baja_id=?, fecha_baja=NOW() WHERE id=?");
        $qi->bind_param("ii",$baja_id,$B['inventario_id']);
        $qi->execute();
        $inv_new = inv_by_id($conn, $B['inventario_id']);
        audit_log($conn, $u['id'], 'editar', 'inventario', $B['inventario_id'], $inv_old, $inv_new);
      }
      audit_log($conn, $u['id'], ($accion==='aprobar_baja'?'aprobar':'rechazar'), 'bajas', $baja_id, $antes,
        ['estado'=>$nuevo_estado,'resuelta_por'=>$u['id']]);
      $ok = "Baja $nuevo_estado.";
    } else $errores[] = "No se pudo actualizar la baja.";
  }
}

/* Editar equipo (admin, supervisor, admin_inv por provincia) */
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['accion'] ?? '')==='editar_equipo') {
  $id = (int)$_POST['id'];
  $old = inv_by_id($conn,$id);
  if (!$old) $errores[]="Equipo no encontrado.";
  if (!$errores && !puede_editar_equipo($u,$old)) $errores[]="No autorizado.";

  $descripcion = trim($_POST['descripcion'] ?? '');
  $marbete = trim($_POST['marbete'] ?? '');
  $serie = trim($_POST['serie'] ?? '');
  $categoria = trim($_POST['categoria'] ?? '');
  $estado = trim($_POST['estado'] ?? 'Operativo');
  $provincia_id = (int)($_POST['provincia_id'] ?? 0);
  $ruta_foto = $old['foto'];

  // Nueva foto (opcional)
  if (!empty($_FILES['foto']['name'])){
    $dir = __DIR__ . "/uploads/"; if(!is_dir($dir)) @mkdir($dir,0775,true);
    $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
    if (in_array($ext, ['jpg','jpeg','png','gif','webp'])){
      $fn = "eq_".time()."_".bin2hex(random_bytes(4)).".$ext";
      if (move_uploaded_file($_FILES['foto']['tmp_name'], $dir.$fn)) $ruta_foto = "uploads/$fn";
    }
  }

  if (!$errores){
    $st = $conn->prepare("UPDATE inventario SET descripcion=?, marbete=?, serie=?, categoria=?, estado=?, provincia_id=?, foto=? WHERE id=?");
    $st->bind_param("ssssisis",$descripcion,$marbete,$serie,$categoria,$estado,$provincia_id,$ruta_foto,$id);
    if ($st->execute()){
      $new = inv_by_id($conn,$id);
      audit_log($conn, $u['id'], 'editar', 'inventario', $id, $old, $new);
      $ok = "Equipo actualizado.";
    } else $errores[] = "No se pudo actualizar.";
  }
}

/* Eliminar equipo (admin, supervisor, admin_inv por provincia) */
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['accion'] ?? '')==='eliminar_equipo') {
  $id = (int)$_POST['id'];
  $old = inv_by_id($conn,$id);
  if (!$old) $errores[]="Equipo no encontrado.";
  if (!$errores && !puede_editar_equipo($u,$old)) $errores[]="No autorizado.";
  if (!$errores){
    $del = $conn->prepare("DELETE FROM inventario WHERE id=?");
    $del->bind_param("i",$id);
    if ($del->execute()){
      audit_log($conn, $u['id'], 'eliminar', 'inventario', $id, $old, null);
      $ok = "Equipo eliminado.";
    } else $errores[] = "No se pudo eliminar.";
  }
}

/* ================== LISTADO ================== */
$where = "1=1";
$params = []; $bind = "";

// Filtro por rol
if (puede_ver_todo($u)) {
  // Admin / Supervisor: ven todo
} elseif (puede_ver_por_provincia($u)) {
  $where .= " AND i.provincia_id = ?";
  $params[] = (int)$u['provincia_id'];
  $bind    .= "i";
} else {
  // Usuario normal: ve sus equipos
  $where .= " AND i.usuario_id = ?";
  $params[] = (int)$u['id'];
  $bind    .= "i";
}

// Consulta con uniones a provincia y nombre de usuario
$sql_list = "SELECT i.*, p.nombre AS provincia_nombre, u.nombre AS usuario_nombre
             FROM inventario i
             LEFT JOIN provincias p ON p.id = i.provincia_id
             LEFT JOIN usuarios u ON u.id = i.usuario_id
             WHERE $where
             ORDER BY i.created_at DESC";
$stmt_list = $conn->prepare($sql_list);
if ($bind) { $stmt_list->bind_param($bind, ...$params); }
$stmt_list->execute();
$res_list = $stmt_list->get_result();

?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
  <title>Inventario</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
 
 <meta name="theme-color" content="#ffffff">

  <!-- Bootstrap + DataTables CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
  <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css">

  <!-- Estilos internos para fondo -->
  <style>
  /* Fondo de la página con imagen */
  body {
    background: url('assets/img/fondo-inventario.jpg') no-repeat center center/cover; /* Fondo con imagen */
    background-color: #f2f2f2; /* Fondo color por defecto si no se encuentra la imagen */
    color: #000; /* Color de texto negro para que contraste con el fondo */
    font-family: Arial, sans-serif; /* Fuente predeterminada */
    height: 100%; /* Asegura que el fondo cubra toda la página */
    margin: 0; /* Elimina márgenes para evitar desplazamientos */
    padding: 0; /* Elimina el padding por defecto del body */
  }
</style>

  </head>
<body>
<div class="container py-4">
  <div class="d-flex align-items-center justify-content-between mb-3 gap-2">
    <h2 class="mb-0">Inventario de Equipos</h2>
    <div class="d-flex gap-2">
      <!-- Botón de importación CSV visible según rol -->
      <?php if (es_admin($u) || es_supervisor($u) || es_admin_inv($u)): ?>
        <a class="btn btn-outline-primary" href="importar_csv.php">Importar CSV</a>
      <?php endif; ?>
      <a class="btn btn-secondary" href="dashboard.php">← Volver</a>
    </div>
  </div>

  <?php if ($ok): ?><div class="alert alert-success"><?= htmlspecialchars($ok) ?></div><?php endif; ?>
  <?php if ($errores): ?><div class="alert alert-danger"><?php foreach($errores as $e) echo "<div>".htmlspecialchars($e)."</div>"; ?></div><?php endif; ?>

  <!-- Panel de bajas pendientes (solo para roles con aprobación) -->
  <?php if (es_admin($u) || es_supervisor($u) || es_admin_inv($u)): ?>
  <div class="card mb-4">
    <div class="card-header">Bajas pendientes</div>
    <div class="card-body">
      <table class="table table-sm">
        <thead><tr><th>ID</th><th>Equipo</th><th>Motivo</th><th>Estado</th><th>Acciones</th></tr></thead>
        <tbody>
          <?php
          $sqlb = "SELECT b.*, i.descripcion, i.provincia_id FROM bajas b JOIN inventario i ON i.id=b.inventario_id WHERE b.estado='pendiente'";
          if (es_admin_inv($u) && $u['provincia_id']) $sqlb .= " AND i.provincia_id=".(int)$u['provincia_id'];
          $rb = $conn->query($sqlb);
          while($b = $rb->fetch_assoc()):
          ?>
          <tr>
            <td><?= (int)$b['id'] ?></td>
            <td><?= htmlspecialchars($b['descripcion']) ?></td>
            <td><?= nl2br(htmlspecialchars($b['motivo'])) ?></td>
            <td><span class="badge bg-warning">pendiente</span></td>
            <td>
              <!-- Aprobar / Rechazar -->
              <form method="POST" class="d-inline">
                <input type="hidden" name="accion" value="aprobar_baja">
                <input type="hidden" name="baja_id" value="<?= (int)$b['id'] ?>">
                <button class="btn btn-sm btn-success">Aprobar</button>
              </form>
              <form method="POST" class="d-inline">
                <input type="hidden" name="accion" value="rechazar_baja">
                <input type="hidden" name="baja_id" value="<?= (int)$b['id'] ?>">
                <button class="btn btn-sm btn-outline-danger">Rechazar</button>
              </form>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endif; ?>

  <!-- Formulario de alta de equipo -->
  <div class="card mb-4">
    <div class="card-header">➕ Agregar equipo</div>
    <div class="card-body">
      <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="accion" value="crear">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Descripción *</label>
            <input type="text" name="descripcion" class="form-control" required>
          </div>
          <div class="col-md-3">
            <label class="form-label">Serie</label>
            <input type="text" name="serie" class="form-control">
          </div>
          <div class="col-md-3">
            <label class="form-label">N° marbete</label>
            <input type="text" name="marbete" class="form-control" placeholder="ACT-001...">
          </div>
          <div class="col-md-3">
            <label class="form-label">Categoría</label>
            <select name="categoria" class="form-select">
              <option>laptop</option><option>impresora</option><option>teclado</option><option>monitor</option><option>cpu</option><option>escritorio</option><option>proyector</option><option>tablet</option><option>celular</option><option>teléfono</option><option>wifi</option><option>switchet</option><option>auto</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Estado</label>
            <select name="estado" class="form-select">
              <option>Operativo</option>
              <option>En reparación</option>
              <option>Dado de baja</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Provincia</label>
            <select name="provincia_id" class="form-select">
              <option value="">(sin asignar)</option>
              <?php
              $rp = $conn->query("SELECT id, nombre FROM provincias ORDER BY nombre");
              while ($p = $rp->fetch_assoc()) {
                echo "<option value='{$p['id']}'>".htmlspecialchars($p['nombre'])."</option>";
              }
              ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Foto (JPG/PNG/GIF/WEBP)</label>
            <input type="file" name="foto" accept=".jpg,.jpeg,.png,.gif,.webp" class="form-control">
          </div>
        </div>
        <div class="mt-3 d-flex gap-2">
          <button class="btn btn-primary">Guardar</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Tabla de equipos -->
  <div class="card">
    <div class="card-body">
      <table id="tabla" class="table table-striped table-bordered w-100">
        <thead>
          <tr>
            <th>ID</th>
            <th>Descripción</th>
            <th>Serie</th>
            <th>Marbete</th>
            <th>Categoría</th>
            <th>Estado</th>
            <th>Provincia</th>
            <?php if (puede_ver_todo($u)): ?><th>Usuario</th><?php endif; ?>
            <th>Foto</th>
            <th>Fecha</th>
            <th>Acciones</th>
          </tr>
        </thead>
        <tbody>
          <?php while ($row = $res_list->fetch_assoc()): ?>
          <tr>
            <td><?= (int)$row['id'] ?></td>
            <td><?= htmlspecialchars($row['descripcion']) ?></td>
            <td><?= htmlspecialchars($row['serie']) ?></td>
            <td><?= htmlspecialchars($row['marbete'] ?? '') ?></td>
            <td><?= htmlspecialchars($row['categoria']) ?></td>
            <td><?= htmlspecialchars($row['estado']) ?></td>
            <td><?= htmlspecialchars($row['provincia_nombre'] ?? '') ?></td>
            <?php if (puede_ver_todo($u)): ?>
              <td><?= htmlspecialchars($row['usuario_nombre'] ?? '') ?></td>
            <?php endif; ?>
            <td>
              <?php if (!empty($row['foto'])): ?>
                <img src="<?= htmlspecialchars($row['foto']) ?>" alt="foto" style="width:60px;height:60px;object-fit:cover;border-radius:6px;">
              <?php endif; ?>
            </td>
            <td><?= htmlspecialchars($row['created_at']) ?></td>
            <td>
              <?php if (es_usuario($u) && (int)$row['usuario_id']===(int)$u['id']): ?>
                <!-- Usuario: reportar daño y solicitar baja -->
                <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#modalDanio"
                        data-id="<?= (int)$row['id'] ?>">Reportar daño</button>
                <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalBaja"
                        data-id="<?= (int)$row['id'] ?>">Solicitar baja</button>
              <?php endif; ?>

              <?php if (es_admin($u) || es_supervisor($u) || (es_admin_inv($u) && ($u['provincia_id']==$row['provincia_id']))): ?>
                <!-- Editar (con pre-carga por data-*) -->
                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalEditar"
                        data-id="<?= (int)$row['id'] ?>"
                        data-descripcion="<?= htmlspecialchars($row['descripcion']) ?>"
                        data-marbete="<?= htmlspecialchars($row['marbete'] ?? '') ?>"
                        data-serie="<?= htmlspecialchars($row['serie']) ?>"
                        data-categoria="<?= htmlspecialchars($row['categoria']) ?>"
                        data-estado="<?= htmlspecialchars($row['estado']) ?>"
                        data-provincia="<?= (int)($row['provincia_id'] ?? 0) ?>"
                        >Editar</button>
                <!-- Eliminar -->
                <form method="POST" class="d-inline" onsubmit="return confirm('¿Eliminar equipo?');">
                  <input type="hidden" name="accion" value="eliminar_equipo">
                  <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                  <button class="btn btn-sm btn-danger">Eliminar</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Modales: Daño, Baja, Editar -->
<div class="modal fade" id="modalDanio" tabindex="-1">
  <div class="modal-dialog">
    <form class="modal-content" method="POST" enctype="multipart/form-data">
      <div class="modal-header"><h5 class="modal-title">Reportar daño</h5>
        <button class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <input type="hidden" name="accion" value="reportar_dano">
        <input type="hidden" name="inventario_id" id="danio_inv_id">
        <div class="mb-3">
          <label class="form-label">Motivo</label>
          <textarea name="motivo" class="form-control" required></textarea>
        </div>
        <div class="mb-3">
          <label class="form-label">Evidencia (opcional)</label>
          <input type="file" name="evidencia" accept=".jpg,.jpeg,.png,.gif,.webp" class="form-control">
        </div>
      </div>
      <div class="modal-footer"><button class="btn btn-primary">Enviar</button></div>
    </form>
  </div>
</div>

<div class="modal fade" id="modalBaja" tabindex="-1">
  <div class="modal-dialog">
    <form class="modal-content" method="POST">
      <div class="modal-header"><h5 class="modal-title">Solicitar baja</h5>
        <button class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <input type="hidden" name="accion" value="solicitar_baja">
        <input type="hidden" name="inventario_id" id="baja_inv_id">
        <div class="mb-3">
          <label class="form-label">Motivo</label>
          <textarea name="motivo" class="form-control" required></textarea>
        </div>
      </div>
      <div class="modal-footer"><button class="btn btn-danger">Solicitar</button></div>
    </form>
  </div>
</div>

<div class="modal fade" id="modalEditar" tabindex="-1">
  <div class="modal-dialog">
    <form class="modal-content" method="POST" enctype="multipart/form-data">
      <div class="modal-header"><h5 class="modal-title">Editar equipo</h5>
        <button class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <input type="hidden" name="accion" value="editar_equipo">
        <input type="hidden" name="id" id="edit_id">
        <div class="mb-2"><label class="form-label">Descripción</label>
          <input name="descripcion" id="edit_descripcion" class="form-control" required></div>
        <div class="mb-2"><label class="form-label">N° marbete</label>
          <input name="marbete" id="edit_marbete" class="form-control"></div>
        <div class="mb-2"><label class="form-label">Serie</label>
          <input name="serie" id="edit_serie" class="form-control"></div>
        <div class="mb-2"><label class="form-label">Categoría</label>
          <select name="categoria" id="edit_categoria" class="form-select">
            <option>laptop</option><option>impresora</option><option>teclado</option><option>monitor</option><option>cpu</option><option>escritorio</option><option>proyector</option><option>tablet</option><option>celular</option><option>teléfono</option><option>wifi</option><option>switchet</option><option>auto</option>
          </select></div>
        <div class="mb-2"><label class="form-label">Estado</label>
          <select name="estado" id="edit_estado" class="form-select">
            <option>Operativo</option><option>En reparación</option><option>Dado de baja</option>
          </select></div>
        <div class="mb-2"><label class="form-label">Provincia</label>
          <select name="provincia_id" id="edit_provincia" class="form-select">
            <?php
            $rp = $conn->query("SELECT id,nombre FROM provincias ORDER BY nombre");
            while($p = $rp->fetch_assoc()){
              echo "<option value='{$p['id']}'>".htmlspecialchars($p['nombre'])."</option>";
            } ?>
          </select></div>
        <div class="mb-2"><label class="form-label">Nueva foto (opcional)</label>
          <input type="file" name="foto" accept=".jpg,.jpeg,.png,.gif,.webp" class="form-control"></div>
      </div>
      <div class="modal-footer"><button class="btn btn-primary">Guardar cambios</button></div>
    </form>
  </div>
</div>

<!-- JS: jQuery + DataTables + Buttons + Bootstrap -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.bootstrap5.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// DataTables con botones de exportación
$(function(){
  $('#tabla').DataTable({
    responsive: true,
    pageLength: 10,
    dom: 'Bfrtip',
    buttons: [
      { extend: 'excel', text: '📊 Excel', title: 'inventario' },
      { extend: 'csv',   text: '📄 CSV',   title: 'inventario' },
      { extend: 'pdf',   text: '📕 PDF',   title: 'inventario' },
      { extend: 'print', text: '🖨 Imprimir' }
    ],
    language: { url: 'https://cdn.datatables.net/plug-ins/1.13.8/i18n/es-ES.json' }
  });
});

// Pasar ID y datos a modales con data-* para pre-cargar edición
document.addEventListener('show.bs.modal', function (ev) {
  const btn = ev.relatedTarget;
  if (!btn) return;
  const id = btn.getAttribute('data-id');
  if (ev.target.id === 'modalDanio') document.getElementById('danio_inv_id').value = id;
  if (ev.target.id === 'modalBaja')  document.getElementById('baja_inv_id').value  = id;
  if (ev.target.id === 'modalEditar') {
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_descripcion').value = btn.getAttribute('data-descripcion') || '';
    document.getElementById('edit_marbete').value     = btn.getAttribute('data-marbete') || '';
    document.getElementById('edit_serie').value       = btn.getAttribute('data-serie') || '';
    document.getElementById('edit_categoria').value   = btn.getAttribute('data-categoria') || 'laptop';
    document.getElementById('edit_estado').value      = btn.getAttribute('data-estado') || 'Operativo';
    const prov = btn.getAttribute('data-provincia') || '';
    if (prov) document.getElementById('edit_provincia').value = prov;
  }
});
</script>
</body>
</html>
