<?php
ob_start(); // captura output accidental para que header() no falle
/**
 * actualizador.php — LIVOSUR Standings Updater
 *
 * Scrapes Ronda Ascenso y Ronda Descenso de dataproject.com
 * y genera datos.js con los totales (Regular + Ronda).
 *
 * Uso:
 *   CLI:  php actualizador.php
 *   Web:  http://servidor/actualizador.php
 *   Cron: 0 * * * * php /ruta/actualizador.php >> /ruta/actualizador.log 2>&1
 */

// ============================================================
// CONFIGURACIÓN — editar aquí al agregar divisionales
// ============================================================

$DIVISIONALES_CONFIG = [

  "APERTURA 2026 — MASCULINO PRIMERA" => [
    "url" => "https://livosur-web.dataproject.com/CompetitionStandings.aspx?ID=228&PID=246",
    // Datos fijos de Ronda Regular (no cambian)
    "regular" => [
      "LAGOMAR"            => ["ptsRegular" => 16, "pj" => 9, "pg" => 7, "pp" => 2],
      "BOHEMIOS"           => ["ptsRegular" => 17, "pj" => 9, "pg" => 8, "pp" => 1],
      "CBR A"              => ["ptsRegular" => 17, "pj" => 9, "pg" => 8, "pp" => 1],
      "PARADA 6"           => ["ptsRegular" => 14, "pj" => 9, "pg" => 5, "pp" => 4],
      "COLEGIO ARETEIA"    => ["ptsRegular" => 14, "pj" => 9, "pg" => 5, "pp" => 4],
      "CBPS AZUL"          => ["ptsRegular" => 13, "pj" => 9, "pg" => 4, "pp" => 5],
      "CBPS ROJO"          => ["ptsRegular" => 12, "pj" => 9, "pg" => 3, "pp" => 6],
      "ENFOQUE"            => ["ptsRegular" => 12, "pj" => 9, "pg" => 3, "pp" => 6],
      "KONRAD & Asociados" => ["ptsRegular" => 11, "pj" => 9, "pg" => 2, "pp" => 7],
      "UDELAR"             => ["ptsRegular" =>  9, "pj" => 9, "pg" => 0, "pp" => 9],
    ],
    // Orden final: top 5 van a Ascenso, bot 5 a Descenso
    "orden_ascenso" => ["LAGOMAR","BOHEMIOS","CBR A","PARADA 6","COLEGIO ARETEIA"],
    "orden_descenso" => ["ENFOQUE","CBPS AZUL","CBPS ROJO","UDELAR","KONRAD & Asociados"],
  ],

  "APERTURA 2026 — MASCULINO A" => [
    "url" => "https://livosur-web.dataproject.com/CompetitionStandings.aspx?ID=229&PID=247",
    "regular" => [
      "ARRIETA - CDV"      => ["ptsRegular" => 18, "pj" => 9, "pg" => 9, "pp" => 0],
      "JUAN FERREIRA"      => ["ptsRegular" => 16, "pj" => 9, "pg" => 7, "pp" => 2],
      "HEBRAICA Y MACABI J"=> ["ptsRegular" => 16, "pj" => 9, "pg" => 7, "pp" => 2],
      "ENFOQUE B"          => ["ptsRegular" => 14, "pj" => 9, "pg" => 5, "pp" => 4],
      "AIRES PUROS"        => ["ptsRegular" => 14, "pj" => 9, "pg" => 5, "pp" => 4],
      "CBPS S"             => ["ptsRegular" => 13, "pj" => 9, "pg" => 4, "pp" => 5],
      "CANELON CHICO"      => ["ptsRegular" => 12, "pj" => 9, "pg" => 3, "pp" => 6],
      "NACIONAL B"         => ["ptsRegular" => 11, "pj" => 9, "pg" => 2, "pp" => 7],
      "COLEGIO ARETEIA B"  => ["ptsRegular" => 11, "pj" => 9, "pg" => 2, "pp" => 7],
      "PLAYA PASCUAL"      => ["ptsRegular" => 10, "pj" => 9, "pg" => 1, "pp" => 8],
    ],
    "orden_ascenso" => ["ARRIETA - CDV","JUAN FERREIRA","HEBRAICA Y MACABI J","AIRES PUROS","ENFOQUE B"],
    "orden_descenso" => ["NACIONAL B","CBPS S","CANELON CHICO","COLEGIO ARETEIA B","PLAYA PASCUAL"],
  ],

  "APERTURA 2026 — MASCULINO B" => [
    "url" => "https://livosur-web.dataproject.com/CompetitionStandings.aspx?ID=230&PID=248",
    "regular" => [
      "OLIMPIA"            => ["ptsRegular" => 17, "pj" => 9, "pg" => 8, "pp" => 1],
      "TINTOCO"            => ["ptsRegular" => 16, "pj" => 9, "pg" => 7, "pp" => 2],
      "CBR L"              => ["ptsRegular" => 16, "pj" => 9, "pg" => 7, "pp" => 2],
      "DEPORTIVO MALDONADO"=> ["ptsRegular" => 15, "pj" => 9, "pg" => 6, "pp" => 3],
      "COLEGIO SAN PABLO"  => ["ptsRegular" => 13, "pj" => 9, "pg" => 4, "pp" => 5],
      "MALVIN"             => ["ptsRegular" => 12, "pj" => 9, "pg" => 3, "pp" => 6],
      "LA PAZ Voley"       => ["ptsRegular" => 12, "pj" => 9, "pg" => 3, "pp" => 6],
      "BUCEO VOLEY"        => ["ptsRegular" => 12, "pj" => 9, "pg" => 3, "pp" => 6],
      "UNION SRS"          => ["ptsRegular" => 11, "pj" => 9, "pg" => 2, "pp" => 7],
      "PAN DE AZUCAR"      => ["ptsRegular" => 11, "pj" => 9, "pg" => 2, "pp" => 7],
    ],
    "orden_ascenso" => ["CBR L","OLIMPIA","TINTOCO","DEPORTIVO MALDONADO","COLEGIO SAN PABLO"],
    "orden_descenso" => ["BUCEO VOLEY","LA PAZ Voley","PAN DE AZUCAR","UNION SRS","MALVIN"],
  ],

  "APERTURA 2026 — MASCULINO C" => [
    "url" => "https://livosur-web.dataproject.com/CompetitionStandings.aspx?ID=231&PID=249",
    "regular" => [
      "HALCONES TIEMPO CERO" => ["ptsRegular" => 17, "pj" => 9, "pg" => 8, "pp" => 1],
      "MIRAMAR"              => ["ptsRegular" => 16, "pj" => 9, "pg" => 7, "pp" => 2],
      "DEPORTIVO MONTAÑES"   => ["ptsRegular" => 16, "pj" => 9, "pg" => 7, "pp" => 2],
      "INSTITUTO BETA"       => ["ptsRegular" => 14, "pj" => 9, "pg" => 5, "pp" => 4],
      "BOHEMIOS J"           => ["ptsRegular" => 14, "pj" => 9, "pg" => 5, "pp" => 4],
      "ACJ"                  => ["ptsRegular" => 13, "pj" => 9, "pg" => 4, "pp" => 5],
      "EVP Punta"            => ["ptsRegular" => 12, "pj" => 9, "pg" => 3, "pp" => 6],
      "SJC - AMIGOS"         => ["ptsRegular" => 11, "pj" => 9, "pg" => 2, "pp" => 7],
      "AIRES PUROS B"        => ["ptsRegular" => 11, "pj" => 9, "pg" => 2, "pp" => 7],
      "COLEGIO ARETEIA C"    => ["ptsRegular" => 11, "pj" => 9, "pg" => 2, "pp" => 7],
    ],
    "orden_ascenso"  => ["HALCONES TIEMPO CERO","MIRAMAR","DEPORTIVO MONTAÑES","INSTITUTO BETA","BOHEMIOS J"],
    "orden_descenso" => ["ACJ","EVP Punta","SJC - AMIGOS","AIRES PUROS B","COLEGIO ARETEIA C"],
  ],

  "APERTURA 2026 — FEMENINO PRIMERA" => [
    "url" => "https://livosur-web.dataproject.com/CompetitionStandings.aspx?ID=239&PID=257",
    "regular" => [
      "JUAN FERREIRA"          => ["ptsRegular" => 17, "pj" => 9, "pg" => 8, "pp" => 1],
      "CBR A"                  => ["ptsRegular" => 17, "pj" => 9, "pg" => 8, "pp" => 1],
      "CBR B"                  => ["ptsRegular" => 16, "pj" => 9, "pg" => 7, "pp" => 2],
      "ARRIETA - CDV"          => ["ptsRegular" => 15, "pj" => 9, "pg" => 6, "pp" => 3],
      "OLIMPIA"                => ["ptsRegular" => 15, "pj" => 9, "pg" => 6, "pp" => 3],
      "NACIONAL"               => ["ptsRegular" => 12, "pj" => 9, "pg" => 3, "pp" => 6],
      "ENFOQUE"                => ["ptsRegular" => 12, "pj" => 9, "pg" => 3, "pp" => 6],
      "BOHEMIOS J"             => ["ptsRegular" => 11, "pj" => 9, "pg" => 2, "pp" => 7],
      "DEFENSOR DE MALDONADO"  => ["ptsRegular" => 11, "pj" => 9, "pg" => 2, "pp" => 7],
      "BIGUA"                  => ["ptsRegular" =>  9, "pj" => 9, "pg" => 0, "pp" => 9],
    ],
    "orden_ascenso"  => ["JUAN FERREIRA","CBR A","CBR B","ARRIETA - CDV","OLIMPIA"],
    "orden_descenso" => ["NACIONAL","ENFOQUE","BOHEMIOS J","DEFENSOR DE MALDONADO","BIGUA"],
  ],

  "APERTURA 2026 — FEMENINO A" => [
    "url" => "https://livosur-web.dataproject.com/CompetitionStandings.aspx?ID=240&PID=258",
    "regular" => [
      "NACIONAL B"              => ["ptsRegular" => 16, "pj" => 9, "pg" => 7, "pp" => 2],
      "BAGE"                    => ["ptsRegular" => 15, "pj" => 9, "pg" => 6, "pp" => 3],
      "PLAZA HELVETICO"         => ["ptsRegular" => 15, "pj" => 9, "pg" => 6, "pp" => 3],
      "BIGUA BIARRITZ"          => ["ptsRegular" => 15, "pj" => 9, "pg" => 6, "pp" => 3],
      "HEBRAICA Y MACABI"       => ["ptsRegular" => 14, "pj" => 9, "pg" => 5, "pp" => 4],
      "NAUTICO"                 => ["ptsRegular" => 14, "pj" => 9, "pg" => 5, "pp" => 4],
      "BOHEMIOS"                => ["ptsRegular" => 14, "pj" => 9, "pg" => 5, "pp" => 4],
      "ARRIETA-CDV-CENTENARIO"  => ["ptsRegular" => 12, "pj" => 9, "pg" => 3, "pp" => 6],
      "LA FRANJA"               => ["ptsRegular" => 10, "pj" => 9, "pg" => 1, "pp" => 8],
      "SJ DE CARRASCO B"        => ["ptsRegular" => 10, "pj" => 9, "pg" => 1, "pp" => 8],
    ],
    "orden_ascenso"  => ["NACIONAL B","BAGE","PLAZA HELVETICO","BIGUA BIARRITZ","HEBRAICA Y MACABI"],
    "orden_descenso" => ["NAUTICO","BOHEMIOS","ARRIETA-CDV-CENTENARIO","LA FRANJA","SJ DE CARRASCO B"],
  ],

  "APERTURA 2026 — FEMENINO B" => [
    "url" => "https://livosur-web.dataproject.com/CompetitionStandings.aspx?ID=241&PID=259",
    "regular" => [
      "MIRAMAR"           => ["ptsRegular" => 17, "pj" => 9, "pg" => 8, "pp" => 1],
      "CORDON FUCSIA"     => ["ptsRegular" => 16, "pj" => 9, "pg" => 7, "pp" => 2],
      "C Y V"             => ["ptsRegular" => 15, "pj" => 9, "pg" => 6, "pp" => 3],
      "SJ DE CARRASCO A"  => ["ptsRegular" => 15, "pj" => 9, "pg" => 6, "pp" => 3],
      "CBPS AZUL"         => ["ptsRegular" => 14, "pj" => 9, "pg" => 5, "pp" => 4],
      "MALVIN"            => ["ptsRegular" => 13, "pj" => 9, "pg" => 4, "pp" => 5],
      "PAQUE"             => ["ptsRegular" => 13, "pj" => 9, "pg" => 4, "pp" => 5],
      "SJC - MAXI VOLEY"  => ["ptsRegular" => 13, "pj" => 9, "pg" => 4, "pp" => 5],
      "P4 - YONI VOLEY"   => ["ptsRegular" =>  9, "pj" => 9, "pg" => 0, "pp" => 9],
      "MILENIAL`S"        => ["ptsRegular" => 10, "pj" => 9, "pg" => 1, "pp" => 8],
    ],
    "orden_ascenso"  => ["MIRAMAR","CORDON FUCSIA","C Y V","SJ DE CARRASCO A","CBPS AZUL"],
    "orden_descenso" => ["SJC - MAXI VOLEY","PAQUE","MALVIN","P4 - YONI VOLEY","MILENIAL`S"],
  ],

  "APERTURA 2026 — FEMENINO C" => [
    "url" => "https://livosur-web.dataproject.com/CompetitionStandings.aspx?ID=242&PID=260",
    "regular" => [
      "CANELON CHICO"           => ["ptsRegular" => 17, "pj" => 9, "pg" => 8, "pp" => 1],
      "ARRIETA - CENTENARIO U23"=> ["ptsRegular" => 17, "pj" => 9, "pg" => 8, "pp" => 1],
      "NAUTICO J"               => ["ptsRegular" => 16, "pj" => 9, "pg" => 7, "pp" => 2],
      "SAUCE B.B.C"             => ["ptsRegular" => 15, "pj" => 9, "pg" => 6, "pp" => 3],
      "UNION VECINAL AZUL"      => ["ptsRegular" => 15, "pj" => 9, "pg" => 6, "pp" => 3],
      "NAUTICO SR"              => ["ptsRegular" => 13, "pj" => 9, "pg" => 4, "pp" => 5],
      "CRANDON"                 => ["ptsRegular" => 12, "pj" => 9, "pg" => 3, "pp" => 6],
      "SJC - CHILL OUT"         => ["ptsRegular" => 11, "pj" => 9, "pg" => 2, "pp" => 7],
      "UNIVERSAL VOLEY"         => ["ptsRegular" => 10, "pj" => 9, "pg" => 1, "pp" => 8],
      "BOHEMIOS M"              => ["ptsRegular" =>  9, "pj" => 9, "pg" => 0, "pp" => 9],
    ],
    "orden_ascenso"  => ["CANELON CHICO","ARRIETA - CENTENARIO U23","NAUTICO J","SAUCE B.B.C","UNION VECINAL AZUL"],
    "orden_descenso" => ["NAUTICO SR","CRANDON","SJC - CHILL OUT","UNIVERSAL VOLEY","BOHEMIOS M"],
  ],

  // 9 equipos: 5 en Ascenso, 4 en Descenso
  "APERTURA 2026 — FEMENINO E" => [
    "url" => "https://livosur-web.dataproject.com/CompetitionStandings.aspx?ID=244&PID=262",
    "regular" => [
      "UDELAR"              => ["ptsRegular" => 16, "pj" => 8, "pg" => 8, "pp" => 0],
      "HEBRAICA Y MACABI J" => ["ptsRegular" => 14, "pj" => 8, "pg" => 6, "pp" => 2],
      "UNION SRS C"         => ["ptsRegular" => 13, "pj" => 8, "pg" => 5, "pp" => 3],
      "LAGOMAR"             => ["ptsRegular" => 13, "pj" => 8, "pg" => 5, "pp" => 3],
      "CBPS S"              => ["ptsRegular" => 12, "pj" => 8, "pg" => 4, "pp" => 4],
      "AIRES PUROS J"       => ["ptsRegular" => 11, "pj" => 8, "pg" => 3, "pp" => 5],
      "C.D.ALBATROS"        => ["ptsRegular" => 10, "pj" => 8, "pg" => 2, "pp" => 6],
      "LAS PIEDRAS MVC"     => ["ptsRegular" => 10, "pj" => 8, "pg" => 2, "pp" => 6],
      "PROGRESO"            => ["ptsRegular" =>  9, "pj" => 8, "pg" => 1, "pp" => 7],
    ],
    "orden_ascenso"  => ["UDELAR","HEBRAICA Y MACABI J","UNION SRS C","LAGOMAR","CBPS S"],
    "orden_descenso" => ["AIRES PUROS J","C.D.ALBATROS","LAS PIEDRAS MVC","PROGRESO"],
  ],

];

