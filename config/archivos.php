<?php
// config/archivos.php
/**
 * Archivos
 * Reglas para los archivos que suben los profesores (avisos y materiales de consulta).
 *
 * - El tamaño máximo sale de configuracion_sistema.max_archivo_mb (por defecto 5 MB).
 *   Los archivos se guardan en el servidor, así que se limita para no saturar el disco.
 *   Para videos conviene usar un enlace (YouTube, Drive, etc.) en vez de subir el archivo.
 * - Solo se aceptan extensiones de documentos e imágenes (nunca scripts).
 * - Los archivos nuevos van a uploads/avisos/ y uploads/materiales_clase/ con nombre aleatorio.
 *   Los archivos viejos de uploads/materiales/ (de las tareas) NUNCA se borran desde aquí.
 */
require_once __DIR__ . '/db.php';

class Archivos
{
    const LIMITE_POR_DEFECTO_MB = 5;
    const LIMITE_TECHO_MB = 20; // aunque la configuración diga más, nunca se pasa de esto

    // extensión => tipos MIME aceptados (los de Office a veces se detectan como zip/octet-stream)
    private static $permitidos = [
        'pdf'  => ['application/pdf'],
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png'  => ['image/png'],
        'doc'  => ['application/msword', 'application/vnd.ms-office', 'application/octet-stream', 'application/CDFV2'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
        'xls'  => ['application/vnd.ms-excel', 'application/vnd.ms-office', 'application/octet-stream', 'application/CDFV2'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'],
        'ppt'  => ['application/vnd.ms-powerpoint', 'application/vnd.ms-office', 'application/octet-stream', 'application/CDFV2'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip', 'application/octet-stream'],
    ];

    // Carpetas nuevas donde se permite guardar y BORRAR (prefijo de nombre => carpeta)
    private static $carpetas = [
        'avisos'           => ['dir' => 'uploads/avisos/',           'prefijo' => 'aviso_'],
        'materiales_clase' => ['dir' => 'uploads/materiales_clase/', 'prefijo' => 'mat_'],
    ];

    public static function extensionesPermitidas()
    {
        return array_keys(self::$permitidos);
    }

    /** Límite en MB (de la tabla de configuración; si falla, el valor por defecto). */
    public static function limiteMB()
    {
        $mb = self::LIMITE_POR_DEFECTO_MB;
        try {
            $db = new Database();
            $conn = $db->getConnection();
            if ($conn) {
                $stmt = $conn->prepare("SELECT valor FROM configuracion_sistema WHERE parametro = 'max_archivo_mb' LIMIT 1");
                $stmt->execute();
                $v = $stmt->fetchColumn();
                if ($v !== false && is_numeric($v) && (float)$v > 0) {
                    $mb = (float)$v;
                }
            }
        } catch (Throwable $e) {
            error_log('Archivos::limiteMB -> ' . $e->getMessage());
        }
        return (int)min(max(1, floor($mb)), self::LIMITE_TECHO_MB);
    }

    public static function formatoTamano($bytes)
    {
        $bytes = (int)$bytes;
        if ($bytes <= 0) return '';
        if ($bytes < 1024 * 1024) return max(1, round($bytes / 1024)) . ' KB';
        return number_format($bytes / (1024 * 1024), 1) . ' MB';
    }

    /**
     * Valida y guarda un archivo de $_FILES.
     * @param array  $file       Entrada de $_FILES (ej. $_FILES['archivo'])
     * @param string $carpeta    'avisos' o 'materiales_clase'
     * @param string|null $nombre_mostrar  Nombre bonito para los alumnos (sin extensión; si la trae se respeta).
     *                           Solo cambia lo que se MUESTRA: en disco el archivo siempre lleva nombre único aleatorio.
     * @return array ['ok'=>true,'ruta'=>..., 'nombre'=>..., 'tamano'=>...]  o  ['ok'=>false,'error'=>'...']
     */
    public static function guardar(array $file, $carpeta, $nombre_mostrar = null)
    {
        if (!isset(self::$carpetas[$carpeta])) {
            return ['ok' => false, 'error' => 'Carpeta de destino no válida'];
        }
        $limiteMB = self::limiteMB();
        $limiteBytes = $limiteMB * 1024 * 1024;

        $err = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($err === UPLOAD_ERR_INI_SIZE) {
            // PHP lo cortó antes de llegar aquí: el límite del servidor (php.ini) es menor al configurado
            error_log('Archivos::guardar -> upload_max_filesize=' . ini_get('upload_max_filesize') . ' post_max_size=' . ini_get('post_max_size') . ' (subir upload_max_filesize a >= ' . $limiteMB . 'M)');
            return ['ok' => false, 'error' => 'El archivo supera el máximo que acepta el servidor (' . ini_get('upload_max_filesize') . '). Si es un video, pega mejor un enlace.'];
        }
        if ($err === UPLOAD_ERR_FORM_SIZE) {
            return ['ok' => false, 'error' => "El archivo es muy pesado (máximo {$limiteMB} MB). Si es un video, pega mejor un enlace."];
        }
        if ($err !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'No se pudo subir el archivo (código ' . (int)$err . ')'];
        }
        if (!is_uploaded_file($file['tmp_name'])) {
            return ['ok' => false, 'error' => 'Archivo no válido'];
        }
        if ($file['size'] > $limiteBytes) {
            return ['ok' => false, 'error' => "El archivo es muy pesado (máximo {$limiteMB} MB). Si es un video, pega mejor un enlace."];
        }
        if ($file['size'] <= 0) {
            return ['ok' => false, 'error' => 'El archivo está vacío'];
        }

        $original = self::limpiarNombre($file['name'] ?? 'archivo');
        $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        $nombre_mostrar = trim((string)$nombre_mostrar);
        if ($nombre_mostrar !== '') {
            $original = self::nombreVisible($nombre_mostrar, $ext);
        }
        if (!isset(self::$permitidos[$ext])) {
            return ['ok' => false, 'error' => 'Tipo de archivo no permitido. Usa: ' . implode(', ', self::extensionesPermitidas()) . '.'];
        }

        // El contenido real debe coincidir con la extensión
        if (class_exists('finfo')) {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
            if ($mime === false || !in_array($mime, self::$permitidos[$ext], true)) {
                return ['ok' => false, 'error' => 'El contenido del archivo no coincide con su extensión (.' . $ext . ')'];
            }
        }

        $cfg = self::$carpetas[$carpeta];
        $dirAbs = __DIR__ . '/../' . $cfg['dir'];
        if (!is_dir($dirAbs) && !mkdir($dirAbs, 0755, true)) {
            return ['ok' => false, 'error' => 'No se pudo crear la carpeta de archivos en el servidor'];
        }

        $nombreUnico = $cfg['prefijo'] . bin2hex(random_bytes(8)) . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], $dirAbs . $nombreUnico)) {
            return ['ok' => false, 'error' => 'No se pudo guardar el archivo en el servidor'];
        }

