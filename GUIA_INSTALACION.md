# Sistema de Gestión de Jornadas de Integración - Hospital General Puyo

## Descripción
Aplicación web para la gestión de inscripciones y asignación de cupos en las "Jornadas de Integración del Hospital General Puyo". La aplicación permite controlar la participación del personal de la institución con roles diferenciados y validaciones de negocio.

## Requisitos Técnicos

- **Backend:** PHP 8.0 o superior
- **Base de datos:** MySQL 5.7+ o MariaDB 10.3+
- **Servidor web:** Apache o Nginx
- **Extensiones PHP requeridas:** PDO, pdo_mysql, mbstring, json

## Instalación

### Paso 1: Clonar o copiar los archivos
Copie todos los archivos del proyecto al directorio de su servidor web (ej: `/var/www/html/jornadas` o `htdocs/jornadas`).

### Paso 2: Crear la base de datos
1. Acceda a phpMyAdmin o cliente MySQL
2. Ejecute el script SQL ubicado en `database/schema.sql`
3. Esto creará la base de datos `jornadas_integracion` con todas las tablas necesarias

```bash
mysql -u root -p < database/schema.sql
```

### Paso 3: Configurar la conexión a la base de datos
Edite el archivo `config/database.php` y actualice las credenciales según su entorno:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'jornadas_integracion');
define('DB_USER', 'su_usuario');
define('DB_PASS', 'su_contraseña');
define('DB_CHARSET', 'utf8mb4');
```

### Paso 4: Configurar permisos de carpetas
Asegúrese de que las carpetas `uploads/` y `exports/` tengan permisos de escritura:

```bash
chmod 755 uploads exports
chown www-data:www-data uploads exports  # Para Apache en Ubuntu/Debian
```

### Paso 5: Acceder a la aplicación
Abra su navegador y navegue a la URL de instalación:
- Local: `http://localhost/jornadas/`
- Servidor: `http://sudominio.com/jornadas/`

## Usuarios por Defecto

La aplicación incluye dos usuarios preconfigurados:

| Rol | Usuario | Contraseña | Permisos |
|-----|---------|------------|----------|
| Analista de Talento Humano | `analista` | `admin123` | Gestión completa del sistema |
| Jefe de Servicio | `jefe` | `jefe123` | Asignación de cupos y listados |

**Importante:** Cambie las contraseñas por defecto después de la primera instalación.

## Roles y Permisos

### Analista de Talento Humano
- ✅ Crear, editar y eliminar días de jornada
- ✅ Definir cantidad de cupos por día
- ✅ Cargar nómina de empleados desde CSV
- ✅ Editar y eliminar asignaciones existentes
- ✅ Ver reportes y estadísticas
- ✅ Generar listados de asistencia

### Jefe de Servicio
- ✅ Asignar cupos a servidores públicos
- ✅ Verificar disponibilidad de cupos por día
- ✅ Consultar listados de asistencia por día
- ✅ Exportar reportes a CSV
- ❌ No puede modificar días o cupos
- ❌ No puede cargar nómina

## Reglas de Negocio Implementadas

1. **Gestión de cupos por día:**
   - Solo el Analista puede definir/modificar/eliminar días y cupos
   - No se permiten asignaciones si la capacidad diaria está completa

2. **Carga de nómina:**
   - Archivo CSV con campos: CEDULA, NOMBRES, PUESTO (obligatorios)
   - Opcionales: DEPARTAMENTO, EMAIL, TELEFONO
   - La nómina debe estar cargada antes de asignar cupos

3. **Asignación de cupos:**
   - Solo el Jefe de Servicio puede asignar cupos
   - Un empleado solo puede tener UN día asignado
   - Validación de existencia del empleado en nómina

4. **Edición y eliminación:**
   - Solo el Analista puede editar/eliminar asignaciones
   - Se requiere cupo disponible en el día de destino

## Estructura de Archivos

