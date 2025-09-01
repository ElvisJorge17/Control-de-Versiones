<?php
set_time_limit(1200);
// Configuración de conexión
$host = 'localhost';
$usuario = 'root';
$contrasena = '';
$base_datos = 'control_versiones';

$conexion = new mysqli($host, $usuario, $contrasena, $base_datos);
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}

// Manejo de actualización de fechas
$mensajes = [];
if (isset($_POST['actualizar_fechas'])) {
    $sql = "SELECT id, ruta_archivo, oficina FROM sistemas";
    $resultado = $conexion->query($sql);

    // Primero obtener todas las fechas de modificación de la oficina principal
    $fechas_principal = [];
    $sql_principal = "SELECT sistema, fecha_modificacion FROM sistemas WHERE oficina = 'Principal'";
    $result_principal = $conexion->query($sql_principal);
    while ($row = $result_principal->fetch_assoc()) {
        $fechas_principal[$row['sistema']] = $row['fecha_modificacion'];
    }

    while ($fila = $resultado->fetch_assoc()) {
        $id = $fila['id'];
        $ruta = $fila['ruta_archivo'];
        $oficina = $fila['oficina'];

        if (file_exists($ruta)) {
            $timestamp = filemtime($ruta);
            $fecha_mod = date('Y-m-d H:i:s', $timestamp);

            // Determinar estado comparando con la versión principal
            $estado = 'desconocido';
            $sistema = ''; // Necesitamos obtener el nombre del sistema
            
            // Obtenemos el nombre del sistema para este registro
            $stmt_sistema = $conexion->prepare("SELECT sistema FROM sistemas WHERE id = ?");
            $stmt_sistema->bind_param("i", $id);
            $stmt_sistema->execute();
            $result_sistema = $stmt_sistema->get_result();
            if ($row_sistema = $result_sistema->fetch_assoc()) {
                $sistema = $row_sistema['sistema'];
                
                if ($oficina == 'Principal') {
                    $estado = 'principal';
                } else {
                    if (isset($fechas_principal[$sistema])) {
                        if ($fecha_mod < $fechas_principal[$sistema]) {
                            $estado = 'desactualizado';
                        } elseif ($fecha_mod > $fechas_principal[$sistema]) {
                            $estado = 'pruebas';
                        } else {
                            $estado = 'actualizado';
                        }
                    } else {
                        $estado = 'sin_referencia';
                    }

                }
            }

            $stmt = $conexion->prepare("UPDATE sistemas SET fecha_modificacion = ?, estado = ? WHERE id = ?");
            $stmt->bind_param("ssi", $fecha_mod, $estado, $id);
            $stmt->execute();

            $mensajes[] = "✔ Archivo actualizado: $ruta (Oficina: $oficina, Estado: $estado)";
        } else {
            $mensajes[] = "❌ No se encontró el archivo: $ruta";
        }
    }
}

// Obtener sistemas ordenados por sistema y luego por oficina (Principal primero)
$sql = "SELECT s.*, 
               (SELECT fecha_modificacion FROM sistemas WHERE sistema = s.sistema AND oficina = 'Principal' LIMIT 1) as fecha_principal
        FROM sistemas s
        ORDER BY s.sistema, CASE WHEN s.oficina = 'Principal' THEN 0 ELSE 1 END, s.oficina";
