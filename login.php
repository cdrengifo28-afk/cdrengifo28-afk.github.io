<?php
header('Content-Type: application/json');
require_once __DIR__ . '/conexion.php';

$datos = json_decode(file_get_contents("php://input"), true);
$identificador = $conexion->real_escape_string($datos['identifier']);
$password_input = $datos['password'];

// Buscar usuario por username o cédula
$sql = "SELECT * FROM usuarios WHERE username = '$identificador' OR cedula = '$identificador'";
$resultado = $conexion->query($sql);

if ($resultado && $resultado->num_rows > 0) {
    $usuario = $resultado->fetch_assoc();
    
    // Verificar si la contraseña coincide (soportando encriptado y texto plano heredado)
    $verify_password = function($input, $stored) {
        if (strpos($stored, '$2y$') === 0 && strlen($stored) === 60) {
            return password_verify($input, $stored);
        }
        return $input === $stored;
    };

    if ($verify_password($password_input, $usuario['password'])) {
        $cedula = $usuario['cedula'];
        
        // Buscar los apartamentos que le pertenecen
        $sqlUnidades = "SELECT u.id_unidad AS id, u.descripcion AS display 
                        FROM propietario_unidad pu 
                        JOIN unidades u ON pu.id_unidad = u.id_unidad 
                        WHERE pu.cedula_usuario = '$cedula'";
                        
        $resultadoUnidades = $conexion->query($sqlUnidades);
        $unidades = [];
        while($row = $resultadoUnidades->fetch_assoc()) {
            $unidades[] = $row;
        }
        
        $usuario['unidades'] = $unidades;
        
        // Por seguridad, no devolvemos la contraseña al JavaScript
        unset($usuario['password']); 

        echo json_encode(["ok" => true, "usuario" => $usuario]);
    } else {
        echo json_encode(["ok" => false, "msg" => "Credenciales incorrectas"]);
    }
} else {
    echo json_encode(["ok" => false, "msg" => "Credenciales incorrectas"]);
}

$conexion->close();
?>