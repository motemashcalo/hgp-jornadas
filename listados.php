<?php
/**
 * Listados de Asistencia por Día - Para Jefe y Analista
 * Jornadas de Integración - Hospital General Puyo
 */

require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

requireAuth();

$db = getDB();
$dia_seleccionado = $_GET['dia'] ?? null;

// Obtener todos los días activos
$dias = obtenerDiasActivos();

// Si no hay día seleccionado, tomar el primero
if (!$dia_seleccionado && !empty($dias)) {
    $dia_seleccionado = $dias[0]['id'];
}

// Obtener empleados asignados para el día seleccionado
$empleados_dia = [];
$dia_info = null;

if ($dia_seleccionado) {
    $stmt = $db->prepare("SELECT dj.* FROM dias_jornada dj WHERE dj.id = :id");
    $stmt->execute([':id' => $dia_seleccionado]);
    $dia_info = $stmt->fetch();
    
    if ($dia_info) {
        $stmt = $db->prepare("SELECT e.cedula, e.nombres, e.puesto, e.departamento,
                                     a.created_at as fecha_asignacion,
                                     u.nombres as asignado_por_nombres, u.apellidos as asignado_por_apellidos
                              FROM asignaciones a
                              INNER JOIN empleados e ON a.empleado_id = e.id
                              INNER JOIN usuarios u ON a.usuario_asigno_id = u.id
                              WHERE a.dia_jornada_id = :dia_id AND a.estado = 'confirmado'
                              ORDER BY e.nombres ASC");
        $stmt->execute([':dia_id' => $dia_seleccionado]);
        $empleados_dia = $stmt->fetchAll();
    }
}

$pageTitle = 'Listados de Asistencia';
include 'includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2>📋 Listados de Asistencia por Día</h2>
    </div>
    
    <div class="form-group">
        <label for="dia_selector">Seleccionar Día:</label>
        <select id="dia_selector" class="form-control" onchange="window.location.href='?dia='+this.value">
            <?php foreach ($dias as $dia): ?>
                <option value="<?php echo $dia['id']; ?>" <?php echo $dia_seleccionado == $dia['id'] ? 'selected' : ''; ?>>
                    <?php echo formatearFecha($dia['fecha']); ?> - <?php echo htmlspecialchars($dia['descripcion']); ?>
                    (<?php echo obtenerCuposAsignados($dia['id']); ?>/<?php echo $dia['cupos_totales']; ?> asignados)
                </option>
            <?php endforeach; ?>
        </select>
    </div>
</div>

<?php if ($dia_info): ?>
<div class="card mt-2" id="area-imprimir">
    <div class="card-header">
        <h2>📅 <?php echo formatearFechaCompleta($dia_info['fecha']); ?></h2>
        <p><?php echo htmlspecialchars($dia_info['descripcion']); ?></p>
        <p><strong>Cupos Asignados:</strong> <?php echo count($empleados_dia); ?> de <?php echo $dia_info['cupos_totales']; ?></p>
    </div>
    
    <?php if (empty($empleados_dia)): ?>
    <div class="alert alert-info">
        No hay empleados asignados para este día.
    </div>
    <?php else: ?>
    <div class="table-responsive">
        <table id="tabla-asistencia">
            <thead>
                <tr>
                    <th style="width:50px;">#</th>
                    <th>Cédula</th>
                    <th>Nombres</th>
                    <th>Puesto</th>
                    <th>Departamento</th>
                    <th>Firma</th>
                </tr>
            </thead>
            <tbody>
                <?php $contador = 1; ?>
                <?php foreach ($empleados_dia as $empleado): ?>
                <tr>
                    <td><?php echo $contador++; ?></td>
                    <td><?php echo htmlspecialchars($empleado['cedula']); ?></td>
                    <td><?php echo htmlspecialchars($empleado['nombres']); ?></td>
                    <td><?php echo htmlspecialchars($empleado['puesto']); ?></td>
                    <td><?php echo htmlspecialchars($empleado['departamento'] ?? ''); ?></td>
                    <td style="height:40px;"></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <div class="mt-2">
        <button onclick="imprimirListado('area-imprimir')" class="btn btn-primary">🖨️ Imprimir Listado</button>
        <button onclick="exportarTablaCSV('tabla-asistencia', 'asistencia_<?php echo $dia_info['fecha']; ?>')" class="btn btn-success">📥 Exportar a CSV</button>
    </div>
    <?php endif; ?>
</div>

<!-- Resumen estadístico -->
<div class="card mt-2">
    <div class="card-header">
        <h2>📊 Resumen del Día</h2>
    </div>
    
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-number"><?php echo $dia_info['cupos_totales']; ?></div>
            <div class="stat-label">Cupos Totales</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-number"><?php echo count($empleados_dia); ?></div>
            <div class="stat-label">Empleados Asignados</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-number"><?php echo $dia_info['cupos_disponibles']; ?></div>
            <div class="stat-label">Cupos Disponibles</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-number"><?php echo round((count($empleados_dia) / $dia_info['cupos_totales']) * 100, 1); ?>%</div>
            <div class="stat-label">Ocupación</div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
