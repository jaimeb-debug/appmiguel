<?php
/* Funciones comunes de App Miguel (las usan api.php y cron.php). */
require_once __DIR__ . '/config.php';
// Valores por defecto para opciones nuevas que no estén en un config.php antiguo
defined('PIN_USUARIO')    || define('PIN_USUARIO', '');
defined('ZONA_HORARIA')   || define('ZONA_HORARIA', 'Europe/Madrid');
defined('AVISO_MINUTOS')  || define('AVISO_MINUTOS', 10);
defined('VAPID_SUBJECT')  || define('VAPID_SUBJECT', 'mailto:cambia-esto@tudominio.com');
defined('CRON_CLAVE')     || define('CRON_CLAVE', bin2hex(random_bytes(16)));
defined('DATA_DIR')       || define('DATA_DIR', __DIR__ . '/data');
defined('DIAS_HISTORIAL') || define('DIAS_HISTORIAL', 365);
date_default_timezone_set(ZONA_HORARIA);

const GUARD = "<?php http_response_code(403); exit; ?>\n";
const COLECCIONES = ['tareas', 'paseos', 'semanas', 'config', 'diario'];
const SOLO_ADMIN = ['diario'];   // colecciones que Miguel no puede ni leer ni escribir
const INTERNAS = ['subs', 'avisos', 'sesiones', 'creds', 'retos'];

function b64u($s) { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }
function b64u_dec($s) { $s = strtr((string)$s, '-_', '+/'); return (string)base64_decode($s . str_repeat('=', (4 - strlen($s) % 4) % 4)); }

function leer_guardado($f) {
    $raw = @file_get_contents($f);
    if ($raw === false) return null;
    if (strpos($raw, GUARD) === 0) $raw = substr($raw, strlen(GUARD));
    return $raw;
}

function db_vacia() {
    return [
        'tareas' => [], 'paseos' => [], 'semanas' => [], 'diario' => [], 'subs' => [], 'avisos' => [],
        'config' => ['perro' => [
            'manana'   => ['dias' => [1, 2, 3, 4, 5], 'hora' => '09:30', 'duracion' => 30],
            'mediodia' => ['horas' => ['3' => '14:30', '5' => '14:30'], 'duracion' => 30],
        ]],
    ];
}

/* Abre la base de datos con bloqueo. Devuelve [handle, datos]. */
function abrir($exclusivo) {
    if (!is_dir(DATA_DIR) && !@mkdir(DATA_DIR, 0755, true)) throw new RuntimeException('No se puede crear la carpeta de datos');
    if (!file_exists(DATA_DIR . '/.htaccess'))
        @file_put_contents(DATA_DIR . '/.htaccess', "<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n  Order allow,deny\n  Deny from all\n</IfModule>\n");
    $h = @fopen(DATA_DIR . '/db.php', 'c+');
    if (!$h) throw new RuntimeException('No se puede escribir en la carpeta de datos');
    flock($h, $exclusivo ? LOCK_EX : LOCK_SH);
    $raw = stream_get_contents($h);
    if (strpos($raw, GUARD) === 0) $raw = substr($raw, strlen(GUARD));
    $d = $raw ? json_decode($raw, true) : null;
    if (!is_array($d)) $d = db_vacia();
    foreach (array_merge(COLECCIONES, INTERNAS) as $c) if (!isset($d[$c]) || !is_array($d[$c])) $d[$c] = [];
    return [$h, $d];
}
function guardar($h, $d) {
    $json = json_encode($d, JSON_UNESCAPED_UNICODE);
    ftruncate($h, 0); rewind($h); fwrite($h, GUARD . $json); fflush($h);
}
function cerrar($h) { flock($h, LOCK_UN); fclose($h); }

/* ---------- planificación de paseos ---------- */
function lunes_de($fecha) {
    $t = strtotime($fecha . ' 12:00');
    return date('Y-m-d', strtotime('-' . ((int)date('N', $t) - 1) . ' days', $t));
}
function plan_del_dia($d, $fecha) {
    $k = lunes_de($fecha);
    $out = [];
    if (isset($d['semanas'][$k]['paseos']) && is_array($d['semanas'][$k]['paseos'])) {
        foreach ($d['semanas'][$k]['paseos'] as $p) if (($p['fecha'] ?? '') === $fecha && !empty($p['hora'])) $out[] = $p;
    } else {
        $c = $d['config']['perro'] ?? [];
        $dow = (int)date('w', strtotime($fecha . ' 12:00'));
        $m = $c['manana'] ?? null;
        if ($m && in_array($dow, $m['dias'] ?? [], true) && !empty($m['hora']))
            $out[] = ['fecha' => $fecha, 'hora' => $m['hora'], 'tipo' => 'manana', 'duracion' => (int)($m['duracion'] ?? 30)];
        $md = $c['mediodia'] ?? null;
        if ($md && !empty($md['horas'][(string)$dow]))
            $out[] = ['fecha' => $fecha, 'hora' => $md['horas'][(string)$dow], 'tipo' => 'mediodia', 'duracion' => (int)($md['duracion'] ?? 30)];
    }
    usort($out, fn($a, $b) => strcmp($a['hora'], $b['hora']));
    return $out;
}

/* ---------- fotos ---------- */
function ruta_foto($id) { return DATA_DIR . '/fotos/' . $id . '.php'; }

