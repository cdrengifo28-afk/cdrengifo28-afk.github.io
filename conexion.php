<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "samanes"; // Cambia esto al nombre de tu base de datos

// Habilitar el reporte de errores en mysqli para lanzar excepciones
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conexion = new mysqli($host, $user, $pass, $db);
    
    if ($conexion->connect_error) {
        throw new Exception($conexion->connect_error);
    }
    
    // Configurar caracteres para no tener problemas con las tildes y ñ
    $conexion->set_charset("utf8");
} catch (Throwable $e) {
    // Retornar error de conexión en formato JSON, ya que todo el backend responde en JSON
    header('Content-Type: application/json');
    echo json_encode([
        "ok" => false,
        "msg" => "Error de conexión a la base de datos: " . $e->getMessage()
    ]);
    exit;
}
?>