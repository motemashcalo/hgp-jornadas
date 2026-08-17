<?php
/**
 * API para buscar empleado por cédula
 * Jornadas de Integración - Hospital General Puyo
 */

require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

// Verificar autenticación
if (!isAuthenticated()) {
    responderJSON(['success' => false, 'error' => 'No autorizado'], 401);
}

$cedula = $_GET['cedula'] ?? '';

if (empty($cedula)) {
    responderJSON(['success' => false, 'error' => 'Cédula no proporcionada']);
}

try {
    $db = getDB();
    $stmt = $db->prepare("SELECT id, cedula, nombres, puesto FROM empleados WHERE cedula = :cedula AND activo = TRUE");
    $stmt->execute([':cedula' => $cedula]);
    $empleado = $stmt->fetch();
    
    if ($empleado) {
        // Verificar si ya tiene asignación
        $tieneAsignacion = empleadoTieneAsignacion($empleado['id']);
        $empleado['tiene_asignacion'] = $tieneAsignacion;
        
        responderJSON(['success' => true, 'empleado' => $empleado]);
    } else {
        responderJSON(['success' => false, 'error' => 'Empleado no encontrado']);
    }
} catch (PDOException $e) {
    responderJSON(['success' => false, 'error' => 'Error en la base de datos'], 500);
}
?>