// ============================================================
// DIVISIONALES EN RONDA REGULAR (sin Ascenso/Descenso todavía)
// Se scrapea la tabla oficial completa: nombre, pts, PJ, PG, PP, sets.
// total = pts oficiales (2 x ganado + 1 x perdido); ptsRonda = 0.
// ============================================================

$DIVISIONALES_REGULAR = [
  "APERTURA 2026 — MASCULINO D" => "https://livosur-web.dataproject.com/CompetitionStandings.aspx?ID=232&PID=250",
  "APERTURA 2026 — MASCULINO E" => "https://livosur-web.dataproject.com/CompetitionStandings.aspx?ID=233&PID=251",
  "APERTURA 2026 — MASCULINO F" => "https://livosur-web.dataproject.com/CompetitionStandings.aspx?ID=234&PID=252",
  "APERTURA 2026 — MASCULINO G" => "https://livosur-web.dataproject.com/CompetitionStandings.aspx?ID=235&PID=253",
  "APERTURA 2026 — MASCULINO H" => "https://livosur-web.dataproject.com/CompetitionStandings.aspx?ID=236&PID=254",
  "APERTURA 2026 — MASCULINO I" => "https://livosur-web.dataproject.com/CompetitionStandings.aspx?ID=237&PID=255",
  "APERTURA 2026 — MASCULINO J" => "https://livosur-web.dataproject.com/CompetitionStandings.aspx?ID=238&PID=256",
  "APERTURA 2026 — MASCULINO K" => "https://livosur-web.dataproject.com/CompetitionStandings.aspx?ID=253&PID=271",
  "APERTURA 2026 — FEMENINO D"  => "https://livosur-web.dataproject.com/CompetitionStandings.aspx?ID=243&PID=261",
  "APERTURA 2026 — FEMENINO F"  => "https://livosur-web.dataproject.com/CompetitionStandings.aspx?ID=245&PID=263",
  "APERTURA 2026 — FEMENINO G"  => "https://livosur-web.dataproject.com/CompetitionStandings.aspx?ID=246&PID=264",
  "APERTURA 2026 — FEMENINO H"  => "https://livosur-web.dataproject.com/CompetitionStandings.aspx?ID=247&PID=265",
  "APERTURA 2026 — FEMENINO I"  => "https://livosur-web.dataproject.com/CompetitionStandings.aspx?ID=248&PID=266",
  "APERTURA 2026 — FEMENINO J"  => "https://livosur-web.dataproject.com/CompetitionStandings.aspx?ID=249&PID=267",
];