$resultado = $conexion->query($sql);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <title>Gestión de Sistemas</title>
    <style>
        body {
            background-color: #f5f7ff;
            color: var(--color-text);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        header {
            background-color:  #f4f6f9;
            color: white;
            text-align: left;
        }
        main {
            padding: 30px;
            max-width: 1500px;
            margin: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            background-color: white;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }
        th, td {
            padding: 14px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background-color: #0b2c4d;
            color: white;
        }
        .message-box {
            background-color: #eaf4ff;
            border-left: 4px solid #0b2c4d;
            padding: 15px;
            margin-top: 20px;
            border-radius: 5px;
            font-size: 15px;
        }
        .message-box p {
            margin: 5px 0;
        }
        .status-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.85em;
            font-weight: bold;
            display: inline-block;
        }
        .principal {
            background-color: #d4edda;
            color: #155724;
        }
        .actualizado {
            background-color: #d4edda;
            color: #155724;
        }
        .desactualizado {
            background-color: #f8d7da;
            color: #721c24;
        }
        .sin_referencia {
            background-color: #fff3cd;
            color: #856404;
        }
        .pruebas {
            background-color: #fff3cd;
            color: #856404;
        }
        .desconocido {
            background-color: #e2e3e5;
            color: #383d41;
        }
        .sistema-group {
            background-color: #f8f9fa;
            font-weight: bold;
        }
        /*-------- navbar--------*/
        :root {
            --sunarp-blue: #0b2c4d;
            --sunarp-light-blue: #e9f0f8;
            --sunarp-dark: #343a40;
            --color-primary: #0b2c4d;
            --color-primary-light: #0b2c4d;
            --color-primary-dark: rgb(20, 75, 131);
            --color-accent: #00b0ff;
            --color-text: #333333;
            --color-light: #f8f9fa;
        }
        .data-card {
            transition: all 0.3s;
            height: 100%;
        }
        .btn-primary {
            background-color: var(--color-primary);
            border-color: var(--color-primary);
            transition: all 0.3s ease;
            color: white;
        }
        .data-card:hover {
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
        }
        .search-spinner {
            display: none;
            animation: spin 1s linear infinite;
        }
        .nav-link.active {
            font-weight: 600;
            color: var(--sunarp-blue) !important;
            border-bottom: 2px solid var(--sunarp-blue);
        }
        /* Alertas flotantes */
        .floating-alerts {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 1100;
            display: flex;
            flex-direction: column;
            gap: 1rem;
            max-width: 400px;
            width: 100%;
        }

        .floating-alert {
            border: none;
            border-radius: 12px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            padding: 1rem;
            margin: 0;
            animation: slideIn 0.3s ease-out forwards;
            opacity: 0;
            transform: translateX(100%);
        }

        .floating-alert.show {
            opacity: 1;
            transform: translateX(0);
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(100%);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        /* Estilo para las alertas */
        .alert-icon {
            font-size: 1.5rem;
            margin-top: 0.25rem;
        }

        .alert-content {
            flex: 1;
        }

        .alert-message {
            font-size: 0.9rem;
            opacity: 0.9;
        }

        .alert-success {
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            color: #155724;
            border-left: 4px solid #28a745;
        }

        .alert-danger {
            background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
            color: #721c24;
            border-left: 4px solid #dc3545;
        }

        /* Asegúrate que las alertas se cierren correctamente */
        .floating-alert.fade {
            transition: opacity 0.5s ease-out, transform 0.5s ease-out;
        }

        .btn-close {
            align-self: flex-start;
        }
        /* Estilos mejorados para la tabla */
        .table-responsive {
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            margin-top: 1.5rem;
        }

        #tablaSistemas {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            background-color: white;
        }

        #tablaSistemas thead th {
            background-color: #0b2c4d;
            color: white;
            padding: 12px 15px;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        #tablaSistemas tbody tr {
            transition: all 0.2s ease;
        }

        #tablaSistemas tbody tr:not(.sistema-group):hover {
            background-color: #f5f7ff;
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(11, 44, 77, 0.1);
        }

        #tablaSistemas td {
            padding: 12px 15px;
            border-bottom: 1px solid #e9ecef;
            vertical-align: middle;
        }

        #tablaSistemas tr:last-child td {
            border-bottom: none;
        }

        /* Estilos para los grupos de sistemas */
        .sistema-group {
            background-color: #f8f9fa;
            font-weight: 600;
            color: #0b2c4d;
        }

        .sistema-group td {
            padding: 10px 15px;
            border-bottom: 2px solid #0b2c4d;
            font-size: 1.1rem;
        }

        /* Mejoras para los badges de estado */
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-block;
            min-width: 100px;
            text-align: center;
            text-transform: capitalize;
        }

        .principal {
            background-color: #d4edda;
            color: #155724;
        }

        .actualizado {
            background-color: #d1e7dd;
            color: #0f5132;
        }

        .desactualizado {
            background-color: #f8d7da;
            color: #842029;
        }

        .sin_referencia {
            background-color: #fff3cd;
            color: #664d03;
        }

        .pruebas {
            background-color: #fff3cd;
            color: #664d03;
        }

        .desconocido {
            background-color: #e2e3e5;
            color: #383d41;
        }

        /* Scroll personalizado para la tabla */
        .table-responsive {
            max-height: 70vh;
            overflow-y: auto;
        }

        /* Estilos para el scrollbar */
        .table-responsive::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        .table-responsive::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 4px;
        }

        .table-responsive::-webkit-scrollbar-thumb {
            background: #0b2c4d;
            border-radius: 4px;
        }

        .table-responsive::-webkit-scrollbar-thumb:hover {
            background: #144b83;
        }
    </style>
    <!-- Custom CSS -->
    <link href="../styles.css" rel="stylesheet">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>

