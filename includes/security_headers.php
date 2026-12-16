<?php
/**
 * Headers de seguridad HTTP
 * Incluir al inicio de cada script (antes de cualquier salida HTML)
 */

// Prevenir MIME type sniffing
header('X-Content-Type-Options: nosniff');

// Prevenir clickjacking
header('X-Frame-Options: DENY');

// Política de referrer
header('Referrer-Policy: strict-origin-when-cross-origin');

// HSTS (solo en HTTPS)
// header('Strict-Transport-Security: max-age=31536000; includeSubDomains');

// Content Security Policy básica (ajustar según necesidades)
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdn.jsdelivr.net; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; font-src 'self' https://fonts.gstatic.com; img-src 'self' data:; connect-src 'self';");

// Evitar caché en páginas sensibles
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

/**
 * Headers de seguridad HTTP para TagNova
 */
if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdn.jsdelivr.net; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; font-src 'self' https://fonts.gstatic.com https://cdn.jsdelivr.net; img-src 'self' data:; connect-src 'self' https://cdn.jsdelivr.net;");
}
?>