// ============================================================
// FUNCIONES DE SCRAPING
// ============================================================

function fetchHtml($url) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_USERAGENT      => 'Mozilla/5.0 (compatible; LIVOSUR-Updater/1.0)',
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_ENCODING       => 'gzip, deflate',
        CURLOPT_HTTPHEADER     => ['Accept: text/html,application/xhtml+xml'],
    ]);
    $html = curl_exec($ch);
    $err  = curl_error($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($html === false || $code !== 200) {
        throw new RuntimeException("Error fetching $url — HTTP $code — $err");
    }
    return $html;
}

/**
 * Extrae todas las tablas de standings de la página.
 * Devuelve array de tablas, cada una como array de filas:
 *   [['equipo'=>'...', 'pts'=>6, 'pj'=>3, 'pg'=>3, 'pp'=>0, 'swon'=>9, 'slost'=>4], ...]
 *
 * IMPORTANTE: dataproject.com NO tiene una celda de ranking numérico al inicio
 * de la fila. La estructura real (verificada contra HTML en vivo) es:
 *   [0] nombre equipo (duplicado, ej. accesibilidad)
 *   [1] celda vacía (logo)
 *   [2] nombre equipo visible
 *   [3] Ranking Points  <- esto es "pts"
 *   [4] Played (pj)
 *   [5] Won (pg)
 *   [6] Lost (pp)
 *   [7] Sets Won (swon)
 *   [8] Sets Lost (slost)
 *   [9+] Points Won/Lost, Results Breakdown, Set Ratio, Point Ratio, Penalty
 * Por eso la fila de datos real se identifica porque vals[3] es numérico
 * (Ranking Points), no por vals[0] (que es el nombre del equipo, texto).
 */
