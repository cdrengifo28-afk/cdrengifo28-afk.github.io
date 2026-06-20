<?php
header('Content-Type: application/json');
require_once __DIR__ . '/conexion.php';

// Leer el JSON recibido
$datos = json_decode(file_get_contents("php://input"), true);
$action = isset($datos['action']) ? $datos['action'] : (isset($_GET['action']) ? $_GET['action'] : '');

if ($action === 'list') {
    $sql = "SELECT cedula, nombre, apellido, telefono, email, username FROM usuarios WHERE username != 'admin'";
    $resultado = $conexion->query($sql);
    
    $usuarios = [];
    if ($resultado) {
        while ($user = $resultado->fetch_assoc()) {
            $cedula = $user['cedula'];
            
            // Buscar las unidades del residente
            $sqlUnidades = "SELECT u.id_unidad AS id, u.descripcion AS display 
                            FROM propietario_unidad pu 
                            JOIN unidades u ON pu.id_unidad = u.id_unidad 
                            WHERE pu.cedula_usuario = '$cedula'";
            $resUnidades = $conexion->query($sqlUnidades);
            
            $unidades = [];
            if ($resUnidades) {
                while ($u = $resUnidades->fetch_assoc()) {
                    $unidades[] = $u;
                }
            }
            $user['unidades'] = $unidades;
            $usuarios[] = $user;
        }
    }
    
    echo json_encode(["ok" => true, "usuarios" => $usuarios]);

} elseif ($action === 'delete') {
    $cedula = isset($datos['cedula']) ? $conexion->real_escape_string($datos['cedula']) : '';
    
    if (!$cedula) {
        echo json_encode(["ok" => false, "msg" => "Cédula no proporcionada."]);
        exit;
    }
    
    // 1. Eliminar relaciones en la tabla relacional propietario_unidad
    $sqlDeletePu = "DELETE FROM propietario_unidad WHERE cedula_usuario = '$cedula'";
    $conexion->query($sqlDeletePu);
    
    // 2. Eliminar el usuario de la tabla usuarios
    $sqlDeleteUser = "DELETE FROM usuarios WHERE cedula = '$cedula'";
    
    if ($conexion->query($sqlDeleteUser) === TRUE) {
        echo json_encode(["ok" => true, "msg" => "¡Propietario eliminado y unidades liberadas con éxito!"]);
    } else {
        echo json_encode(["ok" => false, "msg" => "Error al eliminar usuario de la base de datos: " . $conexion->error]);
    }

} else {
    echo json_encode(["ok" => false, "msg" => "Acción no válida."]);
}

$conexion->close();
?>
