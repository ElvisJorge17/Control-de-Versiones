<?php
require_once '../conexion.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $area_original = $_POST['area_original'];
    $area_nueva = $_POST['area_nueva'];

    try {
        $stmt = $conn->prepare("UPDATE area_sistemas SET area = :area_nueva WHERE area = :area_original");
        $stmt->bindParam(':area_nueva', $area_nueva);
        $stmt->bindParam(':area_original', $area_original);
        $stmt->execute();
        
        header("Location: index.php?mensaje=Área actualizada correctamente");
        exit();
    } catch(PDOException $e) {
        header("Location: index.php?error=Error al actualizar el área: " . $e->getMessage());
        exit();
    }
}
?>