function parseTables($html) {
    libxml_use_internal_errors(true);
    $dom = new DOMDocument('1.0', 'UTF-8');
    $dom->loadHTML('<?xml encoding="UTF-8">' . $html);
    libxml_clear_errors();

    $xpath  = new DOMXPath($dom);
    $tables = [];

    // Busca todas las tablas que tengan al menos 3 filas de datos (tr > td)
    $tablasNodo = $xpath->query('//table');

    foreach ($tablasNodo as $tabla) {
        $filas = $xpath->query('.//tr[td]', $tabla);
        if ($filas->length < 3) continue; // saltar tablas de layout/nav

        $rows = [];
        foreach ($filas as $fila) {
            $celdas = $xpath->query('.//td', $fila);
            if ($celdas->length < 4) continue;

            $vals = [];
            foreach ($celdas as $celda) {
                $vals[] = trim(preg_replace('/\s+/', ' ', $celda->textContent));
            }

            // Detectar fila de datos real: la celda de Ranking Points (índice 3)
            // debe ser numérica. Descarta filas de encabezado, filas "phantom"
            // (2 celdas, versión responsive) y filas de la grilla Results Breakdown
            // (esas tienen resultados tipo "3 - 0", no números puros).
            if (!isset($vals[3]) || !is_numeric($vals[3])) continue;

            $rows[] = [
                'equipo' => strtoupper(trim($vals[0])),
                'pts'    => (int)$vals[3],
                'pj'     => isset($vals[4]) ? (int)$vals[4] : 0,
                'pg'     => isset($vals[5]) ? (int)$vals[5] : 0,
                'pp'     => isset($vals[6]) ? (int)$vals[6] : 0,
                'swon'   => isset($vals[7]) ? (int)$vals[7] : 0,
                'slost'  => isset($vals[8]) ? (int)$vals[8] : 0,
            ];
        }

        if (count($rows) >= 3) {
            $tables[] = $rows;
        }
    }

    return $tables;
}

