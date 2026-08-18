<?php
/**
 * Asignar Cupo - Solo Jefe de Servicio
 * Jornadas de Integración - Hospital General Puyo
 */

require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

requireAuth(); // Ambos roles pueden acceder, pero solo Jefe asigna

// Verificar que sea Jefe o Analista
if (!isJefe() && !isAnalista()) {
    $_SESSION['error'] = 'No tiene permisos para acceder a esta sección';
    header('Location: index.php');
    exit;
}

$db = getDB();
$empleado_encontrado = null;
$dias_disponibles = obtenerDiasActivos();

// Procesar formulario de asignación
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isJefe()) {
    $cedula = sanitizar($_POST['cedula'] ?? '');
    $dia_jornada_id = intval($_POST['dia_jornada_id'] ?? 0);
    $observaciones = sanitizar($_POST['observaciones'] ?? '');
    
    if (empty($cedula) || empty($dia_jornada_id)) {
        $_SESSION['error'] = 'Complete todos los campos requeridos';
    } else {
        try {
            // Buscar empleado por cédula
            $empleado = obtenerEmpleadoPorCedula($cedula);
            
            if (!$empleado) {
                $_SESSION['error'] = 'Empleado no encontrado en la nómina';
            } elseif (empleadoTieneAsignacion($empleado['id'])) {
                $_SESSION['error'] = 'Este empleado ya tiene un cupo asignado en otra fecha';
            } else {
                // Verificar disponibilidad de cupos usando el procedimiento almacenado
                $stmt = $db->prepare("CALL sp_asignar_cupo(:empleado_id, :dia_id, :usuario_id, :observaciones, @resultado, @mensaje)");
                $stmt->execute([
                    ':empleado_id' => $empleado['id'],
                    ':dia_id' => $dia_jornada_id,
                    ':usuario_id' => getCurrentUserId(),
                    ':observaciones' => $observaciones
                ]);
                
                // Obtener resultados del procedure
                $resultStmt = $db->query("SELECT @resultado as resultado, @mensaje as mensaje");
                $resultado = $resultStmt->fetch();
                
                if ($resultado['resultado'] == 1) {
                    $_SESSION['success'] = $resultado['mensaje'];
                    registrarAuditoria(getCurrentUserId(), 'INSERT', 'asignaciones', null, 
                        "Asignación creada para empleado cédula: $cedula");
                    header('Location: asignar_cupo.php?success=1');
                    exit;
                } else {
                    $_SESSION['error'] = $resultado['mensaje'];
                }
            }
        } catch (PDOException $e) {
            $_SESSION['error'] = 'Error: ' . $e->getMessage();
        }
    }
}

$pageTitle = 'Asignar Cupo';
include 'includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2>🎫 Asignar Cupo a Servidor Público</h2>
    </div>
    
    <?php if (isAnalista()): ?>
    <div class="alert alert-info">
        <strong>Nota:</strong> Como Analista de Talento Humano, usted puede ver esta página pero la asignación 
        directa está reservada para los Jefes de Servicio. Usted puede gestionar las asignaciones desde la 
        sección de <a href="asignaciones.php">Asignaciones</a>.
    </div>
    <?php endif; ?>
    
    <?php if (isJefe()): ?>
    <form method="POST" action="">
        <div class="form-row">
            <div class="form-group">
                <label for="cedula">Cédula del Empleado *</label>
                <input type="text" 
                       id="cedula" 
                       name="cedula" 
                       class="form-control" 
                       placeholder="Ingrese número de cédula"
                       value="<?php echo htmlspecialchars($_POST['cedula'] ?? ''); ?>"
                       required
                       minlength="10">
                <div id="empleado-info"></div>
            </div>
            
            <div class="form-group">
                <label for="dia_jornada_id">Día de Jornada *</label>
                <select id="dia_jornada_id" name="dia_jornada_id" class="form-control" required>
                    <option value="">Seleccione un día...</option>
                    <?php foreach ($dias_disponibles as $dia): ?>
                        <?php $disponibles = $dia['cupos_disponibles']; ?>
                        <option value="<?php echo $dia['id']; ?>" 
                                data-cupos-disponibles="<?php echo $disponibles; ?>"
                                data-cupos-totales="<?php echo $dia['cupos_totales']; ?>"
                                <?php echo $disponibles <= 0 ? 'disabled' : ''; ?>>
                            <?php echo formatearFecha($dia['fecha']); ?> - <?php echo htmlspecialchars($dia['descripcion']); ?>
                            (<?php echo $disponibles; ?> cupos disponibles)
                        </option>
                    <?php endforeach; ?>
                </select>
                <div id="cupos-display" class="mt-1"></div>
            </div>
        </div>
        
        <div class="form-group">
            <label for="observaciones">Observaciones</label>
            <textarea id="observaciones" 
                      name="observaciones" 
                      class="form-control" 
                      rows="3"
                      placeholder="Observaciones opcionales..."><?php echo htmlspecialchars($_POST['observaciones'] ?? ''); ?></textarea>
        </div>
        
        <button type="submit" class="btn btn-success">Asignar Cupo</button>
    </form>
    <?php endif; ?>
</div>

<?php if (isJefe()): ?>
<div class="card mt-2">
    <div class="card-header">
        <h2>📋 Últimas Asignaciones Realizadas</h2>
    </div>
    
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Fecha Asignación</th>
                    <th>Empleado</th>
                    <th>Cédula</th>
                    <th>Puesto</th>
                    <th>Día Jornada</th>
                    <th>Asignado Por</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $stmt = $db->query("SELECT a.*, e.cedula, e.nombres as empleado_nombres, e.puesto,
                                           dj.fecha as dia_fecha, dj.descripcion,
                                           u.nombres as usuario_nombres, u.apellidos as usuario_apellidos
                                    FROM asignaciones a
                                    INNER JOIN empleados e ON a.empleado_id = e.id
                                    INNER JOIN dias_jornada dj ON a.dia_jornada_id = dj.id
                                    INNER JOIN usuarios u ON a.usuario_asigno_id = u.id
                                    WHERE a.usuario_asigno_id = " . getCurrentUserId() . "
                                    ORDER BY a.created_at DESC LIMIT 10");
                $asignaciones = $stmt->fetchAll();
                
                if (empty($asignaciones)):
                ?>
                <tr>
                    <td colspan="6" class="text-center">No hay asignaciones recientes</td>
                </tr>
                <?php else: ?>
                    <?php foreach ($asignaciones as $asignacion): ?>
                    <tr>
                        <td><?php echo formatearFecha($asignacion['created_at'], 'd/m/Y H:i'); ?></td>
                        <td><?php echo htmlspecialchars($asignacion['empleado_nombres']); ?></td>
                        <td><?php echo htmlspecialchars($asignacion['cedula']); ?></td>
                        <td><?php echo htmlspecialchars($asignacion['puesto']); ?></td>
                        <td><?php echo formatearFecha($asignacion['dia_fecha']); ?></td>
                        <td><?php echo htmlspecialchars($asignacion['usuario_nombres'] . ' ' . $asignacion['usuario_apellidos']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
