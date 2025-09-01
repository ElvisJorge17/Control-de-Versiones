<?php
require_once '../conexion.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $area = $_POST['area'];
    $sistema = $_POST['sistema'];
    
    // Si seleccionó "otro", usar el valor del campo de texto
    if ($sistema === 'otro' && !empty($_POST['otro_sistema'])) {
        $sistema = $_POST['otro_sistema'];
    }

    try {
        $stmt = $conn->prepare("INSERT INTO area_sistemas (area, sistema) VALUES (:area, :sistema)");
        $stmt->bindParam(':area', $area);
        $stmt->bindParam(':sistema', $sistema);
        $stmt->execute();
        
        header("Location: index.php?mensaje=Sistema agregado correctamente");
        exit();
    } catch(PDOException $e) {
        if ($e->getCode() == 23000) {
            header("Location: index.php?error=Este sistema ya existe en el área");
        } else {
            header("Location: index.php?error=Error al agregar el sistema: " . $e->getMessage());
        }
        exit();
    }
}
?>