        return [
            'ok'     => true,
            'ruta'   => $cfg['dir'] . $nombreUnico,
            'nombre' => $original,
            'tamano' => (int)$file['size'],
        ];
    }

    /** Borra un archivo subido con este sistema. Ignora (sin borrar) cualquier ruta que no sea de las carpetas nuevas. */
    public static function eliminar($ruta)
    {
        if (!$ruta) return false;
        foreach (self::$carpetas as $cfg) {
            if (strpos($ruta, $cfg['dir'] . $cfg['prefijo']) === 0 && basename($ruta) === substr($ruta, strlen($cfg['dir']))) {
                $abs = __DIR__ . '/../' . $ruta;
                return is_file($abs) ? @unlink($abs) : false;
            }
        }
        return false; // p. ej. uploads/materiales/material_*.pdf (archivos viejos): no se tocan
    }

    /** Valida un enlace (solo http/https). Devuelve la URL limpia o null. */
    public static function validarUrl($url)
    {
        $url = trim((string)$url);
        if ($url === '' || mb_strlen($url) > 500) return null;
        if (!preg_match('#^https?://#i', $url)) return null;
        return filter_var($url, FILTER_VALIDATE_URL) ? $url : null;
    }

    /** Ruta absoluta de un archivo guardado, solo si está dentro de uploads/. */
    public static function rutaAbsoluta($ruta)
    {
        if (!$ruta || strpos($ruta, 'uploads/') !== 0 || strpos($ruta, '..') !== false) return null;
        $abs = realpath(__DIR__ . '/../' . $ruta);
        $base = realpath(__DIR__ . '/../uploads');
        if ($abs === false || $base === false || strpos($abs, $base . DIRECTORY_SEPARATOR) !== 0) return null;
        return is_file($abs) ? $abs : null;
    }

    /**
     * Nombre para mostrar: "Dosificador 1er trimestre" + ext -> "Dosificador 1er trimestre.pdf".
     * Quita rutas, caracteres de control y la extensión si ya venía escrita; máximo 100 caracteres sin extensión.
     */
    public static function nombreVisible($texto, $ext)
    {
        $base = basename(str_replace('\\', '/', (string)$texto));
        $base = preg_replace('/[\x00-\x1F\x7F<>:"|?*]/u', '', $base);
        $base = trim(preg_replace('/\s+/u', ' ', $base));
        $ext = strtolower(ltrim((string)$ext, '.'));
        if ($ext !== '' && strtolower(substr($base, -strlen($ext) - 1)) === '.' . $ext) {
            $base = substr($base, 0, -strlen($ext) - 1);
        }
        $base = trim(mb_substr($base, 0, 100), " .");
        if ($base === '') $base = 'archivo';
        return $ext !== '' ? $base . '.' . $ext : $base;
    }

    /** Extensión (minúsculas) de una ruta guardada */
    public static function extension($ruta)
    {
        return strtolower(pathinfo((string)$ruta, PATHINFO_EXTENSION));
    }

    private static function limpiarNombre($nombre)
    {
        $nombre = basename(str_replace('\\', '/', (string)$nombre));
        $nombre = preg_replace('/[\x00-\x1F\x7F]/u', '', $nombre);
        if (mb_strlen($nombre) > 150) {
            $ext = pathinfo($nombre, PATHINFO_EXTENSION);
            $nombre = mb_substr(pathinfo($nombre, PATHINFO_FILENAME), 0, 140) . ($ext ? '.' . $ext : '');
        }
        return $nombre === '' ? 'archivo' : $nombre;
    }
}
