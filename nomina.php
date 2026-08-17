<?php
/**
 * Gestión de Nómina - Carga de CSV - Solo Analista de Talento Humano
 * Jornadas de Integración - Hospital General Puyo
 */

require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

requireAnalista();

$db = getDB();
$accion = $_GET['accion'] ?? '';

// Procesar carga de CSV
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['archivo_csv'])) {
    $archivo = $_FILES['archivo_csv'];
    
    if ($archivo['error'] !== UPLOAD_ERR_OK) {
        $_SESSION['error'] = 'Error al subir el archivo: ' . $archivo['error'];
    } else {
        $extension = pathinfo($archivo['name'], PATHINFO_EXTENSION);
        
        if (strtolower($extension) !== 'csv') {
            $_SESSION['error'] = 'El archivo debe ser formato CSV';
        } else {
            try {
                $archivo_temporal = $archivo['tmp_name'];
                $handle = fopen($archivo_temporal, 'r');
                
                // Leer primera línea (encabezados)
                $encabezados = fgetcsv($handle);
                
                // Validar encabezados requeridos
                $encabezados_requeridos = ['CEDULA', 'NOMBRES', 'PUESTO'];
                $encabezados = array_map('strtoupper', array_map('trim', $encabezados));
                
                $cedula_idx = array_search('CEDULA', $encabezados);
                $nombres_idx = array_search('NOMBRES', $encabezados);
                $puesto_idx = array_search('PUESTO', $encabezados);
                
                if ($cedula_idx === false || $nombres_idx === false || $puesto_idx === false) {
                    fclose($handle);
                    throw new Exception('El CSV debe contener las columnas: CEDULA, NOMBRES, PUESTO');
                }
                
                $insertados = 0;
                $actualizados = 0;
                $errores = 0;
                $linea = 1;
                
                while (($fila = fgetcsv($handle)) !== false) {
                    $linea++;
                    
                    if (count($fila) < max($cedula_idx, $nombres_idx, $puesto_idx) + 1) {
                        $errores++;
                        continue;
                    }
                    
                    $cedula = trim($fila[$cedula_idx]);
                    $nombres = trim($fila[$nombres_idx]);
                    $puesto = trim($fila[$puesto_idx]);
                    $departamento = isset($fila[3]) ? trim($fila[3]) : '';
                    $email = isset($fila[4]) ? trim($fila[4]) : '';
                    $telefono = isset($fila[5]) ? trim($fila[5]) : '';
                    
                    if (empty($cedula) || empty($nombres) || empty($puesto)) {
                        $errores++;
                        continue;
                    }
                    
                    // Verificar si ya existe
                    $stmt = $db->prepare("SELECT id FROM empleados WHERE cedula = :cedula");
                    $stmt->execute([':cedula' => $cedula]);
                    $existente = $stmt->fetch();
                    
                    if ($existente) {
                        // Actualizar
                        $stmt = $db->prepare("UPDATE empleados SET nombres = :nombres, puesto = :puesto, 
                                              departamento = :departamento, email = :email, telefono = :telefono, 
                                              activo = TRUE, updated_at = NOW() 
                                              WHERE cedula = :cedula");
                        $stmt->execute([
                            ':cedula' => $cedula,
                            ':nombres' => $nombres,
                            ':puesto' => $puesto,
                            ':departamento' => $departamento,
                            ':email' => $email,
                            ':telefono' => $telefono
                        ]);
                        $actualizados++;
                    } else {
                        // Insertar
                        $stmt = $db->prepare("INSERT INTO empleados (cedula, nombres, puesto, departamento, email, telefono) 
                                              VALUES (:cedula, :nombres, :puesto, :departamento, :email, :telefono)");
                        $stmt->execute([
                            ':cedula' => $cedula,
                            ':nombres' => $nombres,
                            ':puesto' => $puesto,
                            ':departamento' => $departamento,
                            ':email' => $email,
                            ':telefono' => $telefono
                        ]);
                        $insertados++;
                    }
                }
                
                fclose($handle);
                
                registrarAuditoria(getCurrentUserId(), 'UPLOAD', 'empleados', null, 
                    "Carga de nómina: $insertados insertados, $actualizados actualizados");
                
                $_SESSION['success'] = "Proceso completado: $insertados empleados insertados, $actualizados actualizados, $errores errores";
                
            } catch (Exception $e) {
                $_SESSION['error'] = 'Error procesando el archivo: ' . $e->getMessage();
            }
        }
    }
    
    header('Location: nomina.php');
    exit;
}

// Procesar eliminación individual
if ($accion === 'eliminar' && isset($_GET['id'])) {
    $id = $_GET['id'];
    
    try {
        // Verificar si tiene asignaciones
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM asignaciones WHERE empleado_id = :empleado_id AND estado = 'confirmado'");
        $stmt->execute([':empleado_id' => $id]);
        $total = $stmt->fetch()['total'];
        
        if ($total > 0) {
            $_SESSION['error'] = 'No se puede eliminar un empleado con asignaciones activas';
        } else {
            $stmt = $db->prepare("UPDATE empleados SET activo = FALSE WHERE id = :id");
            $stmt->execute([':id' => $id]);
            registrarAuditoria(getCurrentUserId(), 'DELETE', 'empleados', $id, 'Empleado eliminado');
            $_SESSION['success'] = 'Empleado eliminado exitosamente';
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = 'Error: ' . $e->getMessage();
    }
    
    header('Location: nomina.php');
    exit;
}

// Obtener estadísticas
$stmt = $db->query("SELECT COUNT(*) as total FROM empleados WHERE activo = TRUE");
$totalEmpleados = $stmt->fetch()['total'];

// Obtener empleados
$stmt = $db->query("SELECT * FROM empleados WHERE activo = TRUE ORDER BY nombres ASC");
$empleados = $stmt->fetchAll();

$pageTitle = 'Gestión de Nómina';
include 'includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2>👥 Cargar Nómina desde CSV</h2>
    </div>
    
    <div class="alert alert-info">
        <strong>Instrucciones:</strong> El archivo CSV debe contener como mínimo las siguientes columnas:<br>
        <code>CEDULA</code>, <code>NOMBRES</code>, <code>PUESTO</code><br>
        Columnas opcionales: <code>DEPARTAMENTO</code>, <code>EMAIL</code>, <code>TELEFONO</code>
    </div>
    
    <form method="POST" action="" enctype="multipart/form-data">
        <div class="form-group">
            <label for="archivo_csv">Archivo CSV *</label>
            <input type="file" 
                   id="archivo_csv" 
                   name="archivo_csv" 
                   class="form-control" 
                   accept=".csv"
                   required>
        </div>
        
        <button type="submit" class="btn btn-primary">Cargar Nómina</button>
        <a href="uploads/plantilla_nomina.csv" class="btn btn-secondary" download>Descargar Plantilla</a>
    </form>
</div>

<div class="card mt-2">
    <div class="card-header">
        <h2>📋 Empleados en Nómina (<?php echo $totalEmpleados; ?>)</h2>
    </div>
    
    <input type="text" 
           class="form-control mb-2" 
           placeholder="Buscar empleado..." 
           data-table-search="tabla-empleados">
    
    <div class="table-responsive">
        <table id="tabla-empleados">
            <thead>
                <tr>
                    <th>Cédula</th>
                    <th>Nombres</th>
                    <th>Puesto</th>
                    <th>Departamento</th>
                    <th>Email</th>
                    <th>Teléfono</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($empleados)): ?>
                <tr>
                    <td colspan="7" class="text-center">No hay empleados registrados</td>
                </tr>
                <?php else: ?>
                    <?php foreach ($empleados as $empleado): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($empleado['cedula']); ?></td>
                        <td><?php echo htmlspecialchars($empleado['nombres']); ?></td>
                        <td><?php echo htmlspecialchars($empleado['puesto']); ?></td>
                        <td><?php echo htmlspecialchars($empleado['departamento'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($empleado['email'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($empleado['telefono'] ?? ''); ?></td>
                        <td>
                            <a href="?accion=eliminar&id=<?php echo $empleado['id']; ?>" 
                               class="btn btn-small btn-danger"
                               data-confirm="¿Está seguro de eliminar este empleado?">Eliminar</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
