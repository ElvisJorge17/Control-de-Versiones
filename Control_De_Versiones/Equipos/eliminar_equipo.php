<?php
require_once '../conexion.php';

$id = $_GET['id'] ?? null;

if (!$id) {
    header("Location: index.php?error=ID no proporcionado");
    exit();
}

try {
    $stmt = $conn->prepare("DELETE FROM equipos WHERE id = :id");
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    
    header("Location: index.php?mensaje=Equipo eliminado correctamente");
    exit();
} catch(PDOException $e) {
    header("Location: index.php?error=Error al eliminar el equipo: " . $e->getMessage());
    exit();
}
?>