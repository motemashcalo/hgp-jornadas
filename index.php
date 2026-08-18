<?php
/**
 * Dashboard / Página de Inicio
 * Jornadas de Integración - Hospital General Puyo
 */

require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

requireAuth();

// Obtener estadísticas generales
$db = getDB();

// Total de empleados en nómina
$stmt = $db->query("SELECT COUNT(*) as total FROM empleados WHERE activo = TRUE");
$totalEmpleados = $stmt->fetch()['total'];

// Total de días programados
$stmt = $db->query("SELECT COUNT(*) as total FROM dias_jornada WHERE activo = TRUE");
$totalDias = $stmt->fetch()['total'];

// Total de cupos asignados
$stmt = $db->query("SELECT COUNT(*) as total FROM asignaciones WHERE estado = 'confirmado'");
$cuposAsignados = $stmt->fetch()['total'];

// Total de cupos disponibles
$stmt = $db->query("SELECT SUM(cupos_disponibles) as total FROM dias_jornada WHERE activo = TRUE");
$cuposDisponibles = $stmt->fetch()['total'] ?? 0;

// Próximas jornadas
$stmt = $db->query("SELECT * FROM dias_jornada WHERE activo = TRUE AND fecha >= CURDATE() ORDER BY fecha ASC LIMIT 3");
$proximasJornadas = $stmt->fetchAll();

$pageTitle = 'Inicio - Jornadas de Integración';

include 'includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2>Bienvenido, <?php echo htmlspecialchars($_SESSION['nombres']); ?></h2>
    </div>
    <p>Sistema de Gestión de Jornadas de Integración - Hospital General Puyo</p>
    <p class="mt-1"><strong>Rol:</strong> <?php echo obtenerNombreRol($_SESSION['rol_id']); ?></p>
</div>

<!-- Estadísticas -->
<div class="stats-grid mb-2">
    <div class="stat-card">
        <div class="stat-number"><?php echo $totalEmpleados; ?></div>
        <div class="stat-label">Empleados en Nómina</div>
    </div>
    
    <div class="stat-card">
        <div class="stat-number"><?php echo $totalDias; ?></div>
        <div class="stat-label">Días Programados</div>
    </div>
    
    <div class="stat-card">
        <div class="stat-number"><?php echo $cuposAsignados; ?></div>
        <div class="stat-label">Cupos Asignados</div>
    </div>
    
    <div class="stat-card">
        <div class="stat-number"><?php echo $cuposDisponibles; ?></div>
        <div class="stat-label">Cupos Disponibles</div>
    </div>
</div>

<?php if (isAnalista()): ?>
<!-- Panel para Analista de Talento Humano -->
<div class="grid-cards">
    <div class="card">
        <div class="card-header">
            <h2>📅 Gestión de Días</h2>
        </div>
        <p>Administre los días disponibles y la cantidad de cupos para cada jornada.</p>
        <a href="dias_jornada.php" class="btn btn-primary mt-2">Administrar Días</a>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h2>👥 Carga de Nómina</h2>
        </div>
        <p>Cargue o actualice la nómina de empleados desde archivo CSV.</p>
        <a href="nomina.php" class="btn btn-primary mt-2">Gestionar Nómina</a>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h2>✅ Asignaciones</h2>
        </div>
        <p>Visualice y gestione todas las asignaciones de cupos realizadas.</p>
        <a href="asignaciones.php" class="btn btn-primary mt-2">Ver Asignaciones</a>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h2>📊 Reportes</h2>
        </div>
        <p>Genere listados de asistencia y reportes por día.</p>
        <a href="reportes.php" class="btn btn-primary mt-2">Ver Reportes</a>
    </div>
</div>

<?php elseif (isJefe()): ?>
<!-- Panel para Jefe de Servicio -->
<div class="grid-cards">
    <div class="card">
        <div class="card-header">
            <h2>🎫 Asignar Cupo</h2>
        </div>
        <p>Asigne cupos a los servidores públicos para las jornadas de integración.</p>
        <a href="asignar_cupo.php" class="btn btn-success mt-2">Asignar Cupo</a>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h2>📋 Listados de Asistencia</h2>
        </div>
        <p>Consulte los listados de empleados asignados por día.</p>
        <a href="listados.php" class="btn btn-primary mt-2">Ver Listados</a>
    </div>
</div>
<?php endif; ?>

<!-- Próximas Jornadas -->
<?php if (!empty($proximasJornadas)): ?>
<div class="card mt-2">
    <div class="card-header">
        <h2>📅 Próximas Jornadas</h2>
    </div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Descripción</th>
                    <th>Cupos Totales</th>
                    <th>Cupos Disponibles</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($proximasJornadas as $jornada): ?>
                <tr>
                    <td><?php echo formatearFecha($jornada['fecha']); ?></td>
                    <td><?php echo htmlspecialchars($jornada['descripcion']); ?></td>
                    <td><?php echo $jornada['cupos_totales']; ?></td>
                    <td>
                        <span class="badge <?php echo $jornada['cupos_disponibles'] > 0 ? 'badge-success' : 'badge-danger'; ?>">
                            <?php echo $jornada['cupos_disponibles']; ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($jornada['cupos_disponibles'] > 0): ?>
                            <span class="badge badge-success">Disponible</span>
                        <?php else: ?>
                            <span class="badge badge-danger">Completo</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
