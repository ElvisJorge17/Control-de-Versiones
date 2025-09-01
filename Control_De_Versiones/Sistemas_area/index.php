<?php
require_once '../conexion.php';
// Obtener todas las áreas con sus sistemas
$sql = "SELECT area, GROUP_CONCAT(sistema SEPARATOR '||') as sistemas 
        FROM area_sistemas 
        GROUP BY area 
        ORDER BY area ASC";
$stmt = $conn->query($sql);
$areas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Sistemas predefinidos
$sistemas_predefinidos = [
    'consulta_registral',
    'sgtd',
    'sir_rpv',
    'sir2',
    'scunac',
    'sprn',
    'fds',
    'SPR'
];

// Mensajes
$mensaje = $_GET['mensaje'] ?? null;
$error = $_GET['error'] ?? null;
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Áreas y Sistemas - SUNARP</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link href="../styles.css" rel="stylesheet">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="container-fluid mt-4 main-container">
        <div class="main-header">
            <div class="header-content">
                <h1 class="header-title">
                    <i class="bi bi-gear-wide-connected"></i>
                    Control de Versiones de Sistemas
                </h1>
                <div class="header-subtitle">Gestión integral de áreas y sistemas</div>
            </div>
        </div>
        
        <!-- Navbar (sin modificaciones) -->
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
                            <a class="nav-link" aria-current="page" href="http://172.20.106.150:8085/CONTROL_DE_VERSIONES/equipos/index.php">
                                <i class="bi bi-pc-display"></i> Equipos Infancia
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active " aria-current="page" href="http://172.20.106.150:8085/CONTROL_DE_VERSIONES/Sistemas_area/index.php">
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

    <div class="container mt-4">

        <!-- Header de sección -->
        <div class="section-header">
            <div class="section-info">
                <h2 class="section-title">
                    <i class="bi bi-layers"></i>
                    Áreas y Sistemas
                </h2>
                <p class="section-description">Administra las áreas organizacionales y sus sistemas asociados</p>
            </div>
            <button class="btn btn-primary btn-add-area" data-bs-toggle="modal" data-bs-target="#agregarAreaModal">
                <i class="bi bi-plus-lg"></i>
                <span>Agregar Área</span>
            </button>
        </div>

        <!-- Estadísticas rápidas -->
        <div class="stats-container">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="bi bi-building"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-number"><?= count($areas) ?></div>
                    <div class="stat-label">Áreas Registradas</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="bi bi-gear"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-number">
                        <?php 
                        $total_sistemas = 0;
                        foreach ($areas as $area) {
                            $total_sistemas += count(explode('||', $area['sistemas']));
                        }
                        echo $total_sistemas;
                        ?>
                    </div>
                    <div class="stat-label">Sistemas Activos</div>
                </div>
            </div>
        </div>

        <!-- Grid de áreas -->
        <div class="areas-grid">
            <?php foreach ($areas as $area): 
                $sistemas = explode('||', $area['sistemas']);
            ?>
                <div class="area-card">
                    <div class="area-header">
                        <div class="area-title">
                            <i class="bi bi-building-fill"></i>
                            <h3><?= htmlspecialchars($area['area']) ?></h3>
                        </div>
                        <div class="area-actions">
                            <button class="btn-action btn-edit" 
                                data-area="<?= htmlspecialchars($area['area']) ?>"
                                data-bs-toggle="modal" 
                                data-bs-target="#editarAreaModal"
                                title="Editar área">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <a href="eliminar_area.php?area=<?= urlencode($area['area']) ?>" 
                               class="btn-action btn-delete" 
                               onclick="return confirm('¿Estás seguro de eliminar esta área y todos sus sistemas?')"
                               title="Eliminar área">
                                <i class="bi bi-trash"></i>
                            </a>
                        </div>
                    </div>
                    
                    <div class="area-content">
                        <div class="sistemas-count">
                            <i class="bi bi-gear-wide"></i>
                            <span><?= count($sistemas) ?> sistema<?= count($sistemas) != 1 ? 's' : '' ?></span>
                        </div>
                        
                        <div class="sistemas-list">
                            <?php foreach ($sistemas as $sistema): ?>
                                <div class="sistema-item">
                                    <span class="sistema-name"><?= htmlspecialchars($sistema) ?></span>
                                    <a href="eliminar_sistema.php?area=<?= urlencode($area['area']) ?>&sistema=<?= urlencode($sistema) ?>" 
                                       class="sistema-remove"
                                       onclick="return confirm('¿Estás seguro de eliminar este sistema del área?')"
                                       title="Eliminar sistema">
                                        <i class="bi bi-x-lg"></i>
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <button class="btn-add-system" 
                            data-area="<?= htmlspecialchars($area['area']) ?>"
                            data-bs-toggle="modal" 
                            data-bs-target="#agregarSistemaModal">
                            <i class="bi bi-plus-lg"></i>
                            <span>Agregar Sistema</span>
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Modales -->
    
    <!-- Modal para agregar nueva área -->
    <div class="modal fade" id="agregarAreaModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content custom-modal">
                <div class="modal-header">
                    <div class="modal-title-container">
                        <i class="bi bi-plus-circle-fill"></i>
                        <h5 class="modal-title">Agregar Nueva Área</h5>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="agregar_area.php" method="POST">
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="nueva_area" class="form-label">Nombre del Área</label>
                            <input type="text" class="form-control" id="nueva_area" name="area" required 
                                   placeholder="Ingrese el nombre del área">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="bi bi-x-lg"></i>
                            Cancelar
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-lg"></i>
                            Guardar Área
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal para agregar sistema -->
    <div class="modal fade" id="agregarSistemaModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content custom-modal">
                <div class="modal-header">
                    <div class="modal-title-container">
                        <i class="bi bi-gear-fill"></i>
                        <h5 class="modal-title">Agregar Sistema</h5>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="agregar_sistema.php" method="POST">
                    <input type="hidden" name="area" id="modal_area">
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="sistema" class="form-label">Seleccionar Sistema</label>
                            <select class="form-select" id="sistema" name="sistema" required>
                                <option value="">Elija un sistema</option>
                                <?php foreach ($sistemas_predefinidos as $sistema): ?>
                                    <option value="<?= $sistema ?>"><?= $sistema ?></option>
                                <?php endforeach; ?>
                                <option value="otro">Otro (especificar)</option>
                            </select>
                        </div>
                        <div class="form-group" id="otro_sistema_container" style="display: none;">
                            <label for="otro_sistema" class="form-label">Sistema Personalizado</label>
                            <input type="text" class="form-control" id="otro_sistema" name="otro_sistema"
                                   placeholder="Especifique el nombre del sistema">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="bi bi-x-lg"></i>
                            Cancelar
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-lg"></i>
                            Agregar Sistema
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal para editar área -->
    <div class="modal fade" id="editarAreaModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content custom-modal">
                <div class="modal-header">
                    <div class="modal-title-container">
                        <i class="bi bi-pencil-square"></i>
                        <h5 class="modal-title">Editar Área</h5>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="editar_area.php" method="POST">
                    <input type="hidden" name="area_original" id="edit_area_original">
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="edit_area" class="form-label">Nombre del Área</label>
                            <input type="text" class="form-control" id="edit_area" name="area_nueva" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="bi bi-x-lg"></i>
                            Cancelar
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-lg"></i>
                            Actualizar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Alertas flotantes -->
        <div class="floating-alerts">
            <?php if ($mensaje): ?>
                <div class="alert alert-success alert-dismissible fade show floating-alert" role="alert">
                    <div class="alert-icon">
                        <i class="bi bi-check-circle-fill"></i>
                    </div>
                    <div class="alert-content">
                        <div class="alert-title">¡Éxito!</div>
                        <div class="alert-message"><?= htmlspecialchars($mensaje) ?></div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show floating-alert" role="alert">
                    <div class="alert-icon">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                    </div>
                    <div class="alert-content">
                        <div class="alert-title">Error</div>
                        <div class="alert-message"><?= htmlspecialchars($error) ?></div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
        </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="script.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Mostrar alertas con animación
        const alerts = document.querySelectorAll('.floating-alert');
        alerts.forEach((alert, index) => {
            setTimeout(() => {
                alert.classList.add('show');
            }, 100 * index);
            
            // Configurar auto-ocultar
            setTimeout(() => {
                alert.style.opacity = '0';
                setTimeout(() => {
                    alert.remove();
                }, 500);
            }, 3000 + (index * 300));
        });
        
        // Configurar el área cuando se hace clic en "Agregar Sistema"
        document.querySelectorAll('.btn-add-system').forEach(button => {
            button.addEventListener('click', function() {
                const area = this.getAttribute('data-area');
                document.getElementById('modal_area').value = area;
            });
        });

        // Configurar el área cuando se hace clic en "Editar Área"
        document.querySelectorAll('.btn-edit').forEach(button => {
            button.addEventListener('click', function() {
                const area = this.getAttribute('data-area');
                document.getElementById('edit_area_original').value = area;
                document.getElementById('edit_area').value = area;
            });
        });

        // Mostrar/ocultar campo para sistema personalizado
        document.getElementById('sistema').addEventListener('change', function() {
            const otroContainer = document.getElementById('otro_sistema_container');
            otroContainer.style.display = this.value === 'otro' ? 'block' : 'none';
        });
    });
</script>
</body>
</html>