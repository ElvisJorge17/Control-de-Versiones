<?php
require_once '../conexion.php';

$area = $_GET['area'] ?? null;
$sistema = $_GET['sistema'] ?? null;

if (!$area || !$sistema) {
    header("Location: index.php?error=Datos incompletos");
    exit();
}

try {
    $stmt = $conn->prepare("DELETE FROM area_sistemas WHERE area = :area AND sistema = :sistema");
    $stmt->bindParam(':area', $area);
    $stmt->bindParam(':sistema', $sistema);
    $stmt->execute();
    
    header("Location: index.php?mensaje=Sistema eliminado correctamente");
    exit();
} catch(PDOException $e) {
    header("Location: index.php?error=Error al eliminar el sistema: " . $e->getMessage());
    exit();
}
?>