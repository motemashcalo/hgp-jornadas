/**
 * JavaScript principal para Jornadas de Integración
 * Hospital General Puyo
 */

document.addEventListener('DOMContentLoaded', function() {
    // Auto-ocultar alertas después de 5 segundos
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            alert.style.transition = 'opacity 0.5s ease';
            setTimeout(() => alert.remove(), 500);
        }, 5000);
    });

    // Confirmación para eliminaciones
    const deleteButtons = document.querySelectorAll('.btn-delete, .btn-danger[data-confirm]');
    deleteButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            const message = this.getAttribute('data-confirm') || '¿Está seguro de realizar esta acción?';
            if (!confirm(message)) {
                e.preventDefault();
                return false;
            }
        });
    });

    // Validación de formularios
    const forms = document.querySelectorAll('form[data-validate]');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const requiredFields = form.querySelectorAll('[required]');
            let isValid = true;

            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    field.classList.add('error');
                    field.style.borderColor = '#e53e3e';
                } else {
                    field.classList.remove('error');
                    field.style.borderColor = '#e2e8f0';
                }
            });

            if (!isValid) {
                e.preventDefault();
                alert('Por favor complete todos los campos requeridos');
            }
        });
    });

    // Búsqueda en tablas
    const searchInputs = document.querySelectorAll('[data-table-search]');
    searchInputs.forEach(input => {
        input.addEventListener('keyup', function() {
            const tableId = this.getAttribute('data-table-search');
            const table = document.getElementById(tableId);
            if (!table) return;

            const filter = this.value.toUpperCase();
            const tr = table.getElementsByTagName('tr');

            for (let i = 1; i < tr.length; i++) {
                let visible = false;
                const td = tr[i].getElementsByTagName('td');
                
                for (let j = 0; j < td.length; j++) {
                    if (td[j]) {
                        const txtValue = td[j].textContent || td[j].innerText;
                        if (txtValue.toUpperCase().indexOf(filter) > -1) {
                            visible = true;
                            break;
                        }
                    }
                }
                
                tr[i].style.display = visible ? '' : 'none';
            }
        });
    });

    // Prevenir doble envío de formularios
    const submitButtons = document.querySelectorAll('button[type="submit"], input[type="submit"]');
    submitButtons.forEach(button => {
        button.addEventListener('click', function() {
            const form = this.closest('form');
            if (form) {
                form.addEventListener('submit', function() {
                    this.classList.add('submitting');
                    const buttons = form.querySelectorAll('button[type="submit"], input[type="submit"]');
                    buttons.forEach(btn => {
                        btn.disabled = true;
                        if (btn.tagName === 'BUTTON') {
                            btn.innerHTML = 'Procesando...';
                        }
                    });
                });
            }
        });
    });

    // Actualización dinámica de cupos disponibles
    const diaSelects = document.querySelectorAll('#dia_jornada_id, select[name="dia_jornada_id"]');
    diaSelects.forEach(select => {
        select.addEventListener('change', function() {
            const option = this.options[this.selectedIndex];
            const cuposDisponibles = option.getAttribute('data-cupos-disponibles');
            const cuposTotales = option.getAttribute('data-cupos-totales');
            
            const displayElement = document.getElementById('cupos-display');
            if (displayElement && cuposDisponibles !== null) {
                displayElement.textContent = `Cupos disponibles: ${cuposDisponibles} de ${cuposTotales}`;
                
                if (parseInt(cuposDisponibles) <= 0) {
                    displayElement.classList.add('alert-error');
                } else {
                    displayElement.classList.remove('alert-error');
                }
            }
        });
    });

    // Carga AJAX de empleados por cédula
    const cedulaInputs = document.querySelectorAll('#cedula_busqueda, input[name="cedula"]');
    cedulaInputs.forEach(input => {
        input.addEventListener('blur', function() {
            const cedula = this.value.trim();
            if (cedula.length >= 10) {
                buscarEmpleadoPorCedula(cedula);
            }
        });
    });
});

/**
 * Buscar empleado por cédula mediante AJAX
 */
function buscarEmpleadoPorCedula(cedula) {
    fetch('api/buscar_empleado.php?cedula=' + encodeURIComponent(cedula))
        .then(response => response.json())
        .then(data => {
            if (data.success && data.empleado) {
                mostrarInfoEmpleado(data.empleado);
            } else {
                mostrarError('Empleado no encontrado en la nómina');
            }
        })
        .catch(error => {
            console.error('Error:', error);
        });
}

/**
 * Mostrar información del empleado encontrado
 */
function mostrarInfoEmpleado(empleado) {
    const infoDiv = document.getElementById('empleado-info');
    if (infoDiv) {
        infoDiv.innerHTML = `
            <div class="alert alert-info">
                <strong>Empleado encontrado:</strong><br>
                Nombre: ${empleado.nombres}<br>
                Puesto: ${empleado.puesto}
            </div>
        `;
        infoDiv.style.display = 'block';
    }
}

/**
 * Mostrar mensaje de error
 */
function mostrarError(mensaje) {
    const infoDiv = document.getElementById('empleado-info');
    if (infoDiv) {
        infoDiv.innerHTML = `<div class="alert alert-error">${mensaje}</div>`;
        infoDiv.style.display = 'block';
    }
}

/**
 * Exportar tabla a CSV
 */
function exportarTablaCSV(tablaId, nombreArchivo) {
    const tabla = document.getElementById(tablaId);
    if (!tabla) return;

    let csv = [];
    const rows = tabla.querySelectorAll('tr');

    rows.forEach(row => {
        const cols = row.querySelectorAll('td, th');
        const rowData = [];
        
        cols.forEach(col => {
            rowData.push('"' + col.innerText.replace(/"/g, '""') + '"');
        });
        
        csv.push(rowData.join(','));
    });

    const csvContent = csv.join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    
    if (link.download !== undefined) {
        const url = URL.createObjectURL(blob);
        link.setAttribute('href', url);
        link.setAttribute('download', nombreArchivo + '.csv');
        link.style.visibility = 'hidden';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }
}

/**
 * Imprimir listado
 */
function imprimirListado(areaId) {
    const area = document.getElementById(areaId);
    if (!area) return;

    const ventana = window.open('', '_blank');
    ventana.document.write('<html><head><title>Listado</title>');
    ventana.document.write('<style>');
    ventana.document.write('body { font-family: Arial, sans-serif; padding: 20px; }');
    ventana.document.write('table { width: 100%; border-collapse: collapse; }');
    ventana.document.write('th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }');
    ventana.document.write('th { background-color: #2c5282; color: white; }');
    ventana.document.write('</style>');
    ventana.document.write('</head><body>');
    ventana.document.write(area.innerHTML);
    ventana.document.write('</body></html>');
    ventana.document.close();
    ventana.print();
}
