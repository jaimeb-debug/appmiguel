<?php
/* API de App Miguel. */
require __DIR__ . '/lib.php';

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function out($a, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($a, JSON_UNESCAPED_UNICODE);
    exit;
}
function pin_ok($pin) {
    $pin = (string)$pin;
    if ($pin === '') return null;
    if (hash_equals((string)PIN_ADMIN, $pin)) return 'admin';
    if ((string)PIN_USUARIO !== '' && hash_equals((string)PIN_USUARIO, $pin)) return 'usuario';
    return null;
}
function salida($d, $rol) {
    $o = [];
    foreach (COLECCIONES as $c) {
        if ($rol !== 'admin' && in_array($c, SOLO_ADMIN, true)) continue;   // el diario no se envía a Miguel
        $o[$c] = empty($d[$c]) ? new stdClass() : $d[$c];
    }
    $subs = 0;
    foreach ($d['subs'] as $s) if (($s['rol'] ?? '') === 'usuario') $subs++;
    $vapid = '';
    try { $vapid = vapid_claves()['pub']; } catch (Throwable $e) {}
    $huellas = 0;
    foreach ($d['creds'] as $c) if (hash_equals($c['ph'] ?? '', pin_hash($c['rol'] ?? ''))) $huellas++;
    $o['meta'] = ['vapid' => $vapid, 'subsUsuario' => $subs, 'rol' => $rol, 'avisoMin' => AVISO_MINUTOS, 'huellas' => $rol === 'admin' ? $huellas : null];
    return $o;
}
const RE_PASEO = '/^\d{4}-\d{2}-\d{2}_\d{4}$/';

set_exception_handler(function ($e) { out(['error' => $e->getMessage()], 500); });

$action = $_GET['action'] ?? '';

if ($action === 'ping') out(['ok' => true]);

/* El service worker pide aquí el texto del aviso (no lleva PIN: solo devuelve el mensaje de ese dispositivo). */
if ($action === 'aviso') {
    $ep = preg_replace('/[^a-f0-9]/', '', $_GET['ep'] ?? '');
    [$h, $d] = abrir(false); cerrar($h);
    $m = $d['subs'][$ep]['msg'] ?? null;
    out($m ? ['title' => $m['title'], 'body' => $m['body']] : ['title' => '🐕 App Miguel', 'body' => 'Tienes un aviso pendiente.']);
}

$body = null;
if (($_SERVER['CONTENT_TYPE'] ?? '') === '' || stripos($_SERVER['CONTENT_TYPE'], 'json') !== false)
    $body = json_decode(file_get_contents('php://input') ?: 'null', true);

if ($action === 'login') {
    if (!empty($body['miguel'])) {
        // Miguel entra sin PIN si PIN_USUARIO está vacío
        if ((string)PIN_USUARIO !== '') out(['error' => 'Hace falta el PIN'], 401);
        $rol = 'usuario';
    } else {
        $rol = pin_ok($body['pin'] ?? '');
        if (!$rol) { sleep(1); out(['error' => 'PIN incorrecto'], 401); }
    }
    [$h, $d] = abrir(true);
    $t = crear_sesion($d, $rol, $rol === 'usuario' ? 365 : (!empty($body['corta']) ? 2 : 180));
    guardar($h, $d); cerrar($h);
    out(['role' => $rol, 'token' => $t]);
}

/* Huella: pedir reto para entrar (sin sesión). */
if ($action === 'huella_reto') {
    [$h, $d] = abrir(true);
    $c = nuevo_reto($d, 'login');
    guardar($h, $d); cerrar($h);
    out(['challenge' => $c, 'rpId' => host_rp()]);
}