/**
 * De todas las tablas encontradas, identifica cuál es Ascenso y cuál Descenso.
 * - Tabla con 10 filas = Ronda Regular
 * - Tablas con 5 filas = Ascenso (primera) y Descenso (segunda)
 */
function identifyRounds($tables) {
    // Tabla regular: 8-11 filas. Ronda Ascenso y Descenso: 4-6 filas.
    // Divisionales de 10 equipos tienen 5+5; de 9 equipos tienen 5+4.
    $regularTable = null;
    $smallTables  = [];
    foreach ($tables as $t) {
        $n = count($t);
        if ($n >= 8 && $n <= 11 && $regularTable === null) {
            $regularTable = $t;
        } elseif ($n >= 4 && $n <= 6) {
            $smallTables[] = $t;
        }
    }

    return [
        'regular'  => $regularTable,
        'ascenso'  => isset($smallTables[0]) ? $smallTables[0] : null,
        'descenso' => isset($smallTables[1]) ? $smallTables[1] : null,
    ];
}

/**
 * Busca un equipo en los datos de la ronda por nombre (fuzzy: ignora case y tildes).
 */
function findEquipo($nombre, $rondaRows) {
    $normalizar = function ($s) { return strtoupper(preg_replace('/[^A-Z0-9 ]/i', '', iconv('UTF-8', 'ASCII//TRANSLIT', $s))); };
    $nombreNorm = $normalizar($nombre);

    foreach ($rondaRows as $row) {
        if ($normalizar($row['equipo']) === $nombreNorm) {
            return $row;
        }
        // Coincidencia parcial: el nombre de config está contenido en el scrapeado
        if (strpos($normalizar($row['equipo']), $nombreNorm) !== false ||
            strpos($nombreNorm, $normalizar($row['equipo'])) !== false) {
            return $row;
        }
    }
    return null;
}

