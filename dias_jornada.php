<?php
/**
 * Gestión de Días y Cupos - Solo Analista de Talento Humano
 * Jornadas de Integración - Hospital General Puyo
 */

require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

requireAnalista();

$db = getDB();
$accion = $_GET['accion'] ?? '';
$id = $_GET['id'] ?? null;

// Procesar eliminación
if ($accion === 'eliminar' && $id) {
    try {
        // Verificar si hay asignaciones
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM asignaciones WHERE dia_jornada_id = :dia_id");
        $stmt->execute([':dia_id' => $id]);
        $total = $stmt->fetch()['total'];
        
        if ($total > 0) {
            $_SESSION['error'] = 'No se puede eliminar un día con asignaciones existentes';
        } else {
            $stmt = $db->prepare("UPDATE dias_jornada SET activo = FALSE WHERE id = :id");
            $stmt->execute([':id' => $id]);
            registrarAuditoria(getCurrentUserId(), 'DELETE', 'dias_jornada', $id, 'Día eliminado');
            $_SESSION['success'] = 'Día eliminado exitosamente';
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = 'Error al eliminar: ' . $e->getMessage();
    }
    header('Location: dias_jornada.php');
    exit;
}

// Procesar formulario de creación/edición
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fecha = $_POST['fecha'] ?? '';
    $descripcion = sanitizar($_POST['descripcion'] ?? '');
    $cupos_totales = intval($_POST['cupos_totales'] ?? 0);
    $editar = $_POST['editar'] ?? false;
    $id_edicion = $_POST['id'] ?? null;
    
    if (empty($fecha) || empty($descripcion) || $cupos_totales <= 0) {
        $_SESSION['error'] = 'Todos los campos son requeridos';
    } else {
        try {
            if ($editar && $id_edicion) {
                // Obtener cupos actuales para recalcular disponibles
                $stmt = $db->prepare("SELECT cupos_totales FROM dias_jornada WHERE id = :id");
                $stmt->execute([':id' => $id_edicion]);
                $actual = $stmt->fetch();
                
                $cupos_asignados = obtenerCuposAsignados($id_edicion);
                $nuevos_disponibles = max(0, $cupos_totales - $cupos_asignados);
                
                // Actualizar campos uno por uno para evitar error de parámetros
                $stmt = $db->prepare("UPDATE dias_jornada SET fecha = :fecha WHERE id = :id");
                $stmt->execute([':fecha' => $fecha, ':id' => $id_edicion]);
                
                $stmt = $db->prepare("UPDATE dias_jornada SET descripcion = :descripcion WHERE id = :id");
                $stmt->execute([':descripcion' => $descripcion, ':id' => $id_edicion]);
                
                $stmt = $db->prepare("UPDATE dias_jornada SET cupos_totales = :cupos_totales WHERE id = :id");
                $stmt->execute([':cupos_totales' => $cupos_totales, ':id' => $id_edicion]);
                
                $stmt = $db->prepare("UPDATE dias_jornada SET cupos_disponibles = :cupos_disponibles WHERE id = :id");
                $stmt->execute([':cupos_disponibles' => $nuevos_disponibles, ':id' => $id_edicion]);
                
                registrarAuditoria(getCurrentUserId(), 'UPDATE', 'dias_jornada', $id_edicion, 'Día actualizado');
                $_SESSION['success'] = 'Día actualizado exitosamente';
            } else {
                $stmt = $db->prepare("INSERT INTO dias_jornada (fecha, descripcion, cupos_totales, cupos_disponibles) 
                                      VALUES (:fecha, :descripcion, :cupos_totales, :cupos_totales)");
                $stmt->execute([
                    ':fecha' => $fecha,
                    ':descripcion' => $descripcion,
                    ':cupos_totales' => $cupos_totales
                ]);
                
                $nuevo_id = $db->lastInsertId();
                registrarAuditoria(getCurrentUserId(), 'INSERT', 'dias_jornada', $nuevo_id, 'Día creado');
                $_SESSION['success'] = 'Día creado exitosamente';
            }
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                $_SESSION['error'] = 'Ya existe un día registrado para esta fecha';
            } else {
                $_SESSION['error'] = 'Error: ' . $e->getMessage();
            }
        }
    }
    header('Location: dias_jornada.php');
    exit;
}