/* Huella: entrar comprobando la firma del móvil. */
if ($action === 'huella_entrar') {
    $id = (string)($body['id'] ?? '');
    $cdj = b64u_dec($body['clientDataJSON'] ?? '');
    $ad = b64u_dec($body['authenticatorData'] ?? '');
    $sig = b64u_dec($body['signature'] ?? '');
    $cd = json_decode($cdj, true);
    [$h, $d] = abrir(true);
    $mal = function ($msg) use ($h, &$d) { guardar($h, $d); cerrar($h); sleep(1); out(['error' => $msg], 401); };
    $c = $d['creds'][$id] ?? null;
    if (!$c || !hash_equals($c['ph'] ?? '', pin_hash($c['rol'] ?? ''))) $mal('Huella no registrada. Entra con el PIN.');
    if (!is_array($cd) || ($cd['type'] ?? '') !== 'webauthn.get' || !usar_reto($d, (string)($cd['challenge'] ?? ''), 'login') || !origen_ok($cd['origin'] ?? '')) $mal('Petición caducada. Inténtalo de nuevo.');
    if (strlen($ad) < 37 || !hash_equals(hash('sha256', host_rp(), true), substr($ad, 0, 32))) $mal('Huella no válida');
    $flags = ord($ad[32]);
    if (!($flags & 1) || !($flags & 4)) $mal('No se ha verificado la huella');
    if (openssl_verify($ad . hash('sha256', $cdj, true), $sig, $c['pem'], OPENSSL_ALGO_SHA256) !== 1) $mal('Huella no válida');
    $n = unpack('N', substr($ad, 33, 4))[1];
    if ($n > 0 && $n <= (int)($c['n'] ?? 0)) $mal('Huella no válida');
    $d['creds'][$id]['n'] = $n;
    $d['creds'][$id]['usada'] = date('c');
    $t = crear_sesion($d, $c['rol'], 2);
    guardar($h, $d); cerrar($h);
    out(['role' => $c['rol'], 'token' => $t]);
}

/* A partir de aquí hace falta sesión. */
$TOKEN = (string)($_SERVER['HTTP_X_TOKEN'] ?? '');
[$h0, $d0] = abrir(false); cerrar($h0);
$rol = rol_sesion($d0, $TOKEN);
unset($h0, $d0);
if (!$rol) { sleep(1); out(['error' => 'Sesión caducada'], 401); }

if ($action === 'logout') {
    [$h, $d] = abrir(true); unset($d['sesiones'][hash('sha256', $TOKEN)]); guardar($h, $d); cerrar($h);
    out(['ok' => true]);
}

/* Huella: preparar el registro en este móvil. */
if ($action === 'huella_alta_reto') {
    [$h, $d] = abrir(true);
    $c = nuevo_reto($d, 'reg', ['rol' => $rol]);
    guardar($h, $d); cerrar($h);
    out(['challenge' => $c, 'rpId' => host_rp(), 'userId' => b64u(random_bytes(16)),
         'userName' => $rol === 'admin' ? 'Administrador' : 'Miguel']);
}
/* Huella: guardar la clave pública del móvil. */
if ($action === 'huella_alta') {
    $id = (string)($body['id'] ?? '');
    $cd = json_decode(b64u_dec($body['clientDataJSON'] ?? ''), true);
    $spki = b64u_dec($body['publicKey'] ?? '');
    $alg = (int)($body['alg'] ?? 0);
    if (!preg_match('/^[A-Za-z0-9_-]{16,700}$/', $id) || !in_array($alg, [-7, -257], true)) out(['error' => 'Datos no válidos'], 400);
    $pem = "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($spki), 64, "\n") . "-----END PUBLIC KEY-----\n";
    if (!$spki || !openssl_pkey_get_public($pem)) out(['error' => 'Clave no válida'], 400);
    [$h, $d] = abrir(true);
    $r = (is_array($cd) && ($cd['type'] ?? '') === 'webauthn.create') ? usar_reto($d, (string)($cd['challenge'] ?? ''), 'reg') : null;
    if (!$r || ($r['rol'] ?? '') !== $rol || !origen_ok($cd['origin'] ?? '')) { guardar($h, $d); cerrar($h); out(['error' => 'Petición caducada. Inténtalo de nuevo.'], 400); }
    $d['creds'][$id] = ['rol' => $rol, 'pem' => $pem, 'alg' => $alg, 'ph' => pin_hash($rol), 'n' => 0, 'creado' => date('c'),
                        'disp' => substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 120)];
    guardar($h, $d); cerrar($h);
    out(['ok' => true]);
}
if ($action === 'huella_baja') {
    $id = (string)($body['id'] ?? '');
    [$h, $d] = abrir(true);
    if (isset($d['creds'][$id]) && ($d['creds'][$id]['rol'] === $rol || $rol === 'admin')) unset($d['creds'][$id]);
    guardar($h, $d); cerrar($h);
    out(['ok' => true]);
}
if ($action === 'huellas_borrar') {
    if ($rol !== 'admin') out(['error' => 'Solo el administrador'], 403);
    [$h, $d] = abrir(true); $d['creds'] = []; guardar($h, $d); cerrar($h);
    out(['ok' => true]);
}

