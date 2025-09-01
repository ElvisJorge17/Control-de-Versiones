<?php
require_once '../conexion.php';

$area = $_GET['area'] ?? null;

if (!$area) {
    header("Location: index.php?error=Área no proporcionada");
    exit();
}

try {
    $stmt = $conn->prepare("DELETE FROM area_sistemas WHERE area = :area");
    $stmt->bindParam(':area', $area);
    $stmt->execute();
    
    header("Location: index.php?mensaje=Área eliminada correctamente");
    exit();
} catch(PDOException $e) {
    header("Location: index.php?error=Error al eliminar el área: " . $e->getMessage());
    exit();
}
?>