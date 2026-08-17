<?php
/**
 * Reportes y Estadísticas - Solo Analista de Talento Humano
 * Jornadas de Integración - Hospital General Puyo
 */

require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

requireAnalista();

$db = getDB();

// Obtener estadísticas generales
$stmt = $db->query("SELECT COUNT(*) as total FROM empleados WHERE activo = TRUE");
$total_empleados = $stmt->fetch()['total'];

$stmt = $db->query("SELECT COUNT(*) as total FROM dias_jornada WHERE activo = TRUE");
$total_dias = $stmt->fetch()['total'];

$stmt = $db->query("SELECT SUM(cupos_totales) as total FROM dias_jornada WHERE activo = TRUE");
$total_cupos = $stmt->fetch()['total'] ?? 0;

$stmt = $db->query("SELECT COUNT(*) as total FROM asignaciones WHERE estado = 'confirmado'");
$total_asignaciones = $stmt->fetch()['total'];

// Asignaciones por día
$stmt = $db->query("SELECT dj.fecha, dj.descripcion, dj.cupos_totales, dj.cupos_disponibles,
                           COUNT(a.id) as asignados
                    FROM dias_jornada dj
                    LEFT JOIN asignaciones a ON dj.id = a.dia_jornada_id AND a.estado = 'confirmado'
                    WHERE dj.activo = TRUE
                    GROUP BY dj.id, dj.fecha, dj.descripcion, dj.cupos_totales, dj.cupos_disponibles
                    ORDER BY dj.fecha ASC");
$asignaciones_por_dia = $stmt->fetchAll();

// Empleados sin asignar
$stmt = $db->query("SELECT e.* FROM empleados e
                    LEFT JOIN asignaciones a ON e.id = a.empleado_id AND a.estado = 'confirmado'
                    WHERE e.activo = TRUE AND a.id IS NULL
                    ORDER BY e.nombres ASC");
$empleados_sin_asignar = $stmt->fetchAll();

// Auditoría reciente
$stmt = $db->query("SELECT au.*, u.username, u.nombres as usuario_nombres, u.apellidos as usuario_apellidos
                    FROM auditoria au
                    LEFT JOIN usuarios u ON au.usuario_id = u.id
                    ORDER BY au.created_at DESC LIMIT 20");
$auditoria_reciente = $stmt->fetchAll();

$pageTitle = 'Reportes y Estadísticas';
include 'includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2>📊 Estadísticas Generales</h2>
    </div>
    
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-number"><?php echo $total_empleados; ?></div>
            <div class="stat-label">Empleados en Nómina</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-number"><?php echo $total_dias; ?></div>
            <div class="stat-label">Días Programados</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-number"><?php echo $total_cupos; ?></div>
            <div class="stat-label">Cupos Totales</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-number"><?php echo $total_asignaciones; ?></div>
            <div class="stat-label">Cupos Asignados</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-number"><?php echo count($empleados_sin_asignar); ?></div>
            <div class="stat-label">Empleados Sin Asignar</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-number"><?php echo $total_cupos > 0 ? round(($total_asignaciones / $total_cupos) * 100, 1) : 0; ?>%</div>
            <div class="stat-label">Porcentaje de Ocupación</div>
        </div>
    </div>
</div>

<div class="card mt-2">
    <div class="card-header">
        <h2>📈 Resumen de Asignaciones por Día</h2>
    </div>
    
    <div class="table-responsive">
        <table id="tabla-resumen-dias">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Descripción</th>
                    <th>Cupos Totales</th>
                    <th>Asignados</th>
                    <th>Disponibles</th>
                    <th>Ocupación</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($asignaciones_por_dia as $dia): ?>
                <?php 
                    $ocupacion = $dia['cupos_totales'] > 0 ? round(($dia['asignados'] / $dia['cupos_totales']) * 100, 1) : 0;
                    $estado = $dia['asignados'] >= $dia['cupos_totales'] ? 'Completo' : 'Disponible';
                ?>
                <tr>
                    <td><?php echo formatearFecha($dia['fecha']); ?></td>
                    <td><?php echo htmlspecialchars($dia['descripcion']); ?></td>
                    <td><?php echo $dia['cupos_totales']; ?></td>
                    <td><?php echo $dia['asignados']; ?></td>
                    <td>
                        <span class="badge <?php echo $dia['cupos_disponibles'] > 0 ? 'badge-success' : 'badge-danger'; ?>">
                            <?php echo $dia['cupos_disponibles']; ?>
                        </span>
                    </td>
                    <td>
                        <div style="background:#e2e8f0; border-radius:4px; height:20px; width:100px; display:inline-block;">
                            <div style="background:<?php echo $ocupacion > 80 ? '#e53e3e' : ($ocupacion > 50 ? '#d69e2e' : '#38a169'); ?>; 
                                        height:100%; border-radius:4px; width:<?php echo min($ocupacion, 100); ?>%;"></div>
                        </div>
                        <?php echo $ocupacion; ?>%
                    </td>
                    <td>
                        <span class="badge <?php echo $estado === 'Completo' ? 'badge-danger' : 'badge-success'; ?>">
                            <?php echo $estado; ?>
                        </span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="grid-cards mt-2">
    <div class="card">
        <div class="card-header">
            <h2>👥 Empleados Sin Asignar (<?php echo count($empleados_sin_asignar); ?>)</h2>
        </div>
        
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Cédula</th>
                        <th>Nombres</th>
                        <th>Puesto</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($empleados_sin_asignar)): ?>
                    <tr>
                        <td colspan="3" class="text-center">Todos los empleados tienen asignación</td>
                    </tr>
                    <?php else: ?>
                        <?php foreach (array_slice($empleados_sin_asignar, 0, 10) as $empleado): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($empleado['cedula']); ?></td>
                            <td><?php echo htmlspecialchars($empleado['nombres']); ?></td>
                            <td><?php echo htmlspecialchars($empleado['puesto']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (count($empleados_sin_asignar) > 10): ?>
                        <tr>
                            <td colspan="3" class="text-center">... y <?php echo count($empleados_sin_asignar) - 10; ?> más</td>
                        </tr>
                        <?php endif; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h2>🔍 Auditoría Reciente</h2>
        </div>
        
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Usuario</th>
                        <th>Acción</th>
                        <th>Tabla</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($auditoria_reciente as $registro): ?>
                    <tr>
                        <td><?php echo formatearFecha($registro['created_at'], 'd/m/Y H:i'); ?></td>
                        <td><?php echo htmlspecialchars($registro['usuario_nombres'] ?? 'Sistema'); ?></td>
                        <td><?php echo htmlspecialchars($registro['accion']); ?></td>
                        <td><?php echo htmlspecialchars($registro['tabla_afectada'] ?? '-'); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card mt-2">
    <div class="card-header">
        <h2>📥 Exportar Reportes</h2>
    </div>
    
    <div style="display:flex; gap:1rem; flex-wrap:wrap;">
        <button onclick="exportarTablaCSV('tabla-resumen-dias', 'resumen_jornadas')" class="btn btn-primary">
            📥 Exportar Resumen por Día
        </button>
        <a href="listados.php" class="btn btn-success">📋 Ver Listados de Asistencia</a>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
