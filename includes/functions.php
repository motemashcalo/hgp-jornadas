<?php
/**
 * Funciones Helper y Utilidades
 * Jornadas de Integración - Hospital General Puyo
 */

/**
 * Mostrar mensajes de alerta (éxito, error, info)
 */
function mostrarMensaje($tipo = null, $mensaje = null) {
    // Obtener mensajes de la sesión si no se proporcionan
    if ($tipo === null) {
        if (isset($_SESSION['success'])) {
            echo '<div class="alert alert-success">' . htmlspecialchars($_SESSION['success']) . '</div>';
            unset($_SESSION['success']);
        } elseif (isset($_SESSION['error'])) {
            echo '<div class="alert alert-error">' . htmlspecialchars($_SESSION['error']) . '</div>';
            unset($_SESSION['error']);
        } elseif (isset($_SESSION['info'])) {
            echo '<div class="alert alert-info">' . htmlspecialchars($_SESSION['info']) . '</div>';
            unset($_SESSION['info']);
        }
    } else {
        echo '<div class="alert alert-' . htmlspecialchars($tipo) . '">' . htmlspecialchars($mensaje) . '</div>';
    }
}

/**
 * Sanitizar entrada de datos
 */
function sanitizar($data) {
    if (is_array($data)) {
        return array_map('sanitizar', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Validar formato de cédula ecuatoriana (opcional, básico)
 */
function validarCedula($cedula) {
    // Eliminar guiones y espacios
    $cedula = preg_replace('/[-\s]/', '', $cedula);
    
    // Verificar que solo contenga números
    if (!ctype_digit($cedula)) {
        return false;
    }
    
    // Longitud típica de cédula ecuatoriana (10 dígitos)
    if (strlen($cedula) < 10 || strlen($cedula) > 13) {
        return false;
    }
    
    return true;
}

/**
 * Formatear fecha para mostrar
 */
function formatearFecha($fecha, $formato = 'd/m/Y') {
    if (empty($fecha)) {
        return '';
    }
    $datetime = new DateTime($fecha);
    return $datetime->format($formato);
}

/**
 * Formatear fecha con día de la semana
 */
function formatearFechaCompleta($fecha) {
    if (empty($fecha)) {
        return '';
    }
    $dias = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
    $meses = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 
              'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
    
    $datetime = new DateTime($fecha);
    $diaSemana = $dias[$datetime->format('w')];
    $dia = $datetime->format('d');
    $mes = $meses[$datetime->format('n') - 1];
    $anio = $datetime->format('Y');
    
    return "$diaSemana, $dia de $mes de $anio";
}

/**
 * Redirigir con mensaje
 */
function redirigirConMensaje($url, $tipo, $mensaje) {
    $_SESSION[$tipo] = $mensaje;
    header('Location: ' . $url);
    exit;
}

/**
 * Verificar si es una petición AJAX
 */
function esAjax() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
}

/**
 * Responder en formato JSON
 */
function responderJSON($datos, $codigo = 200) {
    http_response_code($codigo);
    header('Content-Type: application/json');
    echo json_encode($datos);
    exit;
}

/**
 * Obtener el rol en texto legible
 */
function obtenerNombreRol($rolId) {
    $roles = [
        1 => 'Analista de Talento Humano',
        2 => 'Jefe de Servicio'
    ];
    return $roles[$rolId] ?? 'Desconocido';
}

/**
 * Calcular cupos asignados para un día
 */
function obtenerCuposAsignados($diaId) {
    try {
        $db = getDB();
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM asignaciones 
                              WHERE dia_jornada_id = :dia_id AND estado = 'confirmado'");
        $stmt->execute([':dia_id' => $diaId]);
        $resultado = $stmt->fetch();
        return $resultado['total'] ?? 0;
    } catch (PDOException $e) {
        error_log("Error obteniendo cupos asignados: " . $e->getMessage());
        return 0;
    }
}

/**
 * Verificar si un empleado ya tiene asignación confirmada
 */
function empleadoTieneAsignacion($empleadoId) {
    try {
        $db = getDB();
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM asignaciones 
                              WHERE empleado_id = :empleado_id AND estado = 'confirmado'");
        $stmt->execute([':empleado_id' => $empleadoId]);
        $resultado = $stmt->fetch();
        return $resultado['total'] > 0;
    } catch (PDOException $e) {
        error_log("Error verificando asignación: " . $e->getMessage());
        return false;
    }
}

/**
 * Obtener información completa de un empleado
 */
function obtenerEmpleado($id) {
    try {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM empleados WHERE id = :id AND activo = TRUE");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Error obteniendo empleado: " . $e->getMessage());
        return false;
    }
}

/**
 * Obtener empleado por cédula
 */
function obtenerEmpleadoPorCedula($cedula) {
    try {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM empleados WHERE cedula = :cedula AND activo = TRUE");
        $stmt->execute([':cedula' => $cedula]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Error obteniendo empleado por cédula: " . $e->getMessage());
        return false;
    }
}

/**
 * Obtener todos los días activos
 */
function obtenerDiasActivos() {
    try {
        $db = getDB();
        $stmt = $db->query("SELECT * FROM dias_jornada WHERE activo = TRUE ORDER BY fecha ASC");
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error obteniendo días: " . $e->getMessage());
        return [];
    }
}

/**
 * Obtener un día específico
 */
function obtenerDia($id) {
    try {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM dias_jornada WHERE id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Error obteniendo día: " . $e->getMessage());
        return false;
    }
}
?>
