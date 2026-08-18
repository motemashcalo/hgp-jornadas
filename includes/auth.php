<?php
/**
 * Sistema de Autenticación y Control de Acceso
 * Jornadas de Integración - Hospital General Puyo
 */

session_start();

/**
 * Verificar si el usuario está autenticado
 */
function isAuthenticated() {
    return isset($_SESSION['user_id']) && isset($_SESSION['username']);
}

/**
 * Verificar si el usuario tiene un rol específico
 */
function hasRole($role) {
    return isAuthenticated() && isset($_SESSION['rol']) && $_SESSION['rol'] === $role;
}

/**
 * Verificar si el usuario es Analista de Talento Humano
 */
function isAnalista() {
    return hasRole('analista');
}

/**
 * Verificar si el usuario es Jefe de Servicio
 */
function isJefe() {
    return hasRole('jefe');
}

/**
 * Obtener el ID del usuario actual
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Obtener el username del usuario actual
 */
function getCurrentUsername() {
    return $_SESSION['username'] ?? null;
}

/**
 * Obtener el rol del usuario actual
 */
function getCurrentUserRole() {
    return $_SESSION['rol'] ?? null;
}

/**
 * Redirigir al login si no está autenticado
 */
function requireAuth() {
    if (!isAuthenticated()) {
        header('Location: login.php');
        exit;
    }
}

/**
 * Redirigir si no tiene el rol requerido
 */
function requireRole($role) {
    requireAuth();
    if (!hasRole($role)) {
        $_SESSION['error'] = 'No tiene permisos para acceder a esta sección';
        header('Location: index.php');
        exit;
    }
}

/**
 * Redirigir si no es Analista
 */
function requireAnalista() {
    requireAuth();
    if (!isAnalista()) {
        $_SESSION['error'] = 'Solo el Analista de Talento Humano puede realizar esta acción';
        header('Location: index.php');
        exit;
    }
}

/**
 * Iniciar sesión de usuario
 */
function loginUser($user) {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['nombres'] = $user['nombres'];
    $_SESSION['apellidos'] = $user['apellidos'];
    $_SESSION['rol'] = $user['rol_nombre'];
    $_SESSION['rol_id'] = $user['rol_id'];
    
    // Registrar en auditoría
    registrarAuditoria($user['id'], 'LOGIN', 'usuarios', $user['id'], 'Inicio de sesión');
}

/**
 * Cerrar sesión de usuario
 */
function logoutUser() {
    session_unset();
    session_destroy();
    session_start(); // Reiniciar sesión para mensajes
}

/**
 * Registrar acción en la tabla de auditoría
 */
function registrarAuditoria($usuario_id, $accion, $tabla_afectada = null, $registro_id = null, $detalles = null) {
    try {
        $db = getDB();
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'CLI';
        
        $stmt = $db->prepare("INSERT INTO auditoria (usuario_id, accion, tabla_afectada, registro_id, detalles, ip_address) 
                              VALUES (:usuario_id, :accion, :tabla_afectada, :registro_id, :detalles, :ip_address)");
        
        $stmt->execute([
            ':usuario_id' => $usuario_id,
            ':accion' => $accion,
            ':tabla_afectada' => $tabla_afectada,
            ':registro_id' => $registro_id,
            ':detalles' => $detalles,
            ':ip_address' => $ip
        ]);
    } catch (PDOException $e) {
        error_log("Error en auditoría: " . $e->getMessage());
    }
}

/**
 * Validar credenciales de usuario
 */
function validarUsuario($username, $password) {
    try {
        $db = getDB();
        
        $stmt = $db->prepare("SELECT u.id, u.username, u.password, u.email, u.nombres, u.apellidos, 
                                     u.activo, r.id as rol_id, r.nombre as rol_nombre
                              FROM usuarios u
                              INNER JOIN roles r ON u.rol_id = r.id
                              WHERE u.username = :username AND u.activo = TRUE");
        
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            return $user;
        }
        
        return false;
    } catch (PDOException $e) {
        error_log("Error validando usuario: " . $e->getMessage());
        return false;
    }
}
?>
