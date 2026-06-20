<?php
header('Content-Type: application/json');
require_once __DIR__ . '/conexion.php';

// Obtener todas las unidades ocupadas
$sqlUnidades = "SELECT id_unidad AS id FROM propietario_unidad";
$resUnidades = $conexion->query($sqlUnidades);
$unidadesOcupadas = [];
if ($resUnidades) {
    while ($row = $resUnidades->fetch_assoc()) {
        $unidadesOcupadas[] = $row['id'];
    }
}

// Obtener usernames
$sqlUsernames = "SELECT username FROM usuarios";
$resUsernames = $conexion->query($sqlUsernames);
$usernames = [];
if ($resUsernames) {
    while ($row = $resUsernames->fetch_assoc()) {
        $usernames[] = $row['username'];
    }
}

// Obtener emails
$sqlEmails = "SELECT email FROM usuarios";
$resEmails = $conexion->query($sqlEmails);
$emails = [];
if ($resEmails) {
    while ($row = $resEmails->fetch_assoc()) {
        $emails[] = $row['email'];
    }
}

// Obtener cedulas
$sqlCedulas = "SELECT cedula FROM usuarios";
$resCedulas = $conexion->query($sqlCedulas);
$cedulas = [];
if ($resCedulas) {
    while ($row = $resCedulas->fetch_assoc()) {
        $cedulas[] = $row['cedula'];
    }
}

echo json_encode([
    "ok" => true,
    "occupiedUnits" => $unidadesOcupadas,
    "usernames" => $usernames,
    "emails" => $emails,
    "cedulas" => $cedulas
]);

$conexion->close();
?>
