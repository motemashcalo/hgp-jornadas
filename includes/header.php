<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle ?? 'Jornadas de Integración - Hospital General Puyo'; ?></title>
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>
    <header class="header">
        <div class="container header-content">
            <div class="logo">
                <h1>🏥 Jornadas de Integración</h1>
                <p>Hospital General Puyo</p>
            </div>
            
            <?php if (isAuthenticated()): ?>
            <nav class="nav">
                <ul>
                    <li><a href="index.php">Inicio</a></li>
                    
                    <?php if (isAnalista()): ?>
                        <li><a href="dias_jornada.php">Días y Cupos</a></li>
                        <li><a href="nomina.php">Nómina</a></li>
                        <li><a href="asignaciones.php">Asignaciones</a></li>
                        <li><a href="reportes.php">Reportes</a></li>
                    <?php elseif (isJefe()): ?>
                        <li><a href="asignar_cupo.php">Asignar Cupo</a></li>
                        <li><a href="listados.php">Listados</a></li>
                    <?php endif; ?>
                    
                    <li class="user-menu">
                        <span class="user-info">
                            <?php echo htmlspecialchars($_SESSION['nombres'] . ' ' . $_SESSION['apellidos']); ?>
                            <small>(<?php echo obtenerNombreRol($_SESSION['rol_id']); ?>)</small>
                        </span>
                        <a href="logout.php" class="btn btn-small btn-danger">Cerrar Sesión</a>
                    </li>
                </ul>
            </nav>
            <?php endif; ?>
        </div>
    </header>

    <main class="main-content">
        <div class="container">
            <?php mostrarMensaje(); ?>
