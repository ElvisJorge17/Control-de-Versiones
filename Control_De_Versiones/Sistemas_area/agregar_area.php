<?php
require_once '../conexion.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $area = trim($_POST['area']);

    // Validación básica
    if (empty($area)) {
        header("Location: index.php?error=El nombre del área no puede estar vacío");
        exit();
    }

    try {
        // Verificar si el área ya existe
        $stmt = $conn->prepare("SELECT COUNT(*) FROM area_sistemas WHERE area = :area");
        $stmt->bindParam(':area', $area);
        $stmt->execute();
        
        if ($stmt->fetchColumn() > 0) {
            header("Location: index.php?error=El área '$area' ya existe");
            exit();
        }

        // Insertar el nuevo área
        $stmt = $conn->prepare("INSERT INTO area_sistemas (area, sistema) VALUES (:area, 'Sin sistemas')");
        $stmt->bindParam(':area', $area);
        
        if ($stmt->execute()) {
            header("Location: index.php?mensaje=Área '$area' agregada correctamente");
        } else {
            header("Location: index.php?error=Error al agregar el área");
        }
        exit();
    } catch(PDOException $e) {
        header("Location: index.php?error=Error al agregar el área: " . urlencode($e->getMessage()));
        exit();
    }
}
?>