// ============================================================
// LÓGICA PRINCIPAL
// ============================================================

define('LOG_FILE', __DIR__ . '/../datos/actualizador.log');

function log_msg($msg) {
    $ts   = date('Y-m-d H:i:s');
    $line = "[$ts] $msg" . PHP_EOL;
    file_put_contents(LOG_FILE, $line, FILE_APPEND | LOCK_EX);
    // En CLI también mostrar en pantalla
    if (php_sapi_name() === 'cli') echo $line;
}

log_msg("=== Inicio actualizador LIVOSUR ===");

$resultado = [];
$errores   = [];

foreach ($DIVISIONALES_CONFIG as $nombre => $config) {
    log_msg("Procesando: $nombre");

    try {
        $html   = fetchHtml($config['url']);
        log_msg("  HTML recibido: " . strlen($html) . " bytes, <table> literal: " . substr_count($html, '<table') . ", primeros 150 chars: " . str_replace(["\r", "\n"], ' ', substr($html, 0, 150)));
        $tables = parseTables($html);
        log_msg("  Tablas encontradas: " . count($tables));

        $rounds = identifyRounds($tables);

        if (!$rounds['ascenso'] || !$rounds['descenso']) {
            throw new RuntimeException("No se pudieron identificar las tablas de Ascenso/Descenso. Tablas pequeñas encontradas: " . count(array_filter($tables, function ($t) { return count($t) >= 4 && count($t) <= 6; })));
        }

        log_msg("  Ronda Ascenso: " . count($rounds['ascenso']) . " equipos");
        log_msg("  Ronda Descenso: " . count($rounds['descenso']) . " equipos");

        // Construir tabla de Ascenso
        $ascensoFinal = [];
        foreach ($config['orden_ascenso'] as $posIdx => $equipoNombre) {
            $reg   = isset($config['regular'][$equipoNombre]) ? $config['regular'][$equipoNombre] : null;
            $ronda = findEquipo($equipoNombre, $rounds['ascenso']);

            if (!$reg) {
                log_msg("  AVISO: '$equipoNombre' no encontrado en datos regulares");
                continue;
            }
            if (!$ronda) {
                log_msg("  AVISO: '$equipoNombre' no encontrado en tabla Ascenso scrapeada — usando ptsRonda=0");
                $ronda = ['pts' => 0, 'pj' => 0, 'pg' => 0, 'pp' => 0];
            }

            $ptsRonda = $ronda['pts'];
            $regRow   = findEquipo($equipoNombre, isset($rounds['regular']) ? $rounds['regular'] : []);
            $swon     = (isset($regRow['swon'])  ? $regRow['swon']  : 0) + (isset($ronda['swon'])  ? $ronda['swon']  : 0);
            $slost    = (isset($regRow['slost']) ? $regRow['slost'] : 0) + (isset($ronda['slost']) ? $ronda['slost'] : 0);
            $ascensoFinal[] = [
                'pos'        => $posIdx + 1,
                'equipo'     => $equipoNombre,
                'pj'         => $reg['pj'] + $ronda['pj'],
                'pg'         => $reg['pg'] + $ronda['pg'],
                'pp'         => $reg['pp'] + $ronda['pp'],
                'ptsRegular' => $reg['ptsRegular'],
                'ptsRonda'   => $ptsRonda,
                'total'      => $reg['ptsRegular'] + $ptsRonda,
                'difSet'     => $swon - $slost,
            ];
        }

        // Ordenar por total desc; empate se desempata por diferencia de sets desc
        // (mismo criterio que aplica posiciones.html en el front al re-renderizar).
        usort($ascensoFinal, function ($a, $b) {
            return ($b['total'] - $a['total']) ?: ($b['difSet'] - $a['difSet']);
        });
        foreach ($ascensoFinal as $i => &$e) { $e['pos'] = $i + 1; }
        unset($e);

        // Construir tabla de Descenso
        $descensoFinal = [];
        foreach ($config['orden_descenso'] as $posIdx => $equipoNombre) {
            $reg   = isset($config['regular'][$equipoNombre]) ? $config['regular'][$equipoNombre] : null;
            $ronda = findEquipo($equipoNombre, $rounds['descenso']);

            if (!$reg) {
                log_msg("  AVISO: '$equipoNombre' no encontrado en datos regulares");
                continue;
            }
            if (!$ronda) {
                log_msg("  AVISO: '$equipoNombre' no encontrado en tabla Descenso scrapeada — usando ptsRonda=0");
                $ronda = ['pts' => 0, 'pj' => 0, 'pg' => 0, 'pp' => 0];
            }

            $ptsRonda = $ronda['pts'];
            $regRow   = findEquipo($equipoNombre, isset($rounds['regular']) ? $rounds['regular'] : []);
            $swon     = (isset($regRow['swon'])  ? $regRow['swon']  : 0) + (isset($ronda['swon'])  ? $ronda['swon']  : 0);
            $slost    = (isset($regRow['slost']) ? $regRow['slost'] : 0) + (isset($ronda['slost']) ? $ronda['slost'] : 0);
            $descensoFinal[] = [
                'pos'        => $posIdx + 6,
                'equipo'     => $equipoNombre,
                'pj'         => $reg['pj'] + $ronda['pj'],
                'pg'         => $reg['pg'] + $ronda['pg'],
                'pp'         => $reg['pp'] + $ronda['pp'],
                'ptsRegular' => $reg['ptsRegular'],
                'ptsRonda'   => $ptsRonda,
                'total'      => $reg['ptsRegular'] + $ptsRonda,
                'difSet'     => $swon - $slost,
            ];
        }

        // Ordenar por total desc; empate se desempata por diferencia de sets desc
        // (mismo criterio que aplica posiciones.html en el front al re-renderizar).
        usort($descensoFinal, function ($a, $b) {
            return ($b['total'] - $a['total']) ?: ($b['difSet'] - $a['difSet']);
        });
        foreach ($descensoFinal as $i => &$e) { $e['pos'] = $i + 6; }
        unset($e);

        $resultado[$nombre] = [
            'ascenso'  => $ascensoFinal,
            'descenso' => $descensoFinal,
        ];

        log_msg("  OK");

    } catch (RuntimeException $e) {
        log_msg("  ERROR: " . $e->getMessage());
        $errores[] = "$nombre: " . $e->getMessage();
    }
}

