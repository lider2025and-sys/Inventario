<?php
/**
 * includes/helpers.php
 *  - Funciones de ayuda para roles, permisos y auditoría
 */

// ---- Helpers de rol ----
function rol_id($u){ return (int)($u['rol_id'] ?? 0); }             // Devuelve el ID de rol
function es_admin($u){ return rol_id($u) === 2; }                   // Rol 2 = admin
function es_admin_inv($u){ return rol_id($u) === 3; }               // Rol 3 = admin_inventario
function es_supervisor($u){ return rol_id($u) === 4; }              // Rol 4 = supervisor_inventario
function es_usuario($u){ return rol_id($u) === 1; }                 // Rol 1 = usuario

// Quienes ven todo el país
function puede_ver_todo($u){ return es_admin($u) || es_supervisor($u); }

// Quien ve por provincia (admin_inventario con provincia asignada)
function puede_ver_por_provincia($u){ return es_admin_inv($u) && !empty($u['provincia_id']); }

// Bloquear el módulo Usuarios para el supervisor
function bloquear_modulo_usuarios($u){ return es_supervisor($u); }

// ---- Auditoría de acciones ----
// Guarda en tabla 'auditoria' qué usuario hizo qué acción, sobre qué tabla/ID y los valores antes/después
function audit_log(mysqli $conn, $usuario_id, $accion, $tabla, $registro_id, $antes=null, $despues=null){
  $ip = $_SERVER['REMOTE_ADDR'] ?? null;               // IP cliente
  $ua = $_SERVER['HTTP_USER_AGENT'] ?? null;           // User-Agent del navegador
  $sql = "INSERT INTO auditoria (usuario_id, accion, tabla_afectada, registro_id, valores_anteriores, valores_nuevos, ip, user_agent)
          VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
  $stmt = $conn->prepare($sql);
  $antes_json  = $antes ? json_encode($antes, JSON_UNESCAPED_UNICODE) : null;   // Convertir arrays a JSON legible
  $desp_json   = $despues ? json_encode($despues, JSON_UNESCAPED_UNICODE) : null;
  $stmt->bind_param('ississss', $usuario_id, $accion, $tabla, $registro_id, $antes_json, $desp_json, $ip, $ua);
  $stmt->execute();
}
?>
