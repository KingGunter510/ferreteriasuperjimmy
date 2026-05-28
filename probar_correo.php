<?php
/**
 * Prueba rápida de correo SMTP.
 * Uso en XAMPP: http://localhost/ferreteria_super_jimmy_3/probar_correo.php
 */
require_once __DIR__ . '/config/correo.php';

function safe_header_value(string $value): string {
    return trim(str_replace(["\r", "\n"], '', $value));
}

function smtp_read_response_test($socket): string {
    $response = '';
    while (($line = fgets($socket, 515)) !== false) {
        $response .= $line;
        if (isset($line[3]) && $line[3] === ' ') break;
    }
    return $response;
}

function smtp_command_test($socket, string $command, array $expectedCodes, array &$log): bool {
    if ($command !== '') fwrite($socket, $command . "\r\n");
    $response = smtp_read_response_test($socket);
    $code = (int)substr($response, 0, 3);
    $safeCommand = preg_match('/^[A-Za-z]+/', $command, $m) ? $m[0] : 'SERVER';
    $log[] = $safeCommand . ' → ' . trim($response);
    return in_array($code, $expectedCodes, true);
}

function enviar_prueba_smtp(array &$log): bool {
    if (!defined('SMTP_PASS') || SMTP_PASS === '' || str_contains(SMTP_PASS, 'PEGA_AQUI')) {
        $log[] = 'Falta colocar la contraseña de aplicación en config/correo.php.';
        return false;
    }

    $socket = @fsockopen(SMTP_HOST, SMTP_PORT, $errno, $errstr, 20);
    if (!$socket) {
        $log[] = "No se pudo conectar a SMTP: $errstr ($errno)";
        return false;
    }
    stream_set_timeout($socket, 20);

    if (!smtp_command_test($socket, '', [220], $log)) { fclose($socket); return false; }
    if (!smtp_command_test($socket, 'EHLO localhost', [250], $log)) { fclose($socket); return false; }
    if ((int)SMTP_PORT === 587) {
        if (!smtp_command_test($socket, 'STARTTLS', [220], $log)) { fclose($socket); return false; }
        if (!@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            $log[] = 'No se pudo activar TLS.';
            fclose($socket);
            return false;
        }
        if (!smtp_command_test($socket, 'EHLO localhost', [250], $log)) { fclose($socket); return false; }
    }

    if (!smtp_command_test($socket, 'AUTH LOGIN', [334], $log)) { fclose($socket); return false; }
    if (!smtp_command_test($socket, base64_encode(SMTP_USER), [334], $log)) { fclose($socket); return false; }
    if (!smtp_command_test($socket, base64_encode(SMTP_PASS), [235], $log)) { fclose($socket); return false; }

    $to = safe_header_value(VACANTES_EMAIL);
    $from = safe_header_value(SMTP_FROM_EMAIL);
    $subject = 'Prueba de correo - Ferretería Super Jimmy';
    $body = "Hola.\r\n\r\nEsta es una prueba de envío SMTP desde la página de Ferretería Super Jimmy.\r\nFecha: " . date('d/m/Y H:i:s') . "\r\n";

    if (!smtp_command_test($socket, "MAIL FROM:<$from>", [250], $log)) { fclose($socket); return false; }
    if (!smtp_command_test($socket, "RCPT TO:<$to>", [250,251], $log)) { fclose($socket); return false; }
    if (!smtp_command_test($socket, 'DATA', [354], $log)) { fclose($socket); return false; }

    $message = "To: <$to>\r\n" .
        'From: ' . SMTP_FROM_NAME . " <$from>\r\n" .
        'Subject: =?UTF-8?B?' . base64_encode($subject) . "?=\r\n" .
        "MIME-Version: 1.0\r\n" .
        "Content-Type: text/plain; charset=UTF-8\r\n" .
        "Date: " . date(DATE_RFC2822) . "\r\n\r\n" .
        $body;

    fwrite($socket, $message . "\r\n.\r\n");
    $response = smtp_read_response_test($socket);
    $log[] = 'DATA-END → ' . trim($response);
    $ok = ((int)substr($response, 0, 3)) === 250;
    smtp_command_test($socket, 'QUIT', [221,250], $log);
    fclose($socket);
    return $ok;
}

$log = [];
$ok = enviar_prueba_smtp($log);
header('Content-Type: text/html; charset=utf-8');
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Prueba de correo</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 850px; margin: 40px auto; padding: 20px; line-height: 1.5; }
        .ok { background: #e8fff0; border: 1px solid #69c48a; padding: 16px; border-radius: 10px; }
        .bad { background: #fff0f0; border: 1px solid #e28b8b; padding: 16px; border-radius: 10px; }
        pre { background:#111; color:#eee; padding:15px; border-radius:8px; white-space:pre-wrap; }
    </style>
</head>
<body>
    <h1>Prueba de correo SMTP</h1>
    <div class="<?= $ok ? 'ok' : 'bad' ?>">
        <strong><?= $ok ? 'Correo enviado correctamente.' : 'No se pudo enviar el correo.' ?></strong>
        <p>Destino configurado: <?= htmlspecialchars(VACANTES_EMAIL) ?></p>
    </div>
    <h2>Registro técnico</h2>
    <pre><?= htmlspecialchars(implode("\n", $log)) ?></pre>
</body>
</html>
