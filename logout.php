<?php
/**
 * Cerrar sesión
 * Jornadas de Integración - Hospital General Puyo
 */

require_once 'includes/auth.php';

// Registrar auditoría antes de cerrar sesión
if (isAuthenticated()) {
    registrarAuditoria(getCurrentUserId(), 'LOGOUT', 'usuarios', getCurrentUserId(), 'Cierre de sesión');
}

logoutUser();
header('Location: login.php');
exit;
?>
