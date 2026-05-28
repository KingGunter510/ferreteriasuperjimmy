<?php
/**
 * Configuración de correo para recibir aplicaciones de vacantes.
 * Para Gmail necesitas una CONTRASEÑA DE APLICACIÓN, no la contraseña normal.
 */

define('VACANTES_EMAIL', 'contabilidadjimmy06@gmail.com');

// Cambia a false si deseas desactivar SMTP y probar solo el guardado en base de datos.
define('SMTP_ENABLED', true);
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'contabilidadjimmy06@gmail.com');
define('SMTP_PASS', 'PEGA_AQUI_LA_CONTRASENA_DE_APLICACION_DE_16_CARACTERES');
define('SMTP_FROM_EMAIL', 'contabilidadjimmy06@gmail.com');
define('SMTP_FROM_NAME', 'Ferretería Super Jimmy');

// Este correo se usa solo si SMTP_ENABLED está en false y el servidor soporta mail().
define('SITE_EMAIL_FROM', 'no-reply@ferreteriasuperjimmy.local');