// Obtener datos para edición
$dato_edicion = null;
if ($accion === 'editar' && $id) {
    $dato_edicion = obtenerDia($id);
}

// Obtener todos los días
$stmt = $db->query("SELECT * FROM dias_jornada ORDER BY fecha ASC");
$dias = $stmt->fetchAll();

$pageTitle = 'Gestión de Días y Cupos';
include 'includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2>📅 <?php echo $accion === 'editar' ? 'Editar Día' : 'Nuevo Día de Jornada'; ?></h2>
    </div>
    
    <form method="POST" action="">
        <?php if ($accion === 'editar' && $dato_edicion): ?>
            <input type="hidden" name="editar" value="1">
            <input type="hidden" name="id" value="<?php echo $dato_edicion['id']; ?>">
        <?php endif; ?>
        
        <div class="form-row">
            <div class="form-group">
                <label for="fecha">Fecha *</label>
                <input type="date" 
                       id="fecha" 
                       name="fecha" 
                       class="form-control" 
                       value="<?php echo $dato_edicion['fecha'] ?? date('Y-m-d'); ?>"
                       required>
            </div>
            
            <div class="form-group">
                <label for="descripcion">Descripción *</label>
                <input type="text" 
                       id="descripcion" 
                       name="descripcion" 
                       class="form-control" 
                       placeholder="Ej: Jornada de Integración - Grupo 1"
                       value="<?php echo htmlspecialchars($dato_edicion['descripcion'] ?? ''); ?>"
                       required>
            </div>
            
            <div class="form-group">
                <label for="cupos_totales">Cupos Totales *</label>
                <input type="number" 
                       id="cupos_totales" 
                       name="cupos_totales" 
                       class="form-control" 
                       min="1"
                       value="<?php echo $dato_edicion['cupos_totales'] ?? 20; ?>"
                       required>
            </div>
        </div>
        
        <div class="mt-2">
            <button type="submit" class="btn btn-primary">
                <?php echo $accion === 'editar' ? 'Actualizar' : 'Crear Día'; ?>
            </button>
            <?php if ($accion === 'editar'): ?>
                <a href="dias_jornada.php" class="btn btn-secondary">Cancelar</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="card mt-2">
    <div class="card-header">
        <h2>📋 Días Registrados</h2>
    </div>
    
    <input type="text" 
           class="form-control mb-2" 
           placeholder="Buscar..." 
           data-table-search="tabla-dias">
    
    <div class="table-responsive">
        <table id="tabla-dias">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Descripción</th>
                    <th>Cupos Totales</th>
                    <th>Cupos Disponibles</th>
                    <th>Asignados</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($dias)): ?>
                <tr>
                    <td colspan="7" class="text-center">No hay días registrados</td>
                </tr>
                <?php else: ?>
                    <?php foreach ($dias as $dia): ?>
                    <?php $asignados = obtenerCuposAsignados($dia['id']); ?>
                    <tr>
                        <td><?php echo formatearFecha($dia['fecha']); ?></td>
                        <td><?php echo htmlspecialchars($dia['descripcion']); ?></td>
                        <td><?php echo $dia['cupos_totales']; ?></td>
                        <td>
                            <span class="badge <?php echo $dia['cupos_disponibles'] > 0 ? 'badge-success' : 'badge-danger'; ?>">
                                <?php echo $dia['cupos_disponibles']; ?>
                            </span>
                        </td>
                        <td><?php echo $asignados; ?></td>
                        <td>
                            <?php if ($dia['activo']): ?>
                                <span class="badge badge-success">Activo</span>
                            <?php else: ?>
                                <span class="badge badge-danger">Inactivo</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="?accion=editar&id=<?php echo $dia['id']; ?>" class="btn btn-small btn-warning">Editar</a>
                            <?php if ($asignados == 0): ?>
                                <a href="?accion=eliminar&id=<?php echo $dia['id']; ?>" 
                                   class="btn btn-small btn-danger"
                                   data-confirm="¿Está seguro de eliminar este día?">Eliminar</a>
                            <?php else: ?>
                                <span class="btn btn-small btn-secondary" style="cursor: not-allowed;" title="Hay asignaciones">No eliminable</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
