<?php
function guardarImagenOptimizada(array $archivo, string $carpetaDestino, string $baseNombre, int $maxLado = 900, int $calidad = 80): array
{
    // Verifica que PHP haya recibido correctamente el archivo sin errores de subida
    if (($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Error al subir la imagen.'];
    }

    $tmp  = (string)($archivo['tmp_name'] ?? '');
    $info = ($tmp !== '' && is_file($tmp)) ? @getimagesize($tmp) : false;
    if ($info === false) {
        return ['ok' => false, 'error' => 'El archivo no es una imagen válida.'];
    }

    // Crea el recurso de imagen según el tipo detectado (JPEG, PNG, WebP)
    [$ancho, $alto, $tipo] = $info;
    $src = match ($tipo) {
        IMAGETYPE_JPEG => @imagecreatefromjpeg($tmp),
        IMAGETYPE_PNG  => @imagecreatefrompng($tmp),
        IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($tmp) : false,
        default        => false,
    };

    if (!$src) {
        return ['ok' => false, 'error' => 'Formato de imagen no soportado.'];
    }

    // Calcula dimensiones finales manteniendo proporción
    $escala     = min(1, $maxLado / max($ancho, $alto));
    $nuevoAncho = max(1, (int)round($ancho * $escala));
    $nuevoAlto  = max(1, (int)round($alto * $escala));

    $dst = imagecreatetruecolor($nuevoAncho, $nuevoAlto);

    // Conserva transparencia para PNG y WebP
    if ($tipo === IMAGETYPE_PNG || $tipo === IMAGETYPE_WEBP) {
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparente = imagecolorallocatealpha($dst, 255, 255, 255, 127);
        imagefilledrectangle($dst, 0, 0, $nuevoAncho, $nuevoAlto, $transparente);
    }

    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nuevoAncho, $nuevoAlto, $ancho, $alto);

    $carpetaLimpia = rtrim($carpetaDestino, '/\\');
    if ($carpetaLimpia === '') {
        $carpetaLimpia = __DIR__ . '/../assets/img';
    }

    if (!is_dir($carpetaLimpia) && !mkdir($carpetaLimpia, 0755, true) && !is_dir($carpetaLimpia)) {
        imagedestroy($src);
        imagedestroy($dst);
        return ['ok' => false, 'error' => 'No se pudo crear la carpeta de destino.'];
    }

    $nombreLimpio = preg_replace('/[^a-zA-Z0-9_-]/', '_', $baseNombre);
    $baseRuta     = $carpetaLimpia . DIRECTORY_SEPARATOR . $nombreLimpio;

    // Prioriza WebP si está disponible; si no, guarda como JPG con fondo blanco
    if (function_exists('imagewebp')) {
        $nombreFinal = $nombreLimpio . '.webp';
        $ok          = imagewebp($dst, $baseRuta . '.webp', $calidad);
    } else {
        $nombreFinal = $nombreLimpio . '.jpg';
        $fondo       = imagecreatetruecolor($nuevoAncho, $nuevoAlto);
        $blanco      = imagecolorallocate($fondo, 255, 255, 255);
        imagefill($fondo, 0, 0, $blanco);
        imagecopy($fondo, $dst, 0, 0, 0, 0, $nuevoAncho, $nuevoAlto);
        $ok = imagejpeg($fondo, $baseRuta . '.jpg', $calidad);
        imagedestroy($fondo);
    }

    imagedestroy($src);
    imagedestroy($dst);

    if (!$ok) {
        return ['ok' => false, 'error' => 'No se pudo guardar la imagen optimizada.'];
    }

    return ['ok' => true, 'archivo' => $nombreFinal];
}