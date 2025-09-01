<?php
require_once '../conexion.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $ip_equipo = $_POST['ip_equipo'];
    $usuario_asignado = $_POST['usuario_asignado'];
    $area = $_POST['area'];
    $activo = isset($_POST['activo']) ? 1 : 0;

    try {
        $stmt = $conn->prepare("INSERT INTO equipos (ip_equipo,area, usuario_asignado, activo) VALUES (:ip_equipo,:area, :usuario_asignado, :activo)");
        $stmt->bindParam(':ip_equipo', $ip_equipo);
        $stmt->bindParam(':usuario_asignado', $usuario_asignado);
        $stmt->bindParam(':area', $area);
        $stmt->bindParam(':activo', $activo);
        $stmt->execute();
        
        header("Location: index.php?mensaje=Equipo agregado correctamente");
        exit();
    } catch(PDOException $e) {
        if ($e->getCode() == 23000) {
            header("Location: index.php?error=La IP ya existe en la base de datos");
        } else {
            header("Location: index.php?error=Error al agregar el equipo: " . $e->getMessage());
        }
        exit();
    }
}
?>