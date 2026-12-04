<?php

/**
 * Configuración de credenciales y parámetros de conexión a la base de datos.
 * Se obtienen desde variables de entorno (ideal para producción) o usan
 * valores por defecto para entornos de desarrollo local.
 */
$servidor   = getenv('DB_HOST') ?: 'localhost';      // Dirección del servidor de base de datos
$usuario    = getenv('DB_USER') ?: 'root';           // Usuario con permisos en MySQL
$password   = getenv('DB_PASSWORD') ?: '';           // Contraseña del usuario (vacía por defecto en local)
$base_datos = getenv('DB_NAME') ?: 'lechoneria_db';  // Nombre de la base de datos a utilizar

try {
    // Crea una nueva instancia de PDO para conectarse a MySQL usando codificación UTF-8
    $conexion = new PDO(
        "mysql:host=$servidor;dbname=$base_datos;charset=utf8", 
        $usuario, 
        $password
    );

    // Configura PDO para que lance excepciones (PDOException) cuando ocurra un error en SQL
    $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Establece que, por defecto, las consultas devuelvan los resultados como arreglos asociativos
    $conexion->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    // Desactiva la emulación de consultas preparadas para usar consultas nativas de MySQL (mayor seguridad contra inyección SQL)
    $conexion->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

} catch (PDOException $e) {
    // Registra el detalle técnico del error en el log del servidor (sin exponerlo al usuario)
    error_log('Error de conexión a MySQL: ' . $e->getMessage());
    
    // Envía un código de estado HTTP 500 (Error interno del servidor)
    http_response_code(500);
    
    // Detiene la ejecución del script y muestra un mensaje genérico y seguro al usuario
    die("No se pudo conectar con la base de datos.");
}
