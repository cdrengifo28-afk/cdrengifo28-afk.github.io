<?php
header('Content-Type: application/json');
require_once __DIR__ . '/conexion.php';

// Si es una petición GET, devolvemos los datos públicos de validación (unidades ocupadas, cedulas, usernames, emails)
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $occupied = [];
    $res = $conexion->query("SELECT id_unidad FROM propietario_unidad");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $occupied[] = $row['id_unidad'];
        }
    }

    $cedulas = [];
    $usernames = [];
    $emails = [];
    $resUsers = $conexion->query("SELECT cedula, username, email FROM usuarios");
    if ($resUsers) {
        while ($row = $resUsers->fetch_assoc()) {
            $cedulas[] = $row['cedula'];
            $usernames[] = $row['username'];
            $emails[] = $row['email'];
        }
    }

    echo json_encode([
        "ok" => true,
        "occupiedUnits" => $occupied,
        "cedulas" => $cedulas,
        "usernames" => $usernames,
        "emails" => $emails
    ]);
    $conexion->close();
    exit;
}

// Capturar el JSON enviado desde JavaScript (POST)
$datos = json_decode(file_get_contents("php://input"), true);

if (!$datos) {
    echo json_encode(["ok" => false, "msg" => "No se recibieron datos"]);
    exit;
}

// Extraer variables principales
$cedula = $conexion->real_escape_string($datos['cedula']);
$nombre = $conexion->real_escape_string($datos['nombre']);
$apellido = $conexion->real_escape_string($datos['apellido']);
$email = $conexion->real_escape_string($datos['email']);
$username = $conexion->real_escape_string($datos['username']);
$plain_password = $datos['password'];
$hashed_password = password_hash($plain_password, PASSWORD_BCRYPT);
$password = $conexion->real_escape_string($hashed_password);
$telefono = $conexion->real_escape_string($datos['telefono']);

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

// Normalizar (quitando acentos) y hashear preguntas de seguridad para evitar almacenamiento en texto plano
$serie_hash = password_hash($normalize_accent_stripped($datos['serieFav']), PASSWORD_BCRYPT);
$color_hash = password_hash($normalize_accent_stripped($datos['colorFav']), PASSWORD_BCRYPT);
$madre_hash = password_hash($normalize_accent_stripped($datos['apellidoMadre']), PASSWORD_BCRYPT);
$mascota_hash = password_hash($normalize_accent_stripped($datos['nombreMascota']), PASSWORD_BCRYPT);

$serie = $conexion->real_escape_string($serie_hash);
$color = $conexion->real_escape_string($color_hash);
$madre = $conexion->real_escape_string($madre_hash);
$mascota = $conexion->real_escape_string($mascota_hash);
$unidades = $datos['unidades']; // Esto es un array

// 1. Insertar el Usuario
foreach ($unidades as $unidad) {
    $id_unidad = $conexion->real_escape_string($unidad['id']);
    
    $checkUnidad = $conexion->query("SELECT cedula_usuario FROM propietario_unidad WHERE id_unidad = '$id_unidad'");
    if ($checkUnidad && $checkUnidad->num_rows > 0) {
        // Si ya existe un registro para este apartamento, cancelamos todo el proceso
        echo json_encode([
            "ok" => false, 
            "msg" => "El apartamento o unidad '$id_unidad' ya se encuentra registrado por otro propietario en el sistema."
        ]);
        exit;
    }
}

// =========================================================================
// 1. Insertar el Usuario (Solo si todos sus apartamentos están libres)
// =========================================================================
$sqlUsuario = "INSERT INTO usuarios (cedula, nombre, apellido, telefono, email, username, password, serie_fav, color_fav, apellido_madre, nombre_mascota) 
               VALUES ('$cedula', '$nombre', '$apellido', '$telefono', '$email', '$username', '$password', '$serie', '$color', '$madre', '$mascota')";

if ($conexion->query($sqlUsuario) === TRUE) {
    
    // 2. Insertar las unidades en la tabla puente de forma masiva
    $erroresUnidades = 0;
    foreach ($unidades as $unidad) {
        $id_unidad = $conexion->real_escape_string($unidad['id']);
        $sqlUnidad = "INSERT INTO propietario_unidad (cedula_usuario, id_unidad) VALUES ('$cedula', '$id_unidad')";
        if (!$conexion->query($sqlUnidad)) {
            $erroresUnidades++;
        }
    }

    if ($erroresUnidades > 0) {
        echo json_encode(["ok" => false, "msg" => "Usuario creado, pero hubo un problema asignando algunas unidades internas."]);
    } else {
        echo json_encode(["ok" => true, "msg" => "¡Registro completado con éxito en Los Samanes!"]);
    }

} else {
    // ¡EL CAMBIO CLAVE AQUÍ! Si falla, nos dirá exactamente QUÉ columna o campo está mal en la BD
    echo json_encode([
        "ok" => false, 
        "msg" => "Error de MySQL: " . $conexion->error 
    ]);
}
?>