if ($action === 'state') {
    [$h, $d] = abrir(false); cerrar($h);
    out(salida($d, $rol));
}

if ($action === 'write') {
    $ops = $body['ops'] ?? null;
    if (!is_array($ops) || count($ops) < 1 || count($ops) > 50) out(['error' => 'Petición no válida'], 400);
    [$h, $d] = abrir(true);
    $fallo = function ($msg, $code = 400) use ($h) { cerrar($h); out(['error' => $msg], $code); };
    foreach ($ops as $op) {
        $col = $op['col'] ?? ''; $id = (string)($op['id'] ?? ''); $tipo = $op['op'] ?? ''; $data = $op['data'] ?? null;
        if (!in_array($col, COLECCIONES, true) || !preg_match('/^[A-Za-z0-9_\-:.]{1,64}$/', $id) || !in_array($tipo, ['set', 'merge', 'update', 'delete'], true)) $fallo('Petición no válida');
        if (($col === 'config' || $col === 'semanas') && $rol !== 'admin') $fallo('Solo el administrador puede cambiar los paseos', 403);
        if ($col === 'config' && $id !== 'perro') $fallo('Petición no válida');
        if (in_array($col, SOLO_ADMIN, true) && $rol !== 'admin') $fallo('Solo el administrador', 403);
        if ($col === 'diario' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $id) || ($tipo !== 'delete' && !is_string($data['texto'] ?? null)))) $fallo('Petición no válida');
        if ($col === 'paseos' && !preg_match(RE_PASEO, $id)) $fallo('Petición no válida');
        if ($tipo !== 'delete' && (!is_array($data) || strlen(json_encode($data)) > 50000)) $fallo('Datos no válidos');
        if ($col === 'tareas' && $tipo === 'delete' && $rol !== 'admin' && (($d['tareas'][$id]['creadoPor'] ?? '') !== 'usuario'))
            $fallo('Solo puedes borrar las tareas que has creado tú', 403);
        if ($col === 'paseos' && $tipo !== 'set') unset($data['foto'], $data['fotoEn']); // la foto solo la pone la subida
        if ($tipo === 'set') $d[$col][$id] = $data;
        elseif ($tipo === 'merge') $d[$col][$id] = array_merge($d[$col][$id] ?? [], $data);
        elseif ($tipo === 'update') {
            if (!isset($d[$col][$id])) $fallo('No existe');
            $d[$col][$id] = array_merge($d[$col][$id], $data);
        } else {
            if ($col === 'paseos') {
                // Miguel solo puede borrar registros de hoy y de ayer; el administrador, cualquiera
                if ($rol !== 'admin' && substr($id, 0, 10) < date('Y-m-d', strtotime('-1 day'))) $fallo('Solo el administrador puede borrar registros antiguos', 403);
                @unlink(ruta_foto($id));
            }
            unset($d[$col][$id]);
        }
    }
    // limpieza de historial antiguo
    $limite = date('Y-m-d', strtotime('-' . DIAS_HISTORIAL . ' days'));
    foreach ($d['paseos'] as $k => $p) if (($p['fecha'] ?? '9999') < $limite) { @unlink(ruta_foto($k)); unset($d['paseos'][$k]); }
    foreach ($d['semanas'] as $k => $s) if ($k < $limite) unset($d['semanas'][$k]);
    guardar($h, $d); cerrar($h);
    out(['ok' => true, 'state' => salida($d, $rol)]);
}

