<?php
/*
 * CONFIGURACIÓN DE APP MIGUEL
 * Revisa estos valores antes de subir la app.
 */

// PIN del administrador (mínimo 4 caracteres). CÁMBIALO.
define('PIN_ADMIN',   '1234');

// PIN de Miguel. Vacío ('') = Miguel entra directamente sin PIN.
// Si algún día quieres que lo pida, pon uno distinto del de administrador.
define('PIN_USUARIO', '');

// Zona horaria (para el calendario y los avisos).
define('ZONA_HORARIA', 'Europe/Madrid');

// Minutos de antelación de los avisos de paseo.
define('AVISO_MINUTOS', 10);

// Un email tuyo: los servicios de notificaciones (Google, Apple…) lo exigen.
define('VAPID_SUBJECT', 'mailto:cambia-esto@tudominio.com');

// Clave para llamar a cron.php por URL (cron.php?clave=...). Cámbiala.
define('CRON_CLAVE', 'cambia-esta-clave-por-otra-larga');

// Carpeta donde se guardan los datos y las fotos (PHP debe poder escribir).
define('DATA_DIR', __DIR__ . '/data');

// Días de historial que se conservan (paseos y fotos).
define('DIAS_HISTORIAL', 365);