<header>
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
                                    <a class="nav-link " aria-current="page" href="http://172.20.106.150:8085/CONTROL_DE_VERSIONES/equipos/index.php">
                                        <i class="bi bi-pc-display"></i> Equipos Infancia
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" aria-current="page" href="http://172.20.106.150:8085/CONTROL_DE_VERSIONES/Sistemas_area/index.php">
                                        <i class="bi bi-card-list"></i> Sistemas por área
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <button class="nav-link active" onclick="window.location.href='Version_sistema.php'">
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
</header>

<main>
    <form method="post" class="mb-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <button type="submit" name="actualizar_fechas" class="btn btn-primary">
            <i class="bi bi-arrow-repeat"></i> Actualizar fechas y verificar versiones
        </button>

        <!-- Filtros -->
        <div class="d-flex flex-wrap gap-2">
            <select id="filtroOficina" class="form-select">
                <option value="">Todas las oficinas</option>
                <option value="Principal">Principal</option>
                <option value="Manco Inca">Manco Inca</option>
                <option value="Infancia">Infancia</option>
                <option value="Espinar">Espinar</option>
                <option value="Sicuani">Sicuani</option>
                <option value="Abancay">Abancay</option>
                <option value="Andahuaylas">Andahuaylas</option>
            </select>
            <select id="filtroEstado" class="form-select">
                <option value="">Todos los estados</option>
                <option value="principal">Versión Principal</option>
                <option value="actualizado">Actualizado</option>
                <option value="desactualizado">Desactualizado</option>
                <option value="pruebas">En pruebas</option>
                <option value="sin_referencia">Sin referencia</option>
                <option value="desconocido">Desconocido</option>
            </select>
        </div>
    </form>


    <div class="table-responsive">
        <table id="tablaSistemas" class="table table-hover">
            <thead class="sticky-top">
                <tr>
                    <th width="5%">ID</th>
                    <th width="15%">Sistema</th>
                    <th width="15%">Oficina</th>
                    <th width="35%">Ruta del Archivo</th>
                    <th width="15%">Fecha de Modificación</th>
                    <th width="15%">Estado</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $current_system = '';
                while ($fila = $resultado->fetch_assoc()): 
                    if ($current_system != $fila['sistema']) {
                        $current_system = $fila['sistema'];
                        echo '<tr class="sistema-group">
                                <td colspan="6"><i class="bi bi-folder-fill me-2"></i>' . htmlspecialchars($current_system) . '</td>
                            </tr>';
                    }

                    switch ($fila['estado']) {
                        case 'principal':
                            $estado_texto = 'Versión Principal';
                            break;
                        case 'actualizado':
                            $estado_texto = 'Actualizado';
                            break;
                        case 'desactualizado':
                            $estado_texto = 'Desactualizado';
                            break;
                        case 'sin_referencia':
                            $estado_texto = 'Sin referencia';
                            break;
                        case 'pruebas':
                            $estado_texto = 'En pruebas';
                            break;
                        default:
                            $estado_texto = 'Desconocido';
                            break;
                    }
                ?>
                <tr data-sistema="<?= strtolower($fila['sistema']) ?>" 
                    data-oficina="<?= strtolower($fila['oficina']) ?>" 
                    data-estado="<?= strtolower($fila['estado']) ?>">
                    <td><?= $fila['id'] ?></td>
                    <td><?= htmlspecialchars($fila['sistema']) ?></td>
                    <td>
                        <span class="badge bg-secondary"><?= htmlspecialchars($fila['oficina']) ?></span>
                    </td>
                    <td>
                        <div class="text-truncate" style="" title="<?= htmlspecialchars($fila['ruta_archivo']) ?>">
                            <i class="bi bi-file-earmark-text me-2"></i><?= htmlspecialchars($fila['ruta_archivo']) ?>
                        </div>
                    </td>
                    <td><?= $fila['fecha_modificacion'] ? date('d/m/Y H:i', strtotime($fila['fecha_modificacion'])) : 'N/A' ?></td>
                    <td><span class="status-badge <?= $fila['estado'] ?>"><?= $estado_texto ?></span></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</main>
