<?php
require_once '../conexion.php';

// Obtener parámetros de búsqueda y ordenamiento
$busqueda = $_GET['busqueda'] ?? '';
$orden = $_GET['orden'] ?? 'fecha_creacion DESC';
$direccion = $_GET['direccion'] ?? 'DESC';

// Validar el campo de ordenamiento
$camposPermitidos = ['id', 'ip_equipo', 'usuario_asignado', 'area', 'activo', 'fecha_creacion'];
$ordenPartes = explode(' ', $orden);
$campoOrden = in_array($ordenPartes[0], $camposPermitidos) ? $ordenPartes[0] : 'fecha_creacion';
$direccion = strtoupper($direccion) === 'ASC' ? 'ASC' : 'DESC';
$orden = "$campoOrden $direccion";

// Construir la consulta con búsqueda
$sql = "SELECT * FROM equipos WHERE 
        ip_equipo LIKE :busqueda OR 
        usuario_asignado LIKE :busqueda OR 
        area LIKE :busqueda 
        ORDER BY $orden";
$stmt = $conn->prepare($sql);
$paramBusqueda = '%' . $busqueda . '%';
$stmt->bindParam(':busqueda', $paramBusqueda);
$stmt->execute();
$equipos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener el total de registros (para el contador)
$totalRegistros = count($equipos);