/* Fotos de los paseos: POST sube (imagen en el cuerpo), GET la devuelve. */
if ($action === 'foto') {
    $id = $_GET['id'] ?? '';
    if (!preg_match(RE_PASEO, $id)) out(['error' => 'Petición no válida'], 400);
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $raw = leer_guardado(ruta_foto($id));
        if ($raw === null) out(['error' => 'No hay foto'], 404);
        $info = @getimagesizefromstring($raw);
        header('Content-Type: ' . ($info['mime'] ?? 'image/jpeg'));
        header('Cache-Control: private, max-age=86400');
        echo $raw; exit;
    }
    $img = file_get_contents('php://input');
    if (!$img || strlen($img) > 6 * 1024 * 1024) out(['error' => 'La foto es demasiado grande'], 400);
    $info = @getimagesizefromstring($img);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) out(['error' => 'El fichero no es una imagen'], 400);
    if (!is_dir(DATA_DIR . '/fotos') && !@mkdir(DATA_DIR . '/fotos', 0755, true)) out(['error' => 'No se puede guardar la foto'], 500);
    if (file_put_contents(ruta_foto($id), GUARD . $img, LOCK_EX) === false) out(['error' => 'No se puede guardar la foto'], 500);
    [$h, $d] = abrir(true);
    $p = $d['paseos'][$id] ?? [];
    $p['fecha'] = $p['fecha'] ?? substr($id, 0, 10);
    $p['hora'] = $p['hora'] ?? (substr($id, 11, 2) . ':' . substr($id, 13, 2));
    $p['tipo'] = $p['tipo'] ?? (preg_match('/^(manana|mediodia|otro)$/', $_GET['tipo'] ?? '') ? $_GET['tipo'] : 'mediodia');
    $p['foto'] = true; $p['fotoEn'] = date('c'); $p['fotoPor'] = $rol;
    $d['paseos'][$id] = $p;
    guardar($h, $d); cerrar($h);
    out(['ok' => true, 'state' => salida($d, $rol)]);
}

/* Borrar solo la foto de un paseo (administrador). */
if ($action === 'fotoborrar') {
    if ($rol !== 'admin') out(['error' => 'Solo el administrador'], 403);
    $id = (string)($body['id'] ?? '');
    if (!preg_match(RE_PASEO, $id)) out(['error' => 'Petición no válida'], 400);
    [$h, $d] = abrir(true);
    @unlink(ruta_foto($id));
    if (isset($d['paseos'][$id])) {
        unset($d['paseos'][$id]['foto'], $d['paseos'][$id]['fotoEn'], $d['paseos'][$id]['fotoPor']);
        if (empty($d['paseos'][$id]['inicio'])) unset($d['paseos'][$id]);   // solo tenía la foto
    }
    guardar($h, $d); cerrar($h);
    out(['ok' => true, 'state' => salida($d, $rol)]);
}

/* Avisos: alta/baja de un dispositivo y aviso de prueba. */
if ($action === 'subscribe') {
    $ep = (string)($body['sub']['endpoint'] ?? '');
    if (strpos($ep, 'https://') !== 0 || strlen($ep) > 1000) out(['error' => 'Suscripción no válida'], 400);
    [$h, $d] = abrir(true);
    $d['subs'][hash('sha256', $ep)] = ['endpoint' => $ep, 'rol' => $rol, 'creado' => date('c'), 'msg' => null];
    guardar($h, $d); cerrar($h);
    out(['ok' => true]);
}
if ($action === 'unsubscribe') {
    $ep = (string)($body['endpoint'] ?? '');
    [$h, $d] = abrir(true); unset($d['subs'][hash('sha256', $ep)]); guardar($h, $d); cerrar($h);
    out(['ok' => true]);
}
if ($action === 'testpush') {
    if ($rol !== 'admin') out(['error' => 'Solo el administrador'], 403);
    out(avisar_rol('usuario', '🐕 Aviso de prueba', 'Así te llegarán los avisos de los paseos.'));
}

out(['error' => 'Acción desconocida'], 400);
