<?php

class ImagenProductoException extends RuntimeException
{
}

function guardarImagenProducto(array $archivo): string
{
    if (($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new ImagenProductoException('Selecciona una imagen válida.');
    }

    $temporal = $archivo['tmp_name'] ?? '';
    if (!is_string($temporal) || !is_uploaded_file($temporal)) {
        throw new ImagenProductoException('No se pudo recibir la imagen.');
    }

    $tamano = filesize($temporal);
    if ($tamano === false || $tamano > 3 * 1024 * 1024) {
        throw new ImagenProductoException('La imagen no puede superar 3 MB.');
    }

    $datosImagen = getimagesize($temporal);
    $tiposPermitidos = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG => 'png',
        IMAGETYPE_WEBP => 'webp',
    ];

    if ($datosImagen === false || !isset($tiposPermitidos[$datosImagen[2]])) {
        throw new ImagenProductoException('Usa una imagen JPG, PNG o WEBP.');
    }

    $directorio = __DIR__ . '/../uploads/productos';
    if (!is_dir($directorio) && !mkdir($directorio, 0755, true) && !is_dir($directorio)) {
        throw new RuntimeException('No se pudo preparar la carpeta para las imágenes.');
    }

    $nombreArchivo = bin2hex(random_bytes(16)) . '.' . $tiposPermitidos[$datosImagen[2]];
    if (!move_uploaded_file($temporal, $directorio . '/' . $nombreArchivo)) {
        throw new RuntimeException('No se pudo guardar la imagen en el servidor.');
    }

    return 'uploads/productos/' . $nombreArchivo;
}

function eliminarImagenProducto(?string $ruta): void
{
    if (!is_string($ruta)
        || preg_match('#^uploads/productos/[a-f0-9]{32}\.(?:jpg|png|webp)$#D', $ruta) !== 1) {
        return;
    }

    $archivo = __DIR__ . '/../' . $ruta;
    if (is_file($archivo) && !unlink($archivo)) {
        error_log('No se pudo eliminar imagen de producto: ' . $ruta);
    }
}