/* ---------- notificaciones push (Web Push con VAPID, sin contenido cifrado) ---------- */
function vapid_claves() {
    $f = DATA_DIR . '/vapid.php';
    $raw = leer_guardado($f);
    $v = $raw ? json_decode($raw, true) : null;
    if (is_array($v) && !empty($v['pem']) && !empty($v['pub'])) return $v;
    $k = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
    if (!$k) throw new RuntimeException('El servidor no puede generar claves (OpenSSL)');
    openssl_pkey_export($k, $pem);
    $det = openssl_pkey_get_details($k);
    $x = str_pad($det['ec']['x'], 32, "\0", STR_PAD_LEFT);
    $y = str_pad($det['ec']['y'], 32, "\0", STR_PAD_LEFT);
    $v = ['pem' => $pem, 'pub' => b64u("\x04" . $x . $y)];
    if (!is_dir(DATA_DIR)) @mkdir(DATA_DIR, 0755, true);
    file_put_contents($f, GUARD . json_encode($v), LOCK_EX);
    return $v;
}
function der_a_raw($der) {
    $o = 2;
    $lr = ord($der[$o + 1]); $r = substr($der, $o + 2, $lr); $o += 2 + $lr;
    $ls = ord($der[$o + 1]); $s = substr($der, $o + 2, $ls);
    $r = str_pad(ltrim($r, "\0"), 32, "\0", STR_PAD_LEFT);
    $s = str_pad(ltrim($s, "\0"), 32, "\0", STR_PAD_LEFT);
    return $r . $s;
}
function vapid_jwt($aud) {
    $v = vapid_claves();
    $h = b64u(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
    $c = b64u(json_encode(['aud' => $aud, 'exp' => time() + 12 * 3600, 'sub' => VAPID_SUBJECT]));
    openssl_sign("$h.$c", $sig, $v['pem'], OPENSSL_ALGO_SHA256);
    return ["$h.$c." . b64u(der_a_raw($sig)), $v['pub']];
}
/* Envía un aviso vacío; el service worker recoge el texto con api.php?action=aviso. Devuelve el código HTTP. */
function push_enviar($endpoint) {
    $u = parse_url($endpoint);
    if (($u['scheme'] ?? '') !== 'https' || empty($u['host'])) return 0;
    [$jwt, $pub] = vapid_jwt('https://' . $u['host']);
    $headers = ['TTL: 900', 'Urgency: high', 'Content-Length: 0', "Authorization: vapid t=$jwt, k=$pub"];
    if (function_exists('curl_init')) {
        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => '', CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15]);
        curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return $code;
    }
    $ctx = stream_context_create(['http' => ['method' => 'POST', 'header' => implode("\r\n", $headers), 'content' => '', 'ignore_errors' => true, 'timeout' => 15]]);
    @file_get_contents($endpoint, false, $ctx);
    return isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m) ? (int)$m[1] : 0;
}
/* Guarda el mensaje para los dispositivos de un rol y les envía el aviso. Borra los caducados. */
function avisar_rol($rol, $titulo, $cuerpo) {
    [$h, $d] = abrir(true);
    $destinos = [];
    foreach ($d['subs'] as $k => $s) if (($s['rol'] ?? '') === $rol) {
        $d['subs'][$k]['msg'] = ['title' => $titulo, 'body' => $cuerpo, 'en' => date('c')];
        $destinos[$k] = $s['endpoint'];
    }
    guardar($h, $d); cerrar($h);
    $ok = 0; $caducados = [];
    foreach ($destinos as $k => $ep) {
        $code = push_enviar($ep);
        if ($code >= 200 && $code < 300) $ok++;
        elseif ($code === 404 || $code === 410) $caducados[] = $k;
    }
    if ($caducados) { [$h, $d] = abrir(true); foreach ($caducados as $k) unset($d['subs'][$k]); guardar($h, $d); cerrar($h); }
    return ['enviados' => $ok, 'total' => count($destinos)];
}

/* ---------- sesiones ---------- */
function pin_hash($rol) { return hash('sha256', $rol . '|' . ($rol === 'admin' ? PIN_ADMIN : PIN_USUARIO)); }
function crear_sesion(&$d, $rol, $dias) {
    $t = b64u(random_bytes(32));
    $d['sesiones'][hash('sha256', $t)] = ['rol' => $rol, 'exp' => time() + (int)($dias * 86400), 'ph' => pin_hash($rol)];
    foreach ($d['sesiones'] as $k => $s) if (($s['exp'] ?? 0) < time()) unset($d['sesiones'][$k]);
    return $t;
}
/* Rol de una sesión. Si se cambia un PIN en config.php, sus sesiones dejan de valer. */
function rol_sesion($d, $t) {
    if (!$t) return null;
    $s = $d['sesiones'][hash('sha256', $t)] ?? null;
    if (!$s || $s['exp'] < time() || !hash_equals($s['ph'], pin_hash($s['rol']))) return null;
    return $s['rol'];
}

/* ---------- huella (WebAuthn) ---------- */
function host_rp() { return strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '')); }
function origen_ok($origin) {
    $u = parse_url((string)$origin); $rp = host_rp();
    return ($u['host'] ?? '') === $rp && (($u['scheme'] ?? '') === 'https' || $rp === 'localhost');
}
function nuevo_reto(&$d, $tipo, $extra = []) {
    foreach ($d['retos'] as $k => $r) if (($r['exp'] ?? 0) < time()) unset($d['retos'][$k]);
    if (count($d['retos']) > 200) $d['retos'] = array_slice($d['retos'], -100, null, true);
    $c = b64u(random_bytes(32));
    $d['retos'][$c] = ['tipo' => $tipo, 'exp' => time() + 300] + $extra;
    return $c;
}
function usar_reto(&$d, $c, $tipo) {
    $r = $d['retos'][$c] ?? null;
    unset($d['retos'][$c]);
    return ($r && $r['tipo'] === $tipo && $r['exp'] >= time()) ? $r : null;
}