```
/workspace
├── config/
│   └── database.php          # Configuración de BD
├── includes/
│   ├── auth.php              # Autenticación y roles
│   ├── functions.php         # Funciones helper
│   ├── header.php            # Cabecera común
│   └── footer.php            # Pie de página común
├── assets/
│   ├── css/
│   │   └── styles.css        # Estilos CSS
│   └── js/
│       └── main.js           # JavaScript principal
├── api/
│   └── buscar_empleado.php   # API búsqueda AJAX
├── database/
│   └── schema.sql            # Script de creación de BD
├── uploads/
│   └── plantilla_nomina.csv  # Plantilla CSV ejemplo
├── index.php                 # Dashboard principal
├── login.php                 # Página de login
├── logout.php                # Cerrar sesión
├── dias_jornada.php          # Gestión de días (Analista)
├── nomina.php                # Carga de nómina (Analista)
├── asignaciones.php          # Gestión de asignaciones (Analista)
├── asignar_cupo.php          # Asignar cupo (Jefe)
├── listados.php              # Listados de asistencia
└── reportes.php              # Reportes y estadísticas (Analista)
```

## Formato del Archivo CSV para Nómina

El archivo CSV debe seguir este formato:

```csv
CEDULA,NOMBRES,PUESTO,DEPARTAMENTO,EMAIL,TELEFONO
1750000001,Juan Pérez,Médico General,Emergencia,juan@hospital.gob.ec,0991234567
1750000002,María González,Enfermera Jefe,Pediatría,maria@hospital.gob.ec,0991234568
```

**Campos obligatorios:** CEDULA, NOMBRES, PUESTO
**Campos opcionales:** DEPARTAMENTO, EMAIL, TELEFONO

## Características de Seguridad

- ✅ Autenticación con contraseñas hasheadas (bcrypt)
- ✅ Control de acceso basado en roles (RBAC)
- ✅ Protección contra inyección SQL (PDO con prepared statements)
- ✅ Sanitización de entradas XSS
- ✅ Auditoría de acciones del sistema
- ✅ Sesiones seguras

## Pruebas Básicas

### Caso 1: Login correcto
1. Ir a `login.php`
2. Ingresar usuario: `analista`, contraseña: `admin123`
3. Debe redirigir al dashboard

### Caso 2: Crear día de jornada (Analista)
1. Ir a "Días y Cupos"
2. Completar formulario con fecha, descripción y cupos
3. Guardar y verificar que aparece en la tabla

### Caso 3: Cargar nómina (Analista)
1. Ir a "Nómina"
2. Subir archivo CSV con el formato correcto
3. Verificar mensaje de éxito y empleados en tabla

### Caso 4: Asignar cupo (Jefe)
1. Ir a "Asignar Cupo"
2. Ingresar cédula de empleado existente
3. Seleccionar día con cupos disponibles
4. Guardar y verificar asignación

### Caso 5: Validar duplicidad
1. Intentar asignar mismo empleado a otro día
2. Debe mostrar error: "Empleado ya tiene un cupo asignado"

### Caso 6: Validar cupos completos
1. Llenar todos los cupos de un día
2. Intentar nueva asignación
3. Debe mostrar error: "No hay cupos disponibles"

## Solución de Problemas

### Error de conexión a la base de datos
- Verificar credenciales en `config/database.php`
- Asegurar que el servicio MySQL esté corriendo
- Confirmar que la base de datos fue creada

### Error al cargar CSV
- Verificar formato del archivo (debe ser CSV real, no Excel guardado como CSV)
- Confirmar que los encabezados coinciden exactamente
- Revisar permisos de la carpeta `uploads/`

### Error de permisos
```bash
chmod -R 755 /ruta/al/proyecto
chown -R www-data:www-data /ruta/al/proyecto
```

## Soporte y Mantenimiento

Para actualizaciones o soporte técnico, contacte al departamento de Talento Humano del Hospital General Puyo.

---

**Versión:** 1.0.0  
**Fecha:** 2024  
**Desarrollado para:** Hospital General Puyo - Talento Humano