// ------------------------------------------------------------
// Divisionales en Ronda Regular: la tabla oficial trae todo
// (nombre, pts, PJ, PG, PP, sets); se toma la tabla más grande.
// ------------------------------------------------------------

foreach ($DIVISIONALES_REGULAR as $nombre => $url) {
    log_msg("Procesando (regular): $nombre");

    try {
        $html   = fetchHtml($url);
        $tables = parseTables($html);

        // La tabla de posiciones es la de más filas (la grilla de resultados
        // cruzados no pasa el filtro numérico de parseTables).
        $regularTable = null;
        foreach ($tables as $t) {
            if (count($t) >= 4 && ($regularTable === null || count($t) > count($regularTable))) {
                $regularTable = $t;
            }
        }
        if (!$regularTable) {
            throw new RuntimeException("No se encontró la tabla de Ronda Regular (" . count($tables) . " tablas parseadas)");
        }

        $regularFinal = [];
        foreach ($regularTable as $row) {
            $regularFinal[] = [
                'pos'        => 0,
                'equipo'     => $row['equipo'],
                'pj'         => $row['pj'],
                'pg'         => $row['pg'],
                'pp'         => $row['pp'],
                'ptsRegular' => $row['pts'],
                'ptsRonda'   => 0,
                'total'      => $row['pts'],
                'difSet'     => $row['swon'] - $row['slost'],
            ];
        }

        usort($regularFinal, function ($a, $b) {
            return ($b['total'] - $a['total']) ?: ($b['difSet'] - $a['difSet']);
        });
        foreach ($regularFinal as $i => &$e) { $e['pos'] = $i + 1; }
        unset($e);

        $resultado[$nombre] = ['regular' => $regularFinal];
        log_msg("  OK (" . count($regularFinal) . " equipos)");

    } catch (RuntimeException $e) {
        log_msg("  ERROR: " . $e->getMessage());
        $errores[] = "$nombre: " . $e->getMessage();
    }
}

