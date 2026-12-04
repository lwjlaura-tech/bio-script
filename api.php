<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'ok' => false,
        'mensaje' => 'Metodo no permitido. Envia una solicitud POST con el codigo fuente.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

require_once __DIR__ . '/bioscript.php';

try {
    $entradaCruda = file_get_contents('php://input');
    $codigo = null;

    if (is_string($entradaCruda) && trim($entradaCruda) !== '') {
        $datosJson = json_decode($entradaCruda, true);
        if (is_array($datosJson) && array_key_exists('codigo', $datosJson)) {
            $codigo = $datosJson['codigo'];
        }
    }

    if ($codigo === null && isset($_POST['codigo'])) {
        $codigo = $_POST['codigo'];
    }

    if (!is_string($codigo)) {
        http_response_code(400);
        echo json_encode([
            'ok' => false,
            'mensaje' => 'Falta el campo "codigo" (texto) en la solicitud.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $resultado = AnalizarPrograma($codigo);

    echo json_encode([
        'ok'        => true,
        'resultado' => $resultado
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok'      => false,
        'mensaje' => 'Error interno del servidor: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
