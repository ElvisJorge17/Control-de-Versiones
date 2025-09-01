<?php
require_once '../conexion.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['id'];
    $ip_equipo = $_POST['ip_equipo'];
    $usuario_asignado = $_POST['usuario_asignado'];
    $area = $_POST['area'];
    $activo = isset($_POST['activo']) ? 1 : 0;

    try {
        $stmt = $conn->prepare("UPDATE equipos SET ip_equipo = :ip_equipo, usuario_asignado = :usuario_asignado, area = :area, activo = :activo WHERE id = :id");
        $stmt->bindParam(':ip_equipo', $ip_equipo);
        $stmt->bindParam(':usuario_asignado', $usuario_asignado);
        $stmt->bindParam(':area', $area);
        $stmt->bindParam(':activo', $activo);
        $stmt->bindParam(':id', $id);
        $stmt->execute();

        header("Location: index.php?mensaje=Equipo actualizado correctamente");
        exit();
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            header("Location: index.php?error=La IP ya existe en la base de datos");
        } else {
            header("Location: index.php?error=Error al actualizar el equipo");
        }
        exit();
    }
}
?>