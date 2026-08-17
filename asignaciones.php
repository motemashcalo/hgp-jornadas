<?php
/**
 * Gestión de Asignaciones - Solo Analista de Talento Humano
 * Jornadas de Integración - Hospital General Puyo
 */

require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

requireAnalista();

$db = getDB();
$accion = $_GET['accion'] ?? '';
$id = $_GET['id'] ?? null;

// Procesar eliminación de asignación
if ($accion === 'eliminar' && $id) {
    try {
        // Obtener datos de la asignación para liberar cupo
        $stmt = $db->prepare("SELECT dia_jornada_id FROM asignaciones WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $asignacion = $stmt->fetch();
        
        if ($asignacion) {
            // Liberar cupo
            $stmt = $db->prepare("UPDATE dias_jornada SET cupos_disponibles = cupos_disponibles + 1 WHERE id = :dia_id");
            $stmt->execute([':dia_id' => $asignacion['dia_jornada_id']]);
            
            // Eliminar asignación (el trigger registra auditoría automáticamente)
            $stmt = $db->prepare("DELETE FROM asignaciones WHERE id = :id");
            $stmt->execute([':id' => $id]);
            
            registrarAuditoria(getCurrentUserId(), 'DELETE', 'asignaciones', $id, 'Asignación eliminada manualmente');
            $_SESSION['success'] = 'Asignación eliminada exitosamente';
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = 'Error: ' . $e->getMessage();
    }
    header('Location: asignaciones.php');
    exit;
}

// Procesar edición de asignación
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar_asignacion'])) {
    $id_asignacion = intval($_POST['id_asignacion'] ?? 0);
    $nuevo_dia_id = intval($_POST['dia_jornada_id'] ?? 0);
    
    if (empty($id_asignacion) || empty($nuevo_dia_id)) {
        $_SESSION['error'] = 'Datos incompletos';
    } else {
        try {
            // Obtener asignación actual
            $stmt = $db->prepare("SELECT dia_jornada_id FROM asignaciones WHERE id = :id");
            $stmt->execute([':id' => $id_asignacion]);
            $actual = $stmt->fetch();
            
            if ($actual['dia_jornada_id'] == $nuevo_dia_id) {
                $_SESSION['error'] = 'El día seleccionado es el mismo que el actual';
            } else {
                // Verificar disponibilidad en nuevo día
                $stmt = $db->prepare("SELECT cupos_disponibles FROM dias_jornada WHERE id = :dia_id AND activo = TRUE");
                $stmt->execute([':dia_id' => $nuevo_dia_id]);
                $nuevo_dia = $stmt->fetch();
                
                if (!$nuevo_dia || $nuevo_dia['cupos_disponibles'] <= 0) {
                    $_SESSION['error'] = 'No hay cupos disponibles en el día seleccionado';
                } else {
                    // Liberar cupo del día anterior
                    $stmt = $db->prepare("UPDATE dias_jornada SET cupos_disponibles = cupos_disponibles + 1 WHERE id = :dia_id");
                    $stmt->execute([':dia_id' => $actual['dia_jornada_id']]);
                    
                    // Actualizar asignación
                    $stmt = $db->prepare("UPDATE asignaciones SET dia_jornada_id = :nuevo_dia_id, updated_at = NOW() WHERE id = :id");
                    $stmt->execute([
                        ':nuevo_dia_id' => $nuevo_dia_id,
                        ':id' => $id_asignacion
                    ]);
                    
                    // Restar cupo del nuevo día
                    $stmt = $db->prepare("UPDATE dias_jornada SET cupos_disponibles = cupos_disponibles - 1 WHERE id = :dia_id");
                    $stmt->execute([':dia_id' => $nuevo_dia_id]);
                    
                    registrarAuditoria(getCurrentUserId(), 'UPDATE', 'asignaciones', $id_asignacion, 
                        "Cambio de día: {$actual['dia_jornada_id']} -> $nuevo_dia_id");
                    $_SESSION['success'] = 'Asignación actualizada exitosamente';
                }
            }
        } catch (PDOException $e) {
            $_SESSION['error'] = 'Error: ' . $e->getMessage();
        }
    }
    header('Location: asignaciones.php');
    exit;
}

// Obtener todas las asignaciones
$stmt = $db->query("SELECT a.*, 
                           e.cedula, e.nombres as empleado_nombres, e.puesto,
                           dj.fecha as dia_fecha, dj.descripcion as dia_descripcion,
                           u.nombres as usuario_nombres, u.apellidos as usuario_apellidos
                    FROM asignaciones a
                    INNER JOIN empleados e ON a.empleado_id = e.id
                    INNER JOIN dias_jornada dj ON a.dia_jornada_id = dj.id
                    INNER JOIN usuarios u ON a.usuario_asigno_id = u.id
                    WHERE a.estado = 'confirmado'
                    ORDER BY dj.fecha ASC, e.nombres ASC");
$asignaciones = $stmt->fetchAll();

// Obtener días para el modal de edición
$dias_activos = obtenerDiasActivos();

$pageTitle = 'Gestión de Asignaciones';
include 'includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2>✅ Listado de Asignaciones</h2>
    </div>
    
    <input type="text" 
           class="form-control mb-2" 
           placeholder="Buscar por nombre, cédula o puesto..." 
           data-table-search="tabla-asignaciones">
    
    <div class="table-responsive">
        <table id="tabla-asignaciones">
            <thead>
                <tr>
                    <th>Fecha Jornada</th>
                    <th>Empleado</th>
                    <th>Cédula</th>
                    <th>Puesto</th>
                    <th>Descripción Día</th>
                    <th>Asignado Por</th>
                    <th>Fecha Asignación</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($asignaciones)): ?>
                <tr>
                    <td colspan="8" class="text-center">No hay asignaciones registradas</td>
                </tr>
                <?php else: ?>
                    <?php foreach ($asignaciones as $asignacion): ?>
                    <tr>
                        <td><?php echo formatearFecha($asignacion['dia_fecha']); ?></td>
                        <td><?php echo htmlspecialchars($asignacion['empleado_nombres']); ?></td>
                        <td><?php echo htmlspecialchars($asignacion['cedula']); ?></td>
                        <td><?php echo htmlspecialchars($asignacion['puesto']); ?></td>
                        <td><?php echo htmlspecialchars($asignacion['dia_descripcion']); ?></td>
                        <td><?php echo htmlspecialchars($asignacion['usuario_nombres'] . ' ' . $asignacion['usuario_apellidos']); ?></td>
                        <td><?php echo formatearFecha($asignacion['created_at'], 'd/m/Y H:i'); ?></td>
                        <td>
                            <button class="btn btn-small btn-warning" 
                                    onclick="abrirModalEdicion(<?php echo $asignacion['id']; ?>, <?php echo $asignacion['dia_jornada_id']; ?>)">
                                Editar
                            </button>
                            <a href="?accion=eliminar&id=<?php echo $asignacion['id']; ?>" 
                               class="btn btn-small btn-danger"
                               data-confirm="¿Está seguro de eliminar esta asignación? Se liberará el cupo.">Eliminar</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal para editar asignación -->
<div id="modal-edicion" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:1000;">
    <div style="background:white; margin:10% auto; padding:2rem; max-width:500px; border-radius:8px;">
        <h3>Editar Asignación</h3>
        <form method="POST" action="">
            <input type="hidden" name="editar_asignacion" value="1">
            <input type="hidden" name="id_asignacion" id="edit_id_asignacion">
            
            <div class="form-group">
                <label for="edit_dia_jornada_id">Nuevo Día de Jornada *</label>
                <select id="edit_dia_jornada_id" name="dia_jornada_id" class="form-control" required>
                    <option value="">Seleccione un día...</option>
                    <?php foreach ($dias_activos as $dia): ?>
                        <option value="<?php echo $dia['id']; ?>">
                            <?php echo formatearFecha($dia['fecha']); ?> - <?php echo htmlspecialchars($dia['descripcion']); ?>
                            (<?php echo $dia['cupos_disponibles']; ?> disponibles)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div style="display:flex; gap:1rem; justify-content:flex-end; margin-top:1rem;">
                <button type="button" class="btn btn-secondary" onclick="cerrarModal()">Cancelar</button>
                <button type="submit" class="btn btn-primary">Actualizar</button>
            </div>
        </form>
    </div>
</div>

<script>
function abrirModalEdicion(id, diaActual) {
    document.getElementById('edit_id_asignacion').value = id;
    document.getElementById('modal-edicion').style.display = 'block';
}

function cerrarModal() {
    document.getElementById('modal-edicion').style.display = 'none';
}

// Cerrar modal al hacer clic fuera
document.getElementById('modal-edicion').addEventListener('click', function(e) {
    if (e.target === this) {
        cerrarModal();
    }
});
</script>

<?php include 'includes/footer.php'; ?>