// Mensajes de éxito o error
$mensaje = $_GET['mensaje'] ?? null;
$error = $_GET['error'] ?? null;
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lista de Equipos Infancia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --color-primary: #0b2c4d;
            --color-primary-light: #0b2c4d;;
            --color-primary-dark:rgb(20, 75, 131);
            --color-accent: #00b0ff;
            --color-text: #333333;
            --color-light: #f8f9fa;
        }
        
        body {
            background-color: #f5f7ff;
            color: var(--color-text);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .navbar-custom {
            background-color: var(--color-primary);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        
        .navbar-custom .navbar-brand {
            color: white;
            font-weight: 600;
        }
        
        .card-custom {
            border: none;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            height: max-content;
        }
        
        .card-header-custom {
            background-color: var(--color-primary);
            color: white;
            padding: 1.25rem;
        }
        
        .btn-primary-custom {
            background-color: var(--color-primary);
            border-color: var(--color-primary);
            transition: all 0.3s ease;
            color: white;
        }
        
        .btn-primary-custom:hover {
            background-color: var(--color-primary-dark);
            border-color: var(--color-primary-dark);
            transform: translateY(-2px);
            color: white;
        }
        
        .btn-outline-custom {
            color: var(--color-primary);
            border-color: var(--color-primary);
        }
        
        .btn-outline-custom:hover {
            background-color: var(--color-primary);
            color: white;
        }
        
        .table-container {
            max-height: 52vh;
            overflow-y: auto;
            border-radius: 8px;
        }
        
        .table thead th {
            position: sticky;
            top: 0;
            background-color: var(--color-primary);
            color: white;
            z-index: 10;
        }
        
        .table-hover tbody tr:hover {
            background-color: rgba(26, 35, 126, 0.05);
        }
        
        .badge-custom {
            background-color: var(--color-primary-light);
            font-weight: 500;
        }
        
        .filtros {
            background-color: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.05);
        }
        
        .form-control, .form-select {
            border-radius: 6px;
            border: 1px solid #ddd;
            padding: 10px 15px;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--color-primary-light);
            box-shadow: 0 0 0 0.25rem rgba(26, 35, 126, 0.15);
        }
        
        .status-active {
            color: #28a745;
            font-weight: 500;
        }
        
        .status-inactive {
            color: #dc3545;
            font-weight: 500;
        }
        
        .action-btn {
            padding: 5px 10px;
            border-radius: 5px;
            transition: all 0.2s ease;
        }
        
        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }
        
        .modal-header {
            background-color: var(--color-primary);
            color: white;
        }
        
        .pagination .page-item.active .page-link {
            background-color: var(--color-primary);
            border-color: var(--color-primary);
        }
        
        .pagination .page-link {
            color: var(--color-primary);
        }
        
        .search-icon {
            position: absolute;
            top: 50%;
            right: 15px;
            transform: translateY(-50%);
            color: var(--color-primary-light);
        }
        
        @media (max-width: 768px) {
            .table-container {
                max-height: none;
                overflow-y: visible;
            }
        }
        /*-------- navbar--------*/
        /* Estilos para las tarjetas de datos */
        :root {
            --sunarp-blue: #0b2c4d;
            --sunarp-light-blue: #e9f0f8;
            --sunarp-dark: #343a40;
        }
        .data-card {
            transition: all 0.3s;
            height: 100%;
        }

        .data-card:hover {
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
        }

        /* Estilos para animar la transición del spinner */
        .search-spinner {
            display: none;
            animation: spin 1s linear infinite;
        }

        .nav-link.active {
            font-weight: 600;
            color: var(--sunarp-blue) !important;
            border-bottom: 2px solid var(--sunarp-blue);
        }
    </style>
    <!-- Custom CSS -->
    <link href="../styles.css" rel="stylesheet">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="container-fluid mt-4 card">
        <div class="main-header">
            <div class="header-content">
                <h1 class="header-title">
                    <i class="bi bi-gear-wide-connected"></i>
                    Control de Versiones de Sistemas
                </h1>
                <div class="header-subtitle">Gestión integral de áreas y sistemas</div>
            </div>
        </div>
                <!-- Navbar -->
                <nav class="navbar navbar-expand-lg navbar-light bg-white sticky-top">
                    <div class="">
                        <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                            data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false"
                            aria-label="Toggle navigation">
                            <span class="navbar-toggler-icon"></span>
                        </button>
                        <div class="collapse navbar-collapse" id="navbarSupportedContent">
                            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                                <a class="navbar-brand d-flex align-items-center" href="">
                                    <img src="../IMG\logo.png" alt="SUNARP" height="40" class="me-2">
                                </a>
                                <li class="nav-item">
                                    <a class="nav-link active" aria-current="page" href="http://172.20.106.150:8085/CONTROL_DE_VERSIONES/equipos/index.php">
                                        <i class="bi bi-pc-display"></i> Equipos Infancia
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" aria-current="page" href="http://172.20.106.150:8085/CONTROL_DE_VERSIONES/Sistemas_area/index.php">
                                        <i class="bi bi-card-list"></i> Sistemas por área
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <button class="nav-link btn" onclick="window.location.href='../Version_sistema/Version_sistema.php'">
                                        <i class="bi bi-server"></i> Version Sistemas en el servidor
                                    </button>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link " aria-current="page" href="../control_versiones.php">
                                        <i class="bi bi-card-list"></i> Reporte Version sistemas
                                    </a>
                                </li>
                            </ul>
                            
                        </div>
                    </div>
                </nav>
            </div>

        </div>
    </div>
    
    <div class="container mb-5">
        <!-- Tarjeta principal -->
        <div class="card card-custom mb-4">
            <div class="card-header card-header-custom">
                <div class="d-flex justify-content-between align-items-center">
                    <h2 class="h5 mb-0"><i class="bi bi-list-check me-2"></i>Lista de Equipos</h2>
                    <span class="badge badge-custom rounded-pill">
                        <i class="bi bi-archive me-1"></i> Total: <?= $totalRegistros ?>
                    </span>
                </div>
            </div>
            
            <div class="card-body">
                <?php if ($mensaje): ?>
                    <div class="alert alert-success alert-dismissible fade show d-flex align-items-center" role="alert">
                        <i class="bi bi-check-circle-fill me-2"></i>
                        <div><?= htmlspecialchars($mensaje) ?></div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        <div><?= htmlspecialchars($error) ?></div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                
                <!-- Filtros -->
                <div class="filtros mb-4">
                    <form method="GET" class="row g-3 align-items-end">
                        <div class="col-md-5 position-relative">
                            <label for="busqueda" class="form-label">Buscar equipos</label>
                            <input type="text" class="form-control ps-4" id="busqueda" name="busqueda" 
                                   placeholder="IP, usuario o área..." value="<?= htmlspecialchars($busqueda) ?>">
                            <i class="bi bi-search search-icon"></i>
                        </div>
                        <div class="col-md-3">
                            <label for="orden" class="form-label">Ordenar por</label>
                            <select class="form-select" id="orden" name="orden">
                                <option value="fecha_creacion" <?= $campoOrden === 'fecha_creacion' ? 'selected' : '' ?>>Fecha Creación</option>
                                <option value="ip_equipo" <?= $campoOrden === 'ip_equipo' ? 'selected' : '' ?>>IP Equipo</option>
                                <option value="usuario_asignado" <?= $campoOrden === 'usuario_asignado' ? 'selected' : '' ?>>Usuario</option>
                                <option value="area" <?= $campoOrden === 'area' ? 'selected' : '' ?>>Área</option>
                                <option value="activo" <?= $campoOrden === 'activo' ? 'selected' : '' ?>>Estado</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="direccion" class="form-label">Dirección</label>
                            <select class="form-select" id="direccion" name="direccion">
                                <option value="DESC" <?= $direccion === 'DESC' ? 'selected' : '' ?>>Descendente</option>
                                <option value="ASC" <?= $direccion === 'ASC' ? 'selected' : '' ?>>Ascendente</option>
                            </select>
                        </div>
                        <div class="col-md-2 d-grid">
                            <button type="submit" class="btn btn-primary-custom">
                                <i class="bi bi-funnel me-1"></i> Filtrar
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Botón de agregar y tabla -->
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <button class="btn btn-primary-custom" data-bs-toggle="modal" data-bs-target="#agregarEquipoModal">
                        <i class="bi bi-plus-circle me-1"></i> Agregar Equipo
                    </button>
                    
                    <div class="text-muted small">
                        Mostrando <?= count($equipos) ?> de <?= $totalRegistros ?> registros
                    </div>
                </div>
                
                <div class="table-container border">
                    <table class="table table-hover table-striped mb-0">
                        <thead>
                            <tr>
                                <th><i class="bi bi-pc-display-horizontal"></i> IP del Equipo</th>
                                <th><i class="bi bi-person-fill"></i> Usuario</th>
                                <th><i class="bi bi-buildings-fill"></i> Área</th>
                                <th><i class="bi bi-check-circle-fill"></i> Estado</th>
                                <th><i class="bi bi-calendar-event-fill"></i> Fecha Creación</th>
                                <th class="text-end"><i class="bi bi-wrench"></i> Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($equipos as $equipo): ?>
                            <tr>
                                <td>
                                    <span class="bg-primary bg-opacity-10 text-primary">
                                        <?= htmlspecialchars($equipo['ip_equipo']) ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($equipo['usuario_asignado']) ?></td>
                                <td><?= htmlspecialchars($equipo['area']) ?></td>
                                <td>
                                    <?php if ($equipo['activo']): ?>
                                        <span class="status-active"><i class="bi bi-check-circle-fill me-1"></i>Activo</span>
                                    <?php else: ?>
                                        <span class="status-inactive"><i class="bi bi-x-circle-fill me-1"></i>Inactivo</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= date('d/m/Y', strtotime($equipo['fecha_creacion'])) ?></td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-outline-custom action-btn btn-editar me-1" 
                                        data-id="<?= $equipo['id'] ?>"
                                        data-ip="<?= htmlspecialchars($equipo['ip_equipo']) ?>"
                                        data-usuario="<?= htmlspecialchars($equipo['usuario_asignado']) ?>"
                                        data-area="<?= htmlspecialchars($equipo['area']) ?>"
                                        data-activo="<?= $equipo['activo'] ?>"
                                        data-bs-toggle="modal" 
                                        data-bs-target="#editarEquipoModal">
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                    <a href="eliminar_equipo.php?id=<?= $equipo['id'] ?>" 
                                       class="btn btn-sm btn-danger action-btn" 
                                       onclick="return confirm('¿Estás seguro de eliminar este equipo?')">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal para agregar nuevo equipo -->
    <div class="modal fade" id="agregarEquipoModal" tabindex="-1" aria-labelledby="agregarEquipoModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Agregar Equipo</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="agregar_equipo.php" method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="ip_equipo" class="form-label">IP del Equipo</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-laptop"></i></span>
                                <input type="text" class="form-control" id="ip_equipo" name="ip_equipo" required 
                                       pattern="^((25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)\.){3}(25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)$" 
                                       placeholder="Ej: 192.168.1.1">
                            </div>
                            <div class="form-text">Ingrese una dirección IP válida</div>
                        </div>
                        <div class="mb-3">
                            <label for="usuario_asignado" class="form-label">Usuario Asignado</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-person"></i></span>
                                <input type="text" class="form-control" id="usuario_asignado" name="usuario_asignado" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="area" class="form-label">Área</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-building"></i></span>
                                <input type="text" class="form-control" id="area" name="area" required>
                            </div>
                        </div>
                        <div class="mb-3 form-check form-switch">
                            <input type="checkbox" class="form-check-input" id="activo" name="activo" checked>
                            <label class="form-check-label" for="activo">Equipo Activo</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary-custom">
                            <i class="bi bi-save me-1"></i> Guardar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Modal para editar equipo -->
    <div class="modal fade" id="editarEquipoModal" tabindex="-1" aria-labelledby="editarEquipoModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="editar_equipo.php" method="POST" id="formEditarEquipo">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Editar Equipo</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="id" id="edit_id">
                        <div class="mb-3">
                            <label for="edit_ip_equipo" class="form-label">IP del Equipo</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-laptop"></i></span>
                                <input type="text" class="form-control" name="ip_equipo" id="edit_ip_equipo" required 
                                pattern="^((25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)\.){3}(25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)$"
                                title="Ingrese una dirección IP válida">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="edit_usuario_asignado" class="form-label">Usuario Asignado</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-person"></i></span>
                                <input type="text" class="form-control" name="usuario_asignado" id="edit_usuario_asignado" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="edit_area" class="form-label">Área</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-building"></i></span>
                                <input type="text" class="form-control" name="area" id="edit_area" required>
                            </div>
                        </div>
                        <div class="mb-3 form-check form-switch">
                            <input type="checkbox" class="form-check-input" name="activo" id="edit_activo">
                            <label class="form-check-label" for="edit_activo">Equipo Activo</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary-custom">
                            <i class="bi bi-save me-1"></i> Actualizar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-cierre de alertas después de 5 segundos
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);

        // Configuración del modal de edición
        document.querySelectorAll('.btn-editar').forEach(btn => {
            btn.addEventListener('click', () => {
                document.getElementById('edit_id').value = btn.dataset.id;
                document.getElementById('edit_ip_equipo').value = btn.dataset.ip;
                document.getElementById('edit_usuario_asignado').value = btn.dataset.usuario;
                document.getElementById('edit_area').value = btn.dataset.area;
                document.getElementById('edit_activo').checked = btn.dataset.activo === "1";
            });
        });
        
        // Validación de IP antes de enviar formulario
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function(e) {
                const ipInput = this.querySelector('input[pattern*="25[0-5]"]');
                if (ipInput) {
                    const ipPattern = new RegExp(ipInput.pattern);
                    if (!ipPattern.test(ipInput.value)) {
                        e.preventDefault();
                        alert('Por favor ingrese una dirección IP válida');
                        ipInput.focus();
                    }
                }
            });
        });
    </script>
</body>
</html>