<?php
// ============================================================
//  walkover.php — LIVOSUR
//  Guarda penalizaciones de walkover por (divisional, equipo)
//  en datos/walkover.csv. Modo UPSERT: una fila por par; si ya
//  existe, se actualiza el valor. Compatible con PHP 7.4.
//
//  Endpoints:
//    GET  ?action=list  -> JSON con los walkovers guardados
//    POST {divisional, equipo, valor}  -> guarda/actualiza (valor entero < 0)
// ============================================================
header('Access-Control-Allow-Origin: *');

// EDITAR: hash SHA-256 de la clave de administración. Para generar uno nuevo:
//   python3 -c "import hashlib;print(hashlib.sha256('TU_CLAVE'.encode()).hexdigest())"
define('WO_CLAVE_HASH', '276e5b7fe6ccab8446e4780c3d51f23fddee14dda843d0bd0a009b89f0ae4ff0');

$DATA_DIR = __DIR__ . '/../datos';
$CSV_FILE = $DATA_DIR . '/walkover.csv';
$HEADER   = ['Divisional', 'Equipo', 'Valor', 'Timestamp'];

if (!is_dir($DATA_DIR)) {
    mkdir($DATA_DIR, 0755, true);
}

// ── Lee el CSV existente como lista de filas asociativas ──
// Detecta el delimitador (',' o ';') por si el archivo fue re-guardado en Excel.
function leer_csv($file)
{
    $rows = [];
    if (!is_file($file) || ($fp = fopen($file, 'r')) === false) {
        return $rows;
    }
    $headerLine = fgets($fp); // descarta cabecera (incluye BOM)
    $delim = ($headerLine !== false && substr_count($headerLine, ';') > substr_count($headerLine, ',')) ? ';' : ',';
    while (($r = fgetcsv($fp, 0, $delim)) !== false) {
        if (count($r) < 3 || trim($r[0]) === '') {
            continue;
        }
        $rows[] = [
            'divisional' => $r[0],
            'equipo'     => isset($r[1]) ? $r[1] : '',
            'valor'      => isset($r[2]) ? $r[2] : '',
            'timestamp'  => isset($r[3]) ? $r[3] : '',
        ];
    }
    fclose($fp);
    return $rows;
}

// ── Reescribe el CSV completo en formato canónico (coma, comillas, BOM, \n) ──
function escribir_csv($file, $header, $rows)
{
    $esc = function ($v) {
        return '"' . str_replace('"', '""', (string) $v) . '"';
    };
    $out = "\xEF\xBB\xBF" . implode(',', $header) . "\n";
    foreach ($rows as $row) {
        $out .= implode(',', [
            $esc($row['divisional']),
            $esc($row['equipo']),
            $esc($row['valor']),
            $esc($row['timestamp']),
        ]) . "\n";
    }
    return file_put_contents($file, $out, LOCK_EX) !== false;
}

// Recorta respetando multibyte si la extensión mbstring está disponible.
function recortar($s, $n)
{
    return function_exists('mb_substr') ? mb_substr($s, 0, $n) : substr($s, 0, $n);
}

$action = isset($_GET['action']) ? $_GET['action'] : '';

// ── GET ?action=list : walkovers guardados ──
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'list') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => true, 'rows' => leer_csv($CSV_FILE)], JSON_UNESCAPED_UNICODE);
    exit;
}

// ── POST : guardar (upsert) ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');

    $data = json_decode(file_get_contents('php://input'), true);
    if (!is_array($data)) {
        http_response_code(400);
        echo json_encode(['error' => 'Datos inválidos']);
        exit;
    }

    // Autenticación: clave compartida obligatoria para escribir.
    $clave = isset($data['clave']) ? (string) $data['clave'] : '';
    if (!hash_equals(WO_CLAVE_HASH, hash('sha256', $clave))) {
        http_response_code(401);
        echo json_encode(['error' => 'Clave incorrecta']);
        exit;
    }

    $divIn = isset($data['divisional']) ? $data['divisional'] : '';
    $eqIn  = isset($data['equipo']) ? $data['equipo'] : '';
    $divisional = recortar(trim((string) $divIn), 120);
    $equipo     = recortar(trim((string) $eqIn), 120);
    if ($divisional === '' || $equipo === '') {
        http_response_code(422);
        echo json_encode(['error' => 'Divisional y equipo son obligatorios']);
        exit;
    }

    $valor = filter_var(isset($data['valor']) ? $data['valor'] : null, FILTER_VALIDATE_INT);
    if ($valor === false || $valor >= 0) {
        http_response_code(422);
        echo json_encode(['error' => 'El valor debe ser un entero negativo (-1, -2, …)']);
        exit;
    }

    // Upsert inmutable: reconstruyo la lista en vez de mutar la fila existente.
    $existentes = leer_csv($CSV_FILE);
    $nuevo = [
        'divisional' => $divisional,
        'equipo'     => $equipo,
        'valor'      => $valor,
        'timestamp'  => date('Y-m-d H:i:s'),
    ];
    $resultantes = [];
    $actualizado = false;
    foreach ($existentes as $row) {
        if ($row['divisional'] === $divisional && $row['equipo'] === $equipo) {
            $resultantes[] = $nuevo;
            $actualizado   = true;
        } else {
            $resultantes[] = $row;
        }
    }
    if (!$actualizado) {
        $resultantes[] = $nuevo;
    }

    if (!escribir_csv($CSV_FILE, $HEADER, $resultantes)) {
        http_response_code(500);
        echo json_encode(['error' => 'No se pudo escribir el archivo']);
        exit;
    }

    echo json_encode([
        'ok'          => true,
        'divisional'  => $divisional,
        'equipo'      => $equipo,
        'valor'       => $valor,
        'actualizado' => $actualizado,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// ── Método no soportado ──
header('Content-Type: application/json; charset=utf-8');
http_response_code(405);
echo json_encode(['error' => 'Método no permitido']);
