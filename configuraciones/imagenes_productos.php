<?php

/**
 * Excepción personalizada para errores de validación o procesamiento
 * al subir imágenes de productos (permite diferenciarlos de errores críticos del sistema).
 */
class ImagenProductoException extends RuntimeException
{
}

/**
 * Valida, procesa y guarda la imagen subida para un producto en el servidor.
 * 
 * @param array $archivo El arreglo proveniente de $_FILES['nombre_campo'].
 * @return string La ruta relativa donde se guardó la imagen (ej. 'uploads/productos/abc123...jpg').
 * @throws ImagenProductoException Si el archivo no cumple con las validaciones (tamaño, formato, etc.).
 * @throws RuntimeException Si ocurre un error interno al crear carpetas o mover el archivo.
 */
function guardarImagenProducto(array $archivo): string
{
    // Verifica que el archivo se haya subido sin errores de PHP
    if (($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new ImagenProductoException('Selecciona una imagen válida.');
    }

    // Comprueba que la ruta temporal exista y que el archivo haya sido subido mediante HTTP POST
    $temporal = $archivo['tmp_name'] ?? '';
    if (!is_string($temporal) || !is_uploaded_file($temporal)) {
        throw new ImagenProductoException('No se pudo recibir la imagen.');
    }

    // Verifica que el peso del archivo no exceda los 3 Megabytes (3 * 1024 * 1024 bytes)
    $tamano = filesize($temporal);
    if ($tamano === false || $tamano > 3 * 1024 * 1024) {
        throw new ImagenProductoException('La imagen no puede superar 3 MB.');
    }

    // Analiza el contenido real del archivo (no solo su extensión) para confirmar que es una imagen válida
    $datosImagen = getimagesize($temporal);
    $tiposPermitidos = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG  => 'png',
        IMAGETYPE_WEBP => 'webp',
    ];

    // Si no es una imagen válida o su formato no está en la lista permitida, lanza una excepción
    if ($datosImagen === false || !isset($tiposPermitidos[$datosImagen[2]])) {
        throw new ImagenProductoException('Usa una imagen JPG, PNG o WEBP.');
    }

    // Define la ruta de destino y crea el directorio con permisos 0755 si aún no existe
    $directorio = __DIR__ . '/../uploads/productos';
    if (!is_dir($directorio) && !mkdir($directorio, 0755, true) && !is_dir($directorio)) {
        throw new RuntimeException('No se pudo preparar la carpeta para las imágenes.');
    }

    // Genera un nombre aleatorio único de 32 caracteres hexadecimales para evitar colisiones y sobrescrituras
    $nombreArchivo = bin2hex(random_bytes(16)) . '.' . $tiposPermitidos[$datosImagen[2]];
    
    // Mueve el archivo desde la carpeta temporal a su ubicación definitiva
    if (!move_uploaded_file($temporal, $directorio . '/' . $nombreArchivo)) {
        throw new RuntimeException('No se pudo guardar la imagen en el servidor.');
    }

    // Devuelve la ruta relativa lista para guardarse en la base de datos
    return 'uploads/productos/' . $nombreArchivo;
}

/**
 * Elimina de forma segura la imagen de un producto del servidor.
 * 
 * @param string|null $ruta La ruta relativa de la imagen almacenada en la base de datos.
 */
function eliminarImagenProducto(?string $ruta): void
{
    // Valida estrictamente con una expresión regular que la ruta coincida con el formato esperado.
    // Esto previene ataques de "Path Traversal" (ej. intentar borrar '../../config.php').
    if (!is_string($ruta)
        || preg_match('#^uploads/productos/[a-f0-9]{32}\.(?:jpg|png|webp)$#D', $ruta) !== 1) {
        return;
    }

    // Construye la ruta física completa en el servidor
    $archivo = __DIR__ . '/../' . $ruta;
    
    // Si el archivo existe en el disco, intenta eliminarlo; si falla, lo registra en el log
    if (is_file($archivo) && !unlink($archivo)) {
        error_log('No se pudo eliminar imagen de producto: ' . $ruta);
    }
}
