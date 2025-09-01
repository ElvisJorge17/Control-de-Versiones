<?php
// config.php - Configuración de base de datos
set_time_limit(1200);
require_once 'conexion.php';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}

// Función para verificar conectividad con el equipo
function verificarConectividad($ip) {
    $timeout = 1;
    $output = [];
    $return_var = 0;

    // Escapar IP para seguridad (en caso de entrada externa)
    $ip = escapeshellarg($ip);

    exec("ping -n 1 -w 1000 $ip", $output, $return_var);
    return $return_var === 0;
}

// Función para obtener la fecha de modificación de un archivo de red
function obtenerFechaModificacion($rutaArchivo) {
    try {
        // Prevenir bloqueos si red inaccesible
        if (@file_exists($rutaArchivo)) {
            $timestamp = @filemtime($rutaArchivo);
            return date('Y-m-d H:i:s', $timestamp);
        }
        return null;
    } catch (Exception $e) {
        return null;
    }
}

// Función para actualizar datos de control de versiones Elvis Jorge
function actualizarControlVersiones($pdo) {
    $resultados = [];
    $batchSize = 50;
    $processed = 0;
    
    try {
        // Obtener el mapeo de áreas a sistemas
        $sistemasPorArea = [];
        $stmt = $pdo->query("SELECT area, sistema FROM area_sistemas");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $sistemasPorArea[$row['area']][] = $row['sistema'];
        }

        $totalEquipos = $pdo->query("SELECT COUNT(*) FROM equipos WHERE activo = 1")->fetchColumn();
        
        for ($offset = 0; $offset < $totalEquipos; $offset += $batchSize) {
            $stmt = $pdo->prepare("
                SELECT ip_equipo, usuario_asignado, area 
                FROM equipos 
                WHERE activo = 1 
                LIMIT :limit OFFSET :offset
            ");
            $stmt->bindValue(':limit', $batchSize, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            $equipos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
            foreach ($equipos as $equipo) {
                $ip = $equipo['ip_equipo'];
                $area = $equipo['area'];
                
                if (!verificarConectividad($ip)) {
                    $resultados[] = "✗ {$ip} - Sin conexión (ping fallido)";
                    continue;
                }
                
                // Definir rutas base de todos los sistemas
                $rutasBase = [
                    'consulta_registral' => "\\\\{$ip}\\c$\\VisualPB32\\visualpb32.exe",
                    'sgtd' => "\\\\{$ip}\\c$\\sgtd\\sgtd.exe",
                    'sir_rpv' => "\\\\{$ip}\\c$\\sir_rpv\\scrv.exe",
                    'sir2' => "\\\\{$ip}\\c$\\SIR\\Sir2Mil\\sir2.exe",
                    'scunac' => "\\\\{$ip}\\c$\\Scunac\\scunac.exe",
                    'sprn' => "\\\\{$ip}\\c$\\Sunarp\\sunarp.exe",
                    'fds' => "\\\\{$ip}\\c$\\FDS\\fds.exe"
                ];
                
                // Filtrar sistemas según el área
                $rutas = [];
                if (isset($sistemasPorArea[$area])) {
                    foreach ($sistemasPorArea[$area] as $sistema) {
                        if (isset($rutasBase[$sistema])) {
                            $rutas[$sistema] = $rutasBase[$sistema];
                        }
                    }
                } else {
                    // Si el área no tiene configuración, verificar todos los sistemas
                    $rutas = $rutasBase;
                }
                
                $fechas = [
                    'consulta_registral' => null,
                    'sgtd' => null,
                    'sir2' => null,
                    'sprn' => null,
                    'fds' => null,
                    'scunac' => null,
                    'sir_rpv' => null
                ];
                
                foreach ($rutas as $sistema => $ruta) {
                    $fechas[$sistema] = obtenerFechaModificacion($ruta);
                    $processed++;
                    
                    if ($processed % 10 === 0) {
                        sleep(1);
                    }
                }
                
                // 
                $stmt = $pdo->prepare("SELECT id FROM control_versiones WHERE ip_equipo = ? ORDER BY fecha_recoleccion DESC LIMIT 1");
                $stmt->execute([$ip]);
                $registroExistente = $stmt->fetch();
                
                if ($registroExistente) {
                    $stmt = $pdo->prepare("
                        UPDATE control_versiones 
                        SET fecha_recoleccion = CURRENT_TIMESTAMP,
                            consulta_registral = ?,
                            sgtd = ?,
                            sir_rpv = ?,
                            sir2 = ?,
                            scunac = ?,
                            sprn = ?,
                            fds = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([
                        $fechas['consulta_registral'],
                        $fechas['sgtd'],
                        $fechas['sir_rpv'],
                        $fechas['sir2'],
                        $fechas['scunac'],
                        $fechas['sprn'],
                        $fechas['fds'],
                        $registroExistente['id']
                    ]);
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO control_versiones (ip_equipo, consulta_registral, sgtd, sir_rpv, sir2, scunac, sprn, fds) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $ip,
                        $fechas['consulta_registral'],
                        $fechas['sgtd'],
                        $fechas['sir_rpv'],
                        $fechas['sir2'],
                        $fechas['scunac'],
                        $fechas['sprn'],
                        $fechas['fds']
                    ]);
                }
                
                $resultados[] = "✓ {$ip} - Datos recolectados correctamente";
            }
        }
    } catch (Exception $e) {
        $resultados[] = "Error: " . $e->getMessage();
    }
    
    return $resultados;
}

