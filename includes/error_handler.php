<?php
/**
 * Manejo centralizado de errores y excepciones
 */

// Configuración de reporte de errores
error_reporting(E_ALL);

// Handler personalizado para errores
set_error_handler(function ($severity, $message, $file, $line) {
    $timestamp = date('Y-m-d H:i:s');
    $logEntry = "[$timestamp] ERROR: $message (File: $file, Line: $line)";
    
    // Crear directorio de logs si no existe
    if (!is_dir(__DIR__ . '/logs')) {
        mkdir(__DIR__ . '/logs', 0755, true);
    }
    file_put_contents(__DIR__ . '/logs/errors.log', $logEntry . PHP_EOL, FILE_APPEND);
    
    return true; // Detener el manejo estándar del error
});

// Handler personalizado para excepciones
set_exception_handler(function ($exception) {
    $timestamp = date('Y-m-d H:i:s');
    $logEntry = "[$timestamp] EXCEPTION: " . $exception->getMessage() . " (Type: " . get_class($exception) . ")";
    
    // Crear directorio de logs si no existe
    if (!is_dir(__DIR__ . '/logs')) {
        mkdir(__DIR__ . '/logs', 0755, true);
    }
    file_put_contents(__DIR__ . '/logs/errors.log', $logEntry . PHP_EOL, FILE_APPEND);
});
?>