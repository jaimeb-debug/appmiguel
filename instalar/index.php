<?php
/* Página de instalación de App Miguel: https://tudominio.com/app-miguel/instalar/ */
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
$host = preg_replace('/[^A-Za-z0-9.\-:]/', '', $_SERVER['HTTP_HOST'] ?? '');
$base = ($https ? 'https' : 'http') . '://' . $host . rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\') . '/';
$b = htmlspecialchars($base, ENT_QUOTES);
?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Instalar App Miguel</title>
<meta name="theme-color" content="#e08a1e">
<meta name="description" content="Toca para instalar App Miguel en tu móvil">
<meta property="og:title" content="📲 Instala App Miguel">
<meta property="og:description" content="Paseos del perro, clase y tareas. Toca el enlace para instalarla en tu móvil.">
<meta property="og:image" content="<?= $b ?>icon-512.png">
<meta property="og:url" content="<?= $b ?>instalar/">
<meta property="og:type" content="website">
<link rel="manifest" href="<?= $b ?>manifest.webmanifest">
<link rel="icon" href="<?= $b ?>icon-192.png">
<link rel="apple-touch-icon" href="<?= $b ?>icon-192.png">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="App Miguel">
<link href="https://fonts.googleapis.com/css2?family=Nunito:wght@600;800;900&display=swap" rel="stylesheet">
<style>
:root{--bg:#f6f3ee;--card:#fff;--ink:#1f2328;--muted:#6b7078;--line:#e7e2d9;--perro:#e08a1e;--ok:#1f9d6b}
@media (prefers-color-scheme: dark){:root{--bg:#15171a;--card:#1f2226;--ink:#eceef0;--muted:#9aa1a9;--line:#2e3238}}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--ink);font-family:Nunito,system-ui,sans-serif;min-height:100vh}
.w{max-width:460px;margin:0 auto;padding:36px 20px 60px;text-align:center}
.icon{width:104px;height:104px;border-radius:26px;box-shadow:0 10px 30px rgba(224,138,30,.35)}
h1{font-size:28px;font-weight:900;margin:18px 0 4px}
.sub{color:var(--muted);font-size:16px;margin:0 0 26px}
.btn{display:block;width:100%;padding:18px;border:0;border-radius:16px;background:var(--perro);color:#fff;font:inherit;font-size:19px;font-weight:900;cursor:pointer;text-decoration:none}
.btn.sec{background:var(--card);color:var(--ink);border:1px solid var(--line);font-size:16px;padding:14px;margin-top:10px}
.card{background:var(--card);border:1px solid var(--line);border-radius:18px;padding:18px;text-align:left;margin-top:14px}
.step{display:flex;gap:14px;align-items:center;padding:10px 0}
.step+.step{border-top:1px solid var(--line)}
.n{flex:none;width:34px;height:34px;border-radius:50%;background:var(--perro);color:#fff;display:grid;place-items:center;font-weight:900}
.step b{font-weight:900}
.ico{display:inline-flex;vertical-align:middle;background:var(--bg);border:1px solid var(--line);border-radius:8px;padding:3px 6px;margin:0 2px}
.ok{font-size:64px}
.hint{position:fixed;left:50%;bottom:8px;transform:translateX(-50%);font-size:40px;animation:b 1.2s infinite}
@keyframes b{50%{transform:translate(-50%,8px)}}
.hide{display:none}
#qr{display:inline-block;background:#fff;padding:12px;border-radius:12px;margin-top:10px}
small{color:var(--muted)}
</style>
</head>
<body>
<div class="w">
  <img class="icon" src="<?= $b ?>icon-192.png" alt="">
  <h1>App Miguel</h1>
  <p class="sub">Paseos del perro, clase y tareas</p>

  <!-- Android con Chrome: instalación en un toque -->
  <div id="v-android" class="hide">
    <button class="btn" id="btnInstalar">📲 Instalar la app</button>
    <p id="espera" class="hide"><small>Preparando la instalación…</small></p>
    <div id="manual-android" class="card hide">
      <div class="step"><span class="n">1</span><div>Toca el menú <span class="ico">⋮</span> de Chrome (arriba a la derecha)</div></div>
      <div class="step"><span class="n">2</span><div>Elige <b>Instalar aplicación</b> o <b>Añadir a pantalla de inicio</b></div></div>
      <div class="step"><span class="n">3</span><div>Abre <b>App Miguel</b> desde el icono</div></div>
    </div>
  </div>

  <!-- Abierto dentro de WhatsApp (Android): pasar a Chrome -->
  <div id="v-wa-android" class="hide">
    <a class="btn" id="abrirChrome" href="#">Abrir en Chrome para instalar</a>
    <div class="card"><div class="step"><span class="n">ℹ️</span><div>Si no se abre, toca <span class="ico">⋮</span> arriba a la derecha y elige <b>Abrir en Chrome</b>.</div></div></div>
  </div>

  <!-- iPhone con Safari -->
  <div id="v-ios" class="hide">
    <div class="card">
      <div class="step"><span class="n">1</span><div>Toca <b>Compartir</b> <span class="ico"><svg width="18" height="22" viewBox="0 0 18 22" fill="none" stroke="#2f6fdb" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 14V2M4.5 6.5 9 2l4.5 4.5"/><path d="M5 9H3v11h12V9h-2"/></svg></span> en la barra de abajo</div></div>
      <div class="step"><span class="n">2</span><div>Baja y elige <b>Añadir a pantalla de inicio</b> <span class="ico">⊞</span></div></div>
      <div class="step"><span class="n">3</span><div>Toca <b>Añadir</b> y abre <b>App Miguel</b> desde el icono</div></div>
    </div>
    <p><small>Después, dentro de la app, pulsa <b>Activar avisos</b>.</small></p>
    <div class="hint">⬇️</div>
  </div>

  <!-- iPhone dentro de WhatsApp u otro navegador -->
  <div id="v-ios-otro" class="hide">
    <div class="card">
      <div class="step"><span class="n">1</span><div>Toca <span class="ico">⋯</span> o <span class="ico"><svg width="14" height="18" viewBox="0 0 18 22" fill="none" stroke="#2f6fdb" stroke-width="2" stroke-linecap="round"><path d="M9 14V2M4.5 6.5 9 2l4.5 4.5"/><path d="M5 9H3v11h12V9h-2"/></svg></span> y elige <b>Abrir en Safari</b></div></div>
      <div class="step"><span class="n">2</span><div>En Safari, sigue los pasos que aparecerán</div></div>
    </div>
    <button class="btn sec" id="copiar">Copiar el enlace</button>
  </div>

  <!-- Ordenador: QR para el móvil -->
  <div id="v-pc" class="hide">
    <p>Escanea este código con la cámara del móvil:</p>
    <div id="qr"></div>
    <p><small><?= $b ?>instalar/</small></p>
  </div>

  <!-- Ya instalada -->
  <div id="v-ok" class="hide">
    <div class="ok">✅</div>
    <p><b>¡App instalada!</b><br>Ábrela desde el icono de tu pantalla de inicio.</p>
  </div>

  <a class="btn sec" href="<?= $b ?>">Abrir sin instalar</a>
</div>

<script>
const BASE = <?= json_encode($base) ?>;
const ua = navigator.userAgent;
const esIOS = /iPhone|iPad|iPod/.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
const esAndroid = /Android/.test(ua);
const enApp = /WhatsApp|FBAN|FBAV|Instagram|Line\/|Telegram|; wv\)/.test(ua);
const iosNoSafari = esIOS && (/CriOS|FxiOS|EdgiOS|GSA\//.test(ua) || enApp);
const instalada = matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
const ver = id => document.getElementById(id).classList.remove('hide');

if ('serviceWorker' in navigator) navigator.serviceWorker.register(BASE + 'sw.js', {scope: BASE}).catch(() => {});

if (instalada) location.replace(BASE);
else if (esIOS) ver(iosNoSafari ? 'v-ios-otro' : 'v-ios');
else if (esAndroid && enApp){
  ver('v-wa-android');
  const u = new URL(BASE + 'instalar/');
  document.getElementById('abrirChrome').href = 'intent://' + u.host + u.pathname + '#Intent;scheme=' + u.protocol.replace(':','') + ';package=com.android.chrome;end';
}
else if (esAndroid) ver('v-android');
else {
  ver('v-pc');
  const s = document.createElement('script');
  s.src = 'https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js';
  s.onload = () => new QRCode(document.getElementById('qr'), {text: BASE + 'instalar/', width: 200, height: 200});
  document.head.appendChild(s);
}

/* Android: instalación directa con el aviso de Chrome */
let aviso = null;
window.addEventListener('beforeinstallprompt', e => { e.preventDefault(); aviso = e; document.getElementById('espera').classList.add('hide'); });
window.addEventListener('appinstalled', () => {
  ['v-android','v-ios','v-pc'].forEach(id => document.getElementById(id).classList.add('hide')); ver('v-ok');
});
document.getElementById('btnInstalar').addEventListener('click', async () => {
  if (aviso){
    aviso.prompt();
    const r = await aviso.userChoice;
    aviso = null;
    if (r.outcome === 'accepted'){ document.getElementById('v-android').classList.add('hide'); ver('v-ok'); }
  } else {
    // Chrome aún no lo ofrece (o ya está instalada): instrucciones manuales
    ver('manual-android');
  }
});
setTimeout(() => { if (esAndroid && !aviso) ver('manual-android'); }, 4000);

document.getElementById('copiar').addEventListener('click', async e => {
  try { await navigator.clipboard.writeText(BASE + 'instalar/'); e.target.textContent = '✓ Copiado: pégalo en Safari'; }
  catch { e.target.textContent = BASE + 'instalar/'; }
});
</script>
</body>
</html>