// Procesar solicitud de actualización
$mensaje = '';
if (isset($_POST['actualizar'])) {
    $resultados = actualizarControlVersiones($pdo);
    $mensaje = implode('<br>', $resultados);
}

// Obtener datos para mostrar en la interfaz
try {
    $stmt = $pdo->prepare("
        SELECT 
            cv.id,
            cv.ip_equipo,
            e.usuario_asignado,
            e.area,
            cv.fecha_recoleccion,
            cv.consulta_registral,
            cv.sgtd,
            cv.sir_rpv,
            cv.sir2,
            cv.scunac,
            cv.sprn,
            cv.fds,
            s1.fecha_modificacion as version_consulta_registral,
            s2.fecha_modificacion as version_sgtd,
            s3.fecha_modificacion as version_sir_rpv,
            s4.fecha_modificacion as version_sir2,
            s5.fecha_modificacion as version_scunac,
            s6.fecha_modificacion as version_sprn,
            s7.fecha_modificacion as version_fds
        FROM control_versiones cv
        LEFT JOIN equipos e ON cv.ip_equipo = e.ip_equipo
        LEFT JOIN sistemas s1 ON s1.sistema = 'Consulta registral' AND s1.oficina = 'Principal'
        LEFT JOIN sistemas s2 ON s2.sistema = 'SGTD' AND s2.oficina = 'Principal'
        LEFT JOIN sistemas s3 ON s3.sistema = 'Sir RPV' AND s3.oficina = 'Principal'
        LEFT JOIN sistemas s4 ON s4.sistema = 'SIR2' AND s4.oficina = 'Principal'
        LEFT JOIN sistemas s5 ON s5.sistema = 'SCUNAC' AND s5.oficina = 'Principal'
        LEFT JOIN sistemas s6 ON s6.sistema = 'SPRN' AND s6.oficina = 'Principal'
        LEFT JOIN sistemas s7 ON s7.sistema = 'FDS' AND s7.oficina = 'Principal'
        WHERE e.activo = 1
        ORDER BY cv.fecha_recoleccion DESC
    ");
    $stmt->execute();
    $registros = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $registros = [];
    $mensaje = "Error al obtener datos: " . $e->getMessage();
}

// Función para comparar versiones
function obtenerEstadoVersion($fechaEquipo, $fechaSistema, $sistemaRequerido = true) {
    if (!$sistemaRequerido) {
        return ['estado' => 'no_requerido', 'clase' => 'text-info', 'texto' => 'No requerido'];
    }
    
    if ($fechaEquipo === null) {
        return ['estado' => 'no_disponible', 'clase' => 'text-muted', 'texto' => 'No disponible'];
    }
    
    $timestampEquipo = strtotime($fechaEquipo);
    $timestampSistema = strtotime($fechaSistema);
    
    if ($timestampEquipo == $timestampSistema) {
        return ['estado' => 'actualizado', 'clase' => 'text-success', 'texto' => '✓ Actualizado'];
    } 
    if ($timestampEquipo > $timestampSistema) {
        return ['estado' => 'sin_referencia', 'clase' => 'text-warning', 'texto' => '✓ OJO'];
    } 
    else {
        return ['estado' => 'desactualizado', 'clase' => 'text-danger', 'texto' => '✗ Desactualizado'];
    }
}

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Control de Versiones de Sistemas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">


    <style>
        body {
            background-color: #f5f7ff;
            color: var(--color-text);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        :root {
            --color-primary: #0b2c4d;
            --color-primary-light: #0b2c4d;;
            --color-primary-dark:rgb(20, 75, 131);
            --color-accent: #00b0ff;
            --color-text: #333333;
            --color-light: #f8f9fa;
        }
        
        .btn-primary:hover {
            background-color: var(--color-primary-dark);
            border-color: var(--color-primary-dark);
            transform: translateY(-2px);
            color: white;
        }
        .status-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.85em;
            font-weight: bold;
        }
        .actualizado { background-color: #d4edda; color: #155724; }
        .desactualizado { background-color: #f8d7da; color: #721c24; }
        .no_disponible { background-color: #f8f9fa; color: #6c757d; }
        .sin_referencia { background-color: #fff3cd; color: #856404; }

        .btn-primary {
            background-color: var(--color-primary);
            border-color: var(--color-primary);
            transition: all 0.3s ease;
            color: white;
        }
        .table-responsive {
            max-height: 70vh; /* o el alto que necesites */
            overflow-y: auto;
            position: relative;
        }

        .table thead th {
            position: sticky;
            top: 0;
            background-color: #0b2c4d; /* mismo color del thead oscuro */
            color: white;
            z-index: 2;
        }
                
        .loading {
            display: none;
        }
        
        .sistema-column {
            min-width: 200px;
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
        .no_requerido { 
        background-color: #e2e3e5; 
        color: #383d41; 
        }
        .texto-derecha {
            text-align: right;
        }

                
    </style>
    <!-- Custom CSS -->
    <link href="styles.css" rel="stylesheet">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="container-fluid mt-4 card">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="">
                        <div class="main-header">
                            <div class="header-content">
                                <h1 class="header-title">
                                    <i class="bi bi-gear-wide-connected"></i>
                                    Control de Versiones de Sistemas
                                </h1>
                                <div class="header-subtitle">Gestión integral de áreas y sistemas 
                                    
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Navbar -->
                    <nav class="navbar navbar-expand-lg navbar-light bg-white sticky-top">
                        <div class="container-fluid">
                            <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                            data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false"
                            aria-label="Toggle navigation">
                            <span class="navbar-toggler-icon"></span>
                            </button>

                            <div class="collapse navbar-collapse" id="navbarSupportedContent">
                            <!-- Contenedor de la izquierda -->
                            <ul class="navbar-nav me-auto mb-2 mb-lg-0 d-flex align-items-center">
                                <a class="navbar-brand d-flex align-items-center" href="">
                                <img src="IMG/logo.png" alt="SUNARP" height="40" class="me-2">
                                </a>
                                <li class="nav-item">
                                <a class="nav-link" aria-current="page" href="http://172.20.106.150:8085/CONTROL_DE_VERSIONES/equipos/index.php">
                                    <i class="bi bi-pc-display"></i> Equipos Infancia
                                </a>
                                </li>
                                <li class="nav-item">
                                <a class="nav-link" aria-current="page" href="http://172.20.106.150:8085/CONTROL_DE_VERSIONES/Sistemas_area/index.php">
                                    <i class="bi bi-card-list"></i> Sistemas por área
                                </a>
                                </li>
                                <li class="nav-item">
                                <button class="nav-link btn" onclick="window.location.href='Version_sistema/Version_sistema.php'">
                                    <i class="bi bi-server"></i> Version Sistemas en el servidor
                                </button>
                                </li>
                                <li class="nav-item">
                                <a class="nav-link active" aria-current="page" href="control_versiones.php">
                                    <i class="bi bi-card-list"></i> Reporte Version sistemas
                                </a>
                                </li>
                            </ul>

                            <!-- Contenedor de la derecha -->
                            <form method="POST" class="d-flex">
                                <button type="submit" name="actualizar" class="btn btn-primary" onclick="mostrarCargando()">
                                <span class="loading spinner-border spinner-border-sm me-2" role="status"></span>
                                <i class="bi bi-arrow-counterclockwise"> Recolectar Información</i>
                                </button>
                            </form>
                            </div>
                        </div>
                        </nav>

                    <!-- Resumen de estados -->
                <div class="row mt-4">
                    <div class="col-md-3">
                        <div class="card border-success">
                            <div class="card-body text-center">
                                <h5 class="text-success">Actualizados</h5>
                                <h2 id="count-updated">-</h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-danger">
                            <div class="card-body text-center">
                                <h5 class="text-danger">Desactualizados</h5>
                                <h2 id="count-outdated">-</h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-secondary">
                            <div class="card-body text-center">
                                <h5 class="text-muted">No Disponibles</h5>
                                <h2 id="count-unavailable">-</h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-warning">
                            <div class="card-body text-center">
                                <h5 class="text-warning">En prueba</h5>
                                <h2 id="count-no-reference">-</h2>
                            </div>
                        </div>
                    </div>
                </div>
                    
                    <?php if ($mensaje): ?>
                    <div class="card-body">
                        <div class="alert alert-info alert-dismissible fade show" id="mensaje-alert">
                            <?php echo $mensaje; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <div class="card-body">
                        <!-- Filtros -->
                        <div class="row mb-3">
                            <div class="col-md-2">
                                <input type="text" id="filtro-ip" class="form-control" placeholder="🔍 Filtrar por IP...">
                            </div>
                            <div class="col-md-4">
                                <input type="text" id="filtro-usuario" class="form-control" placeholder="🔍 Filtrar por Usuario...">
                            </div>
                            <div class="col-md-2">
                                <input type="text" id="filtro-area" class="form-control" placeholder="🔍 Filtrar por Área...">
                            </div>
                            <div class="col-md-2">
                                <select id="filtro-area" class="form-select">
                                    <option value="">📋 Todas las Áreas</option>
                                    <?php
                                    // Obtener áreas únicas para el filtro
                                    $areas = array_unique(array_column($registros, 'area'));
                                    foreach ($areas as $area) {
                                        if ($area) {
                                            echo "<option value='" . htmlspecialchars($area) . "'>" . htmlspecialchars($area) . "</option>";
                                        }
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <select id="filtro-estado" class="form-select">
                                    <option value="">🏷️ Todos los Estados</option>
                                    <option value="actualizado">✅ Actualizados</option>
                                    <option value="desactualizado">❌ Desactualizados</option>
                                    <option value="no_disponible">⚫ No Disponibles</option>
                                    <option value="sin_referencia">⚠️ En pruebas</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th>IP Equipo</th>
                                        <th>Usuario</th>
                                        <th>Área</th>
                                        <th>Reporte</th>
                                        <th class="sistema-column">Consulta Registral</th>
                                        <th class="sistema-column">SGTD</th>
                                        <th class="sistema-column">SIR RPV</th>
                                        <th class="sistema-column">SIR 2</th>
                                        <th class="sistema-column">SCUNAC</th>
                                        <th class="sistema-column">SPRN</th>
                                        <th class="sistema-column">FDS</th>
                                    </tr>
                                </thead>
                                <tbody id="tabla-datos">
                                    <?php if (empty($registros)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-muted">
                                            <em>No hay datos disponibles. Haz clic en "Actualizar Versiones" para recolectar información.</em>
                                        </td>
                                    </tr>
                                    <?php else: ?>
                                        <?php foreach ($registros as $registro): 
                                        // Obtener los sistemas requeridos para esta área
                                        $sistemasRequeridos = [];
                                        try {
                                            $stmt = $pdo->prepare("SELECT sistema FROM area_sistemas WHERE area = ?");
                                            $stmt->execute([$registro['area']]);
                                            $sistemasRequeridos = $stmt->fetchAll(PDO::FETCH_COLUMN);
                                        } catch (Exception $e) {
                                            // Si hay error, considerar todos los sistemas como requeridos
                                            $sistemasRequeridos = ['consulta_registral', 'sgtd', 'sir_rpv','sir2','scunac','sprn','fds'];
                                        }
                                    ?>
                                    <tr class="fila-datos" 
                                        data-ip="<?php echo strtolower(htmlspecialchars($registro['ip_equipo'])); ?>"
                                        data-usuario="<?php echo strtolower(htmlspecialchars($registro['usuario_asignado'] ?? '')); ?>"
                                        data-area="<?php echo strtolower(htmlspecialchars($registro['area'] ?? '')); ?>">
                                        <td>
                                            <strong><?php echo htmlspecialchars($registro['ip_equipo']); ?></strong>
                                        </td>
                                        <td><?php echo htmlspecialchars($registro['usuario_asignado'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($registro['area'] ?? 'N/A'); ?></td>
                                        <td>
                                            <small class="text-muted">
                                                <?php echo $registro['fecha_recoleccion'] ? date('d/m/Y H:i', strtotime($registro['fecha_recoleccion'])) : 'N/A'; ?>
                                            </small>
                                        </td>
                                        
                                        <!-- Consulta Registral -->
                                        <td>
                                            <?php 
                                            $consultaRequerida = in_array('consulta_registral', $sistemasRequeridos) || empty($sistemasRequeridos);
                                            $estado = obtenerEstadoVersion($registro['consulta_registral'], $registro['version_consulta_registral'], $consultaRequerida);
                                            ?>
                                            <div class="status-badge <?php echo $estado['estado']; ?>" data-estado="<?php echo $estado['estado']; ?>">
                                                <?php echo $estado['texto']; ?>
                                            </div>
                                            <?php if ($registro['consulta_registral']): ?>
                                            <small class="d-block text-muted mt-1">
                                                Equipo: <?php echo date('d/m/Y H:i', strtotime($registro['consulta_registral'])); ?>
                                            </small>
                                            <?php endif; ?>
                                            <?php if ($registro['version_consulta_registral']): ?>
                                            <small class="d-block text-muted">
                                                Oficial: <?php echo date('d/m/Y H:i', strtotime($registro['version_consulta_registral'])); ?>
                                            </small>
                                            <?php endif; ?>
                                        </td>
                                        
                                        <!-- SGTD -->
                                        <td>
                                            <?php 
                                            $sgtdRequerido = in_array('sgtd', $sistemasRequeridos) || empty($sistemasRequeridos);
                                            $estado = obtenerEstadoVersion($registro['sgtd'], $registro['version_sgtd'], $sgtdRequerido);
                                            ?>
                                            <div class="status-badge <?php echo $estado['estado']; ?>" data-estado="<?php echo $estado['estado']; ?>">
                                                <?php echo $estado['texto']; ?>
                                            </div>
                                            <?php if ($registro['sgtd']): ?>
                                            <small class="d-block text-muted mt-1">
                                                Equipo: <?php echo date('d/m/Y H:i', strtotime($registro['sgtd'])); ?>
                                            </small>
                                            <?php endif; ?>
                                            <?php if ($registro['version_sgtd']): ?>
                                            <small class="d-block text-muted">
                                                Oficial: <?php echo date('d/m/Y H:i', strtotime($registro['version_sgtd'])); ?>
                                            </small>
                                            <?php endif; ?>
                                        </td>
                                        
                                        <!-- SIR RPV -->
                                        <td>
                                            <?php 
                                            $sirRequerido = in_array('sir_rpv', $sistemasRequeridos) || empty($sistemasRequeridos);
                                            $estado = obtenerEstadoVersion($registro['sir_rpv'], $registro['version_sir_rpv'], $sirRequerido);
                                            ?>
                                            <div class="status-badge <?php echo $estado['estado']; ?>" data-estado="<?php echo $estado['estado']; ?>">
                                                <?php echo $estado['texto']; ?>
                                            </div>
                                            <?php if ($registro['sir_rpv']): ?>
                                            <small class="d-block text-muted mt-1">
                                                Equipo: <?php echo date('d/m/Y H:i', strtotime($registro['sir_rpv'])); ?>
                                            </small>
                                            <?php endif; ?>
                                            <?php if ($registro['version_sir_rpv']): ?>
                                            <small class="d-block text-muted">
                                                Oficial: <?php echo date('d/m/Y H:i', strtotime($registro['version_sir_rpv'])); ?>
                                            </small>
                                            <?php endif; ?>
                                        </td>

                                        <!-- SIR 2 -->
                                        <td>
                                            <?php 
                                            $sirRequerido = in_array('sir2', $sistemasRequeridos) || empty($sistemasRequeridos);
                                            $estado = obtenerEstadoVersion($registro['sir2'], $registro['version_sir2'], $sirRequerido);
                                            ?>
                                            <div class="status-badge <?php echo $estado['estado']; ?>" data-estado="<?php echo $estado['estado']; ?>">
                                                <?php echo $estado['texto']; ?>
                                            </div>
                                            <?php if ($registro['sir2']): ?>
                                            <small class="d-block text-muted mt-1">
                                                Equipo: <?php echo date('d/m/Y H:i', strtotime($registro['sir2'])); ?>
                                            </small>
                                            <?php endif; ?>
                                            <?php if ($registro['version_sir2']): ?>
                                            <small class="d-block text-muted">
                                                Oficial: <?php echo date('d/m/Y H:i', strtotime($registro['version_sir2'])); ?>
                                                
                                            </small>
                                            <?php endif; ?>
                                        </td>

                                        <!-- SCUNAC -->
                                        <td>
                                            <?php 
                                            $sirRequerido = in_array('scunac', $sistemasRequeridos) || empty($sistemasRequeridos);
                                            $estado = obtenerEstadoVersion($registro['scunac'], $registro['version_scunac'], $sirRequerido);
                                            ?>
                                            <div class="status-badge <?php echo $estado['estado']; ?>" data-estado="<?php echo $estado['estado']; ?>">
                                                <?php echo $estado['texto']; ?>
                                            </div>
                                            <?php if ($registro['scunac']): ?>
                                            <small class="d-block text-muted mt-1">
                                                Equipo: <?php echo date('d/m/Y H:i', strtotime($registro['scunac'])); ?>
                                            </small>
                                            <?php endif; ?>
                                            <?php if ($registro['version_scunac']): ?>
                                            <small class="d-block text-muted">
                                                Oficial: <?php echo date('d/m/Y H:i', strtotime($registro['version_scunac'])); ?>
                                            </small>
                                            <?php endif; ?>
                                        </td>

                                        <!-- SPRN -->
                                        <td>
                                            <?php 
                                            $sirRequerido = in_array('sprn', $sistemasRequeridos) || empty($sistemasRequeridos);
                                            $estado = obtenerEstadoVersion($registro['sprn'], $registro['version_sprn'], $sirRequerido);
                                            ?>
                                            <div class="status-badge <?php echo $estado['estado']; ?>" data-estado="<?php echo $estado['estado']; ?>">
                                                <?php echo $estado['texto']; ?>
                                            </div>
                                            <?php if ($registro['sprn']): ?>
                                            <small class="d-block text-muted mt-1">
                                                Equipo: <?php echo date('d/m/Y H:i', strtotime($registro['sprn'])); ?>
                                            </small>
                                            <?php endif; ?>
                                            <?php if ($registro['version_scunac']): ?>
                                            <small class="d-block text-muted">
                                                Oficial: <?php echo date('d/m/Y H:i', strtotime($registro['version_sprn'])); ?>
                                            </small>
                                            <?php endif; ?>
                                        </td>

                                        <!-- FDS -->
                                        <td>
                                            <?php 
                                            $sirRequerido = in_array('fds', $sistemasRequeridos) || empty($sistemasRequeridos);
                                            $estado = obtenerEstadoVersion($registro['fds'], $registro['version_fds'], $sirRequerido);
                                            ?>
                                            <div class="status-badge <?php echo $estado['estado']; ?>" data-estado="<?php echo $estado['estado']; ?>">
                                                <?php echo $estado['texto']; ?>
                                            </div>
                                            <?php if ($registro['fds']): ?>
                                            <small class="d-block text-muted mt-1">
                                                Equipo: <?php echo date('d/m/Y H:i', strtotime($registro['fds'])); ?>
                                            </small>
                                            <?php endif; ?>
                                            <?php if ($registro['version_scunac']): ?>
                                            <small class="d-block text-muted">
                                                Oficial: <?php echo date('d/m/Y H:i', strtotime($registro['version_fds'])); ?>
                                            </small>
                                            <?php endif; ?>
                                        </td>

                                    </tr>
                                    <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function mostrarCargando() {
            document.querySelector('.loading').style.display = 'inline-block';
        }
        
        // Auto-cerrar alertas después de 5 segundos
        document.addEventListener('DOMContentLoaded', function() {
            const alerta = document.getElementById('mensaje-alert');
            if (alerta) {
                setTimeout(function() {
                    alerta.classList.remove('show');
                    setTimeout(function() {
                        alerta.remove();
                    }, 150);
                }, 5000); // 5 segundos
            }
        });
        
        // Sistema de filtros
        document.addEventListener('DOMContentLoaded', function() {
            const filtroIP = document.getElementById('filtro-ip');
            const filtroUsuario = document.getElementById('filtro-usuario');
            const filtroArea = document.getElementById('filtro-area');
            const filtroEstado = document.getElementById('filtro-estado');
            const filas = document.querySelectorAll('.fila-datos');
            
            function aplicarFiltros() {
                const valorIP = filtroIP.value.toLowerCase();
                const valorUsuario = filtroUsuario.value.toLowerCase();
                const valorArea = filtroArea.value.toLowerCase();
                const valorEstado = filtroEstado.value;
                
                let filasVisibles = 0;
                
                filas.forEach(fila => {
                    const ip = fila.dataset.ip;
                    const usuario = fila.dataset.usuario;
                    const area = fila.dataset.area;
                    
                    // Verificar estados en la fila
                    const badges = fila.querySelectorAll('.status-badge');
                    let tieneEstado = false;
                    if (valorEstado === '') {
                        tieneEstado = true;
                    } else {
                        badges.forEach(badge => {
                            if (badge.classList.contains(valorEstado)) {
                                tieneEstado = true;
                            }
                        });
                    }
                    
                    const cumpleFiltros = 
                        ip.includes(valorIP) &&
                        usuario.includes(valorUsuario) &&
                        (valorArea === '' || area.includes(valorArea)) &&
                        tieneEstado;
                    
                    if (cumpleFiltros) {
                        fila.style.display = '';
                        filasVisibles++;
                    } else {
                        fila.style.display = 'none';
                    }
                });
                
                // Mostrar mensaje si no hay resultados
                const tablaBody = document.getElementById('tabla-datos');
                let mensajeNoResultados = document.getElementById('mensaje-no-resultados');
                
                if (filasVisibles === 0 && filas.length > 0) {
                    if (!mensajeNoResultados) {
                        mensajeNoResultados = document.createElement('tr');
                        mensajeNoResultados.id = 'mensaje-no-resultados';
                        mensajeNoResultados.innerHTML = '<td colspan="7" class="text-center text-muted"><em>No se encontraron resultados con los filtros aplicados.</em></td>';
                        tablaBody.appendChild(mensajeNoResultados);
                    }
                } else if (mensajeNoResultados) {
                    mensajeNoResultados.remove();
                }
                
                // Actualizar contadores
                actualizarContadores();
            }
            
            // Event listeners para los filtros
            filtroIP.addEventListener('input', aplicarFiltros);
            filtroUsuario.addEventListener('input', aplicarFiltros);
            filtroArea.addEventListener('input', aplicarFiltros);
            filtroArea.addEventListener('change', aplicarFiltros);
            filtroEstado.addEventListener('change', aplicarFiltros);
        });
        
        // Contar estados para el resumen (solo filas visibles)
        function actualizarContadores() {
            const filasVisibles = document.querySelectorAll('.fila-datos:not([style*="display: none"])');
            let counts = {
                actualizado: 0,
                desactualizado: 0,
                no_disponible: 0,
                sin_referencia: 0
            };
            
            filasVisibles.forEach(fila => {
                const badges = fila.querySelectorAll('.status-badge');
                badges.forEach(badge => {
                    for (let estado in counts) {
                        if (badge.classList.contains(estado)) {
                            counts[estado]++;
                        }
                    }
                });
            });
            
            document.getElementById('count-updated').textContent = counts.actualizado;
            document.getElementById('count-outdated').textContent = counts.desactualizado;
            document.getElementById('count-unavailable').textContent = counts.no_disponible;
            document.getElementById('count-no-reference').textContent = counts.sin_referencia;
        }
        
        // Inicializar contadores
        document.addEventListener('DOMContentLoaded', function() {
            actualizarContadores();
        });
        
        // Auto-refresh cada 5 minutos (opcional)
        // setInterval(function() {
        //     location.reload();
        // }, 300000);
    </script>
</body>
</html>