<?php
/*
 * Envía los avisos de paseo. Prográmalo en el panel del hosting cada 1 minuto
 * (o cada 5 si no permite menos):
 *   php /ruta/a/app-miguel/cron.php
 * o por URL:
 *   https://tudominio.com/app-miguel/cron.php?clave=TU_CRON_CLAVE
 */
require __DIR__ . '/lib.php';

if (PHP_SAPI !== 'cli') {
    header('Content-Type: text/plain; charset=utf-8');
    if (!hash_equals(CRON_CLAVE, (string)($_GET['clave'] ?? ''))) { http_response_code(403); exit("Clave incorrecta\n"); }
}

$ahora = time();
$hoy = date('Y-m-d');
$pendientes = [];

[$h, $d] = abrir(true);
foreach (plan_del_dia($d, $hoy) as $p) {
    $id = $hoy . '_' . str_replace(':', '', $p['hora']);
    $t = strtotime("$hoy {$p['hora']}");
    if (isset($d['avisos'][$id])) continue;                 // ya avisado
    if (!empty($d['paseos'][$id]['inicio'])) continue;      // ya empezado
    if ($ahora >= $t - AVISO_MINUTOS * 60 && $ahora < $t + 5 * 60) {
        $d['avisos'][$id] = date('c');
        $pendientes[] = [$p, max(0, (int)round(($t - $ahora) / 60))];
    }
}
// limpia el registro de avisos de más de 7 días
foreach ($d['avisos'] as $k => $v) if (substr($k, 0, 10) < date('Y-m-d', strtotime('-7 days'))) unset($d['avisos'][$k]);
guardar($h, $d); cerrar($h);

foreach ($pendientes as [$p, $min]) {
    $tipo = ($p['tipo'] ?? '') === 'mediodia' ? 'Paseo de mediodía' : (($p['tipo'] ?? '') === 'manana' ? 'Paseo de mañana' : 'Paseo');
    $titulo = $min > 0 ? "🐕 Paseo en $min minutos" : '🐕 ¡Toca sacar al perro!';
    $cuerpo = "$tipo a las {$p['hora']} · mínimo " . (int)($p['duracion'] ?? 30) . ' min' . (($p['tipo'] ?? '') === 'mediodia' ? ' · No olvides la foto 📷' : '');
    $r = avisar_rol('usuario', $titulo, $cuerpo);
    echo date('H:i') . " aviso {$p['hora']}: {$r['enviados']}/{$r['total']} dispositivos\n";
}
if (!$pendientes) echo date('H:i') . " sin avisos\n";