<!-- Alertas flotantes -->
<div class="floating-alerts">
    <?php if (!empty($mensajes)): ?>
        <?php foreach ($mensajes as $msg): ?>
            <div class="alert alert-<?= strpos($msg, '❌') !== false ? 'danger' : 'success' ?> alert-dismissible fade show floating-alert" role="alert">
                <div class="alert-icon">
                    <i class="bi <?= strpos($msg, '❌') !== false ? 'bi-exclamation-triangle-fill' : 'bi-check-circle-fill' ?>"></i>
                </div>
                <div class="alert-content">
                    <div class="alert-message"><?= htmlspecialchars($msg) ?></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const selectOficina = document.getElementById('filtroOficina');
        const selectEstado = document.getElementById('filtroEstado');
        const filas = document.querySelectorAll('#tablaSistemas tbody tr:not(.sistema-group)');
        const grupos = document.querySelectorAll('#tablaSistemas tbody tr.sistema-group');

        function filtrarTabla() {
            const filtroOficina = selectOficina.value.toLowerCase();
            const filtroEstado = selectEstado.value.toLowerCase();
            let sistemaVisible = false;
            let currentGroup = null;

            filas.forEach(fila => {
                const oficina = fila.getAttribute('data-oficina');
                const estado = fila.getAttribute('data-estado');
                const sistema = fila.getAttribute('data-sistema');
                
                const visible = (!filtroOficina || oficina === filtroOficina) &&
                            (!filtroEstado || estado === filtroEstado);

                fila.style.display = visible ? '' : 'none';
                
                // Mostrar/ocultar grupos según si tienen filas visibles
                if (visible) {
                    sistemaVisible = true;
                    // Mostrar el grupo correspondiente
                    document.querySelector(`tr.sistema-group[data-sistema="${sistema}"]`).style.display = '';
                }
            });

            // Ocultar grupos que no tienen filas visibles
            grupos.forEach(grupo => {
                const sistema = grupo.getAttribute('data-sistema');
                const hasVisibleRows = [...filas].some(fila => 
                    fila.getAttribute('data-sistema') === sistema && 
                    fila.style.display !== 'none'
                );
                grupo.style.display = hasVisibleRows ? '' : 'none';
            });
        }

        selectOficina.addEventListener('change', filtrarTabla);
        selectEstado.addEventListener('change', filtrarTabla);

        // Inicializar atributos data-sistema en los grupos
        grupos.forEach(grupo => {
            const sistema = grupo.querySelector('td').textContent.trim().toLowerCase();
            grupo.setAttribute('data-sistema', sistema);
        });
    });
    </script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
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

        // Filtrado de tabla (tu código existente)
        const selectOficina = document.getElementById('filtroOficina');
        const selectEstado = document.getElementById('filtroEstado');
        const filas = document.querySelectorAll('#tablaSistemas tbody tr');

        function filtrarTabla() {
            const filtroOficina = selectOficina.value.toLowerCase();
            const filtroEstado = selectEstado.value.toLowerCase();

            filas.forEach(fila => {
                const oficina = fila.getAttribute('data-oficina');
                const estado = fila.getAttribute('data-estado');

                const visible = (!filtroOficina || oficina === filtroOficina) &&
                                (!filtroEstado || estado === filtroEstado);

                fila.style.display = visible ? '' : 'none';
            });
        }

        selectOficina.addEventListener('change', filtrarTabla);
        selectEstado.addEventListener('change', filtrarTabla);
    });
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const selectOficina = document.getElementById('filtroOficina');
    const selectEstado = document.getElementById('filtroEstado');
    const filas = document.querySelectorAll('#tablaSistemas tbody tr');

    function filtrarTabla() {
        const filtroOficina = selectOficina.value.toLowerCase();
        const filtroEstado = selectEstado.value.toLowerCase();

        filas.forEach(fila => {
            const oficina = fila.getAttribute('data-oficina');
            const estado = fila.getAttribute('data-estado');

            const visible = (!filtroOficina || oficina === filtroOficina) &&
                            (!filtroEstado || estado === filtroEstado);

            fila.style.display = visible ? '' : 'none';
        });
    }

    selectOficina.addEventListener('change', filtrarTabla);
    selectEstado.addEventListener('change', filtrarTabla);
});
</script>

</body>
</html>

<?php $conexion->close(); ?>