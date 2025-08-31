<?php
/**
 * importar_csv.php
 *  - Carga masiva de equipos desde CSV
 *  - Solo admin/supervisor/admin_inventario (este último restringido a su provincia)
 *  - Plantilla disponible en assets/plantillas/plantilla_import.csv
 *
 * Formato CSV con encabezados:
 * descripcion,marbete,serie,categoria,estado,provincia,foto
 */

require_once "config.php";
require_once "includes/helpers.php";
if (!isset($_SESSION['usuario'])) { header("Location: index.php"); exit; }
$u = $_SESSION['usuario'];

$errores = []; $ok = ""; $resumen = [];

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_FILES['archivo']) && $_FILES['archivo']['error']===UPLOAD_ERR_OK){
  $tmp = $_FILES['archivo']['tmp_name'];
  $fh = fopen($tmp, 'r');
  if (!$fh){ $errores[]="No se pudo abrir el archivo."; }
  else{
    // Leer encabezado y normalizar a minúsculas
    $header = fgetcsv($fh);
    $map = array_map('strtolower', $header ?: []);
    $expected = ['descripcion','marbete','serie','categoria','estado','provincia','foto'];
    foreach($expected as $col){
      if (!in_array($col, $map)) { $errores[] = "Columna faltante: $col"; }
    }
    if (!$errores){
      // Mapa de provincias (nombre -> id)
      $prov_map = [];
      $rp = $conn->query("SELECT id, nombre FROM provincias");
      while($p=$rp->fetch_assoc()){ $prov_map[mb_strtolower($p['nombre'],'UTF-8')] = (int)$p['id']; }

      $rownum = 1;
      $insertados = 0; $fallidos = 0;

      // Leer filas
      while(($row = fgetcsv($fh)) !== false){
        $rownum++;
        $data = array_combine($map, $row);
        $descripcion = trim($data['descripcion'] ?? '');
        $marbete     = trim($data['marbete'] ?? '');
        $serie       = trim($data['serie'] ?? '');
        $categoria   = trim($data['categoria'] ?? '');
        $estado      = trim($data['estado'] ?? 'Operativo');
        $prov_nom    = trim($data['provincia'] ?? '');
        $foto        = trim($data['foto'] ?? '');

        if ($descripcion===''){ $fallidos++; $resumen[]="Línea $rownum: descripción vacía."; continue; }
        $provincia_id = null;
        if ($prov_nom!==''){
          $key = mb_strtolower($prov_nom,'UTF-8');
          $provincia_id = $prov_map[$key] ?? null;
          if ($provincia_id===null){ $resumen[]="Línea $rownum: provincia '$prov_nom' no encontrada. Se deja NULL."; }
        }

        // Permisos: admin/supervisor siempre; admin_inv solo su provincia si la define la fila
        if (es_admin_inv($u) && $u['provincia_id'] && $provincia_id && $provincia_id != $u['provincia_id']){
          $fallidos++; $resumen[]="Línea $rownum: provincia distinta a la del admin de inventario."; continue;
        }

        // Insertar equipo
        $sql = "INSERT INTO inventario (usuario_id, descripcion, marbete, serie, categoria, estado, provincia_id, foto)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $st = $conn->prepare($sql);
        $uid = (int)$u['id'];
        $foto_val = ($foto !== '') ? $foto : null;
        $st->bind_param("isssssis", $uid, $descripcion, $marbete, $serie, $categoria, $estado, $provincia_id, $foto_val);
        if ($st->execute()){
          $insertados++;
          audit_log($conn, $u['id'], 'crear', 'inventario', $conn->insert_id, null, ['descripcion'=>$descripcion,'marbete'=>$marbete]);
        } else {
          $fallidos++; $resumen[]="Línea $rownum: error al insertar (".$st->error.").";
        }
      }
      $ok = "Importación finalizada. Insertados: $insertados. Fallidos: $fallidos.";
      fclose($fh);
    }
  }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Importar CSV</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="container py-4">
  <div class="d-flex align-items-center justify-content-between mb-3">
    <h2>Importar equipos desde CSV</h2>
    <a class="btn btn-secondary" href="inventario.php">← Volver</a>
  </div>

  <?php if ($ok): ?><div class="alert alert-success"><?= htmlspecialchars($ok) ?></div><?php endif; ?>
  <?php if ($errores): ?><div class="alert alert-danger"><?php foreach($errores as $e) echo "<div>".htmlspecialchars($e)."</div>"; ?></div><?php endif; ?>

  <div class="card mb-4">
    <div class="card-body">
      <form method="POST" enctype="multipart/form-data">
        <div class="mb-3">
          <label class="form-label">Archivo CSV</label>
          <input type="file" name="archivo" class="form-control" accept=".csv" required>
          <div class="form-text">Usa el formato con encabezados: descripcion, marbete, serie, categoria, estado, provincia, foto</div>
        </div>
        <button class="btn btn-primary">Importar</button>
        <a class="btn btn-outline-secondary" href="assets/plantillas/plantilla_import.csv" download>Descargar plantilla</a>
      </form>
    </div>
  </div>

  <?php if ($resumen): ?>
    <div class="card">
      <div class="card-header">Resumen</div>
      <div class="card-body">
        <ul class="mb-0">
          <?php foreach($resumen as $r) echo "<li>".htmlspecialchars($r)."</li>"; ?>
        </ul>
      </div>
    </div>
  <?php endif; ?>

  <!-- Bootstrap JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
