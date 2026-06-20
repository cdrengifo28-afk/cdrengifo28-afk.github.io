<?php
header('Content-Type: application/json');
require_once __DIR__ . '/conexion.php';

$datos = json_decode(file_get_contents("php://input"), true);

if (!$datos) {
    echo json_encode(["ok" => false, "msg" => "No se recibieron datos"]);
    exit;
}

$action = isset($datos['action']) ? $datos['action'] : '';
$cedula = isset($datos['cedula']) ? $conexion->real_escape_string($datos['cedula']) : '';

if (!$cedula) {
    echo json_encode(["ok" => false, "msg" => "Cédula no proporcionada"]);
    exit;
}

if ($action === 'search') {
    // Buscar si el usuario existe
    $sql = "SELECT cedula FROM usuarios WHERE cedula = '$cedula'";
    $resultado = $conexion->query($sql);
    
    if ($resultado && $resultado->num_rows > 0) {
        echo json_encode(["ok" => true, "msg" => "Propietario encontrado"]);
    } else {
        echo json_encode(["ok" => false, "msg" => "No se encontró ningún propietario registrado con esa cédula."]);
    }
} elseif ($action === 'verify') {
    $answers = isset($datos['answers']) ? $datos['answers'] : null;
    $new_password = isset($datos['new_password']) ? $datos['new_password'] : '';

    if (!$answers || !$new_password) {
        echo json_encode(["ok" => false, "msg" => "Datos incompletos para verificación y cambio de contraseña"]);
        exit;
    }

    // Buscar respuestas del usuario en la base de datos
    $sql = "SELECT serie_fav, color_fav, apellido_madre, nombre_mascota FROM usuarios WHERE cedula = '$cedula'";
    $resultado = $conexion->query($sql);

    if ($resultado && $resultado->num_rows > 0) {
        $usuario = $resultado->fetch_assoc();
        
        // Función para normalizar texto (recortar espacios, minúsculas, colapsar espacios internos)
        $normalize_simple = function($str) {
            $str = trim($str);
            $str = mb_strtolower($str, 'UTF-8');
            $str = preg_replace('/\s+/', ' ', $str);
            return $str;
        };

        // Función para normalizar y quitar acentos/tildes
        $normalize_accent_stripped = function($str) use ($normalize_simple) {
            $str = $normalize_simple($str);
            $from = ['á', 'é', 'í', 'ó', 'ú', 'ü', 'ñ', 'Á', 'É', 'Í', 'Ó', 'Ú', 'Ü', 'Ñ'];
            $to   = ['a', 'e', 'i', 'o', 'u', 'u', 'n', 'a', 'e', 'i', 'o', 'u', 'u', 'n'];
            return str_replace($from, $to, $str);
        };

        $db_serie = $usuario['serie_fav'];
        $db_color = $usuario['color_fav'];
        $db_madre = $usuario['apellido_madre'];
        $db_mascota = $usuario['nombre_mascota'];

        $ans_serie = isset($answers['serie']) ? $answers['serie'] : '';
        $ans_color = isset($answers['color']) ? $answers['color'] : '';
        $ans_madre = isset($answers['madre']) ? $answers['madre'] : '';
        $ans_mascota = isset($answers['mascota']) ? $answers['mascota'] : '';

        // Función de comparación que soporta respuestas encriptadas y en texto plano, con y sin acentos
        $verify_answer = function($input, $stored) use ($normalize_simple, $normalize_accent_stripped) {
            if (strpos($stored, '$2y$') === 0 && strlen($stored) === 60) {
                // 1. Intentar verificación con acentos
                if (password_verify($normalize_simple($input), $stored)) {
                    return true;
                }
                // 2. Intentar verificación sin acentos
                if (password_verify($normalize_accent_stripped($input), $stored)) {
                    return true;
                }
                return false;
            }
            
            // Texto plano
            if ($normalize_simple($input) === $normalize_simple($stored)) {
                return true;
            }
            return $normalize_accent_stripped($input) === $normalize_accent_stripped($stored);
        };

        $match = $verify_answer($ans_serie, $db_serie) &&
                 $verify_answer($ans_color, $db_color) &&
                 $verify_answer($ans_madre, $db_madre) &&
                 $verify_answer($ans_mascota, $db_mascota);

        if ($match) {
            // Actualizar la contraseña
            $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
            $safe_password = $conexion->real_escape_string($hashed_password);
            
            $updateSql = "UPDATE usuarios SET password = '$safe_password' WHERE cedula = '$cedula'";
            if ($conexion->query($updateSql) === TRUE) {
                echo json_encode(["ok" => true, "msg" => "¡Verificación Exitosa! Su contraseña ha sido actualizada. Redirigiendo al login..."]);
            } else {
                echo json_encode(["ok" => false, "msg" => "Error al actualizar la contraseña en la base de datos: " . $conexion->error]);
            }
        } else {
            echo json_encode(["ok" => false, "msg" => "Una o más respuestas de seguridad son incorrectas. Intente de nuevo."]);
        }
    } else {
        echo json_encode(["ok" => false, "msg" => "Propietario no encontrado en el sistema"]);
    }
} else {
    echo json_encode(["ok" => false, "msg" => "Acción no válida"]);
}

$conexion->close();
?>