// ============================================================
// GENERAR datos.js
// ============================================================

if (empty($resultado)) {
    log_msg("No se generó datos.js — sin resultados.");
    ob_end_clean();
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(500);
    echo json_encode(['error' => 'No se obtuvieron resultados. Ver log para detalles.']);
    exit;
}

$outputFile = __DIR__ . '/../datos/datos.js';

$lines = ["// Generado por actualizador.php — no editar manualmente"];
$lines[] = '// Última actualización: ' . date('Y-m-d H:i:s');
$lines[] = 'const DIVISIONALES = {';

$divNames = array_keys($resultado);
foreach ($divNames as $di => $nombre) {
    $data    = $resultado[$nombre];
    $comma   = ($di < count($divNames) - 1) ? ',' : '';
    $lines[] = '  ' . json_encode($nombre, JSON_UNESCAPED_UNICODE) . ': {';

    $zonas = array_keys($data); // ascenso/descenso o solo regular
    foreach ($zonas as $zi => $zona) {
        $equipos     = $data[$zona];
        $zonaComma   = ($zi < count($zonas) - 1) ? ',' : '';
        $lines[]     = "    $zona: [";
        foreach ($equipos as $ei => $e) {
            $eComma  = ($ei < count($equipos) - 1) ? ',' : '';
            $difSet = isset($e['difSet']) ? $e['difSet'] : 0;
            $lines[] = sprintf(
                '      { pos: %2d, equipo: %-30s pj: %2d, pg: %2d, pp: %2d, ptsRegular: %2d, ptsRonda: %d, total: %2d, difSet: %3d }%s',
                $e['pos'],
                json_encode($e['equipo'], JSON_UNESCAPED_UNICODE) . ',',
                $e['pj'], $e['pg'], $e['pp'],
                $e['ptsRegular'], $e['ptsRonda'], $e['total'],
                $difSet,
                $eComma
            );
        }
        $lines[] = "    ]$zonaComma";
    }
    $lines[] = "  }$comma";
}

$lines[] = '};';

file_put_contents($outputFile, implode("\n", $lines) . "\n");
log_msg("datos.js generado correctamente en: $outputFile");

if (!empty($errores)) {
    log_msg("Errores encontrados:");
    foreach ($errores as $err) log_msg("  - $err");
}

log_msg("=== Fin ===");

// Devolver JSON al navegador
ob_end_clean();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
echo json_encode($resultado, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
