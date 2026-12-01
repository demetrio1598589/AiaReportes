<?php
namespace App\Controller;
use App\Models\InformeModel;
use App\Models\InformeVersionModel;
use App\Models\InformeRevisionModel;
use App\Models\AsistenciaModel;
use App\Models\NotificacionModel;
use App\Models\ProyectoModel;
use App\Utils\HtmlSanitizer;
use PDO;

require_once __DIR__ . '/../helpers/report_project_context.php';

class InformeController
{
    private $informeModel;
    private $asistenciaModel;
    private $proyectoModel;

    public function __construct()
    {
        date_default_timezone_set('America/Lima');
        $this->informeModel = new InformeModel();
        $this->asistenciaModel = new AsistenciaModel();
        $this->proyectoModel = new ProyectoModel();
    }

    /**
     * Resuelve el proyecto de contexto y comprueba que pertenezca al usuario.
     *
     * @return array{proyecto:?array,mensaje:string}
     */
    private function resolverProyectoAsignado(int $usuarioId, ?int $idProyecto): array
    {
        $proyectos = $this->proyectoModel->getByUsuario($usuarioId);
        if ($idProyecto === null || $idProyecto <= 0) {
            if (count($proyectos) === 1) {
                return ['proyecto' => $proyectos[0], 'mensaje' => ''];
            }
            if (count($proyectos) > 1) {
                return ['proyecto' => null, 'mensaje' => 'Seleccione un proyecto antes de abrir sus informes.'];
            }
            return ['proyecto' => null, 'mensaje' => 'No tiene proyectos asignados para generar informes.'];
        }

        foreach ($proyectos as $proyecto) {
            if ((int) $proyecto['id_proyecto'] === $idProyecto) {
                return ['proyecto' => $proyecto, 'mensaje' => ''];
            }
        }

        return ['proyecto' => null, 'mensaje' => 'El proyecto solicitado no está asignado a este usuario.'];
    }

    private function superaLimiteEdicion(string $fecha): bool
    {
        $limite = date(
            'Y-m-d',
            strtotime('-' . self::DIAS_GENERACION_SIN_ASISTENCIA . ' days')
        );
        return $fecha < $limite;
    }

    public function gestionarInformeDiario($usuario_id, $fecha_target = null, ?int $idProyecto = null)
    {
        $fecha_uso = $fecha_target ?: date('Y-m-d');
        $contextoProyecto = $this->resolverProyectoAsignado((int) $usuario_id, $idProyecto);
        if (!$contextoProyecto['proyecto']) {
            return [
                'error_proyecto' => $contextoProyecto['mensaje'],
                'requiere_seleccion_proyecto' => strpos($contextoProyecto['mensaje'], 'Seleccione') === 0,
            ];
        }
        $proyecto = $contextoProyecto['proyecto'];
        $idProyecto = (int) $proyecto['id_proyecto'];

        // Usamos AsistenciaModel (deberíamos tener un metodo que reciba la fecha también, pero para simplificar, usaremos la DB directa)
        $db = $this->informeModel->getConnection();
        $stmtA = $db->prepare(
            "SELECT * FROM asistencias
             WHERE id_usuario = ? AND fecha = ? AND id_proyecto = ? LIMIT 1"
        );
        $stmtA->execute([$usuario_id, $fecha_uso, $idProyecto]);
        $asistencia = $stmtA->fetch(PDO::FETCH_ASSOC);

        if (!$asistencia && !$fecha_target) {
            // Si es hoy y no marcó, no le dejamos
            if ($fecha_uso === date('Y-m-d')) {
                return ['error' => 'debe_marcar_asistencia'];
            }
        }

        $informe = $this->informeModel->obtenerInformePorFecha($usuario_id, $fecha_uso, $idProyecto);

        if (!$informe && $asistencia) {
            // El informe se crea automáticamente solo de lunes a viernes.
            // Sábado y domingo requieren que el colaborador decida generarlo.
            $esFinDeSemana = (int) date('N', strtotime($fecha_uso)) >= 6;
            $rangoProyecto = $this->proyectoModel->validarFechaInforme($idProyecto, $fecha_uso);
            if (!$esFinDeSemana && !$this->superaLimiteEdicion($fecha_uso) && $rangoProyecto['valido']) {
                $asistencia_id = $asistencia['id_asistencia'];
                $this->informeModel->crearInforme($usuario_id, $asistencia_id, $idProyecto, $fecha_uso);
                $informe = $this->informeModel->obtenerInformePorFecha($usuario_id, $fecha_uso, $idProyecto);
            }
        }

        if (!$informe) {
            $informe = [];
        }

        $detalles = [];
        if (!empty($informe['id_informe'])) {
            $detalles_db = $this->informeModel->obtenerDetalles($informe['id_informe']);
            foreach ($detalles_db as $det) {
                $det['fotos'] = $this->informeModel->obtenerFotosPorDetalle($det['id_detalle']);
                $detalles[] = $this->prepararDetalle($det);
            }
        }

        $informes_semana = $this->informeModel->obtenerInformesSemana($usuario_id, $idProyecto);
        $revision = $this->obtenerDatosRevision($informe['id_informe'] ?? null);

        $generador = '';
        if (!empty($informe['id_usuario_generador'])) {
            $stmtG = $db->prepare("SELECT CONCAT_WS(' ', nombres, apellidos) FROM usuarios WHERE id_usuario = ? LIMIT 1");
            $stmtG->execute([(int) $informe['id_usuario_generador']]);
            $generador = (string) ($stmtG->fetchColumn() ?: '');
        }

        return [
            'id_informe' => $informe['id_informe'] ?? null,
            'fecha_informe' => $fecha_uso,
            'id_proyecto' => $idProyecto,
            'nombre_proyecto' => (string) $proyecto['nombre_proyecto'],
            'tiene_asistencia' => (bool) $asistencia,
            'edicion_bloqueada' => !empty($informe['id_informe']) && $this->superaLimiteEdicion($fecha_uso),
            'titulo_informe' => $informe['titulo_informe'] ?? '',
            'estado_informe' => $informe['estado_informe'] ?? 'Borrador',
            'contenido_html' => $informe['contenido_html'] ?? '',
            'contenido_actualizado_en' => $informe['contenido_actualizado_en'] ?? null,
            'version_actual' => (int) ($informe['version_actual'] ?? 1),
            'origen_informe' => $informe['origen_informe'] ?? 'Normal',
            'generado_sin_asistencia' => (int) ($informe['generado_sin_asistencia'] ?? 0),
            'motivo_generacion' => $informe['motivo_generacion'] ?? '',
            'id_usuario_generador' => $informe['id_usuario_generador'] ?? null,
            'fecha_generacion' => $informe['fecha_generacion'] ?? null,
            'generador_nombre' => $generador,
            'versiones' => !empty($informe['id_informe'])
                ? $this->obtenerVersionesInforme((int) $informe['id_informe'])
                : [],
            'detalles' => $detalles,
            'informes_semana' => $informes_semana,
            'observaciones' => $revision['observaciones'],
            'obs_resumen' => $revision['resumen'],
            'historial_estados' => $revision['historial_estados'],
        ];
    }

    public function verInforme($informe_id, $usuario_id)
    {
        $db = (new \Config\Database())->getConnection();
        $sql = "SELECT i.*, p.nombre_proyecto
                FROM informes i
                LEFT JOIN proyectos p ON p.id_proyecto = i.id_proyecto
                WHERE i.id_informe = ? AND i.id_usuario = ?";
        $stmt = $db->prepare($sql);
        $stmt->execute([$informe_id, $usuario_id]);
        $informe = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$informe)
            return null;

        $detalles = [];
        $detalles_db = $this->informeModel->obtenerDetalles($informe['id_informe']);
        foreach ($detalles_db as $det) {
            $det['fotos'] = $this->informeModel->obtenerFotosPorDetalle($det['id_detalle']);
            $detalles[] = $this->prepararDetalle($det);
        }

        $revision = $this->obtenerDatosRevision((int) $informe['id_informe']);

        return [
            'id_informe' => $informe['id_informe'],
            'titulo_informe' => $informe['titulo_informe'],
            'estado_informe' => $informe['estado_informe'],
            'contenido_html' => $informe['contenido_html'] ?? '',
            'contenido_actualizado_en' => $informe['contenido_actualizado_en'] ?? null,
            'version_actual' => (int) ($informe['version_actual'] ?? 1),
            'versiones' => $this->obtenerVersionesInforme((int) $informe['id_informe']),
            'fecha_informe' => $informe['fecha_informe'],
            'id_proyecto' => (int) $informe['id_proyecto'],
            'nombre_proyecto' => (string) ($informe['nombre_proyecto'] ?? ''),
            'edicion_bloqueada' => $this->superaLimiteEdicion((string) $informe['fecha_informe']),
            'detalles' => $detalles,
            'observaciones' => $revision['observaciones'],
            'obs_resumen' => $revision['resumen'],
            'historial_estados' => $revision['historial_estados'],
        ];
    }

    /**
     * Prepara la descripción de una actividad para el editor y la vista.
     * Las descripciones nuevas se guardan como HTML sanitizado; las antiguas
     * se muestran como texto plano conservando sus saltos de línea.
     */
    private function prepararDetalle(array $det): array
    {
        $descripcion = (string) ($det['descripcion_actividad'] ?? '');
        if (!empty($det['descripcion_es_html'])) {
            $det['descripcion_editor'] = $descripcion;
        } else {
            $det['descripcion_editor'] = nl2br(htmlspecialchars($descripcion, ENT_QUOTES, 'UTF-8'));
        }

        return $det;
    }

    private function obtenerProyectoDesdeAsistencia($id_asistencia)
    {        $db = (new \Config\Database())->getConnection();

        $sql = "SELECT id_proyecto FROM asistencias WHERE id_asistencia = ?";
        $stmt = $db->prepare($sql);
        $stmt->execute([$id_asistencia]);

        return $stmt->fetchColumn();
    }
    private function redimensionarYGuardarImagen($origen, $destino, $max_width = 1240)
    {
        if (!function_exists('imagecreatefromjpeg'))
            return false;

        $info = @getimagesize($origen);
        if (!$info)
            return false;

        $mime = $info['mime'];
        switch ($mime) {
            case 'image/jpeg':
                $img = @imagecreatefromjpeg($origen);
                if (function_exists('exif_read_data')) {
                    $exif = @exif_read_data($origen);
                    if ($exif && isset($exif['Orientation'])) {
                        $ort = $exif['Orientation'];
                        switch ($ort) {
                            case 3:
                                $img = imagerotate($img, 180, 0);
                                break;
                            case 6:
                                $img = imagerotate($img, -90, 0);
                                break;
                            case 8:
                                $img = imagerotate($img, 90, 0);
                                break;
                        }
                    }
                }
                break;
            case 'image/png':
                $img = @imagecreatefrompng($origen);
                break;
            case 'image/webp':
                $img = @imagecreatefromwebp($origen);
                break;
            default:
                return false;
        }

        if (!$img)
            return false;

        $width = imagesx($img);
        $height = imagesy($img);

        if ($width > $max_width) {
            $new_width = $max_width;
            $new_height = floor($height * ($max_width / $width));
            $tmp_img = imagecreatetruecolor($new_width, $new_height);

            if ($mime == 'image/png' || $mime == 'image/webp') {
                imagealphablending($tmp_img, false);
                imagesavealpha($tmp_img, true);
                $transparent = imagecolorallocatealpha($tmp_img, 255, 255, 255, 127);
                imagefilledrectangle($tmp_img, 0, 0, $new_width, $new_height, $transparent);
            }

            imagecopyresampled($tmp_img, $img, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
            imagedestroy($img);
            $img = $tmp_img;
        }

        switch ($mime) {
            case 'image/jpeg':
                imagejpeg($img, $destino, 80);
                break;
            case 'image/png':
                imagepng($img, $destino, 8);
                break;
            case 'image/webp':
                imagewebp($img, $destino, 80);
                break;
        }
        imagedestroy($img);
        return true;
    }

    public function guardar($data, $files)
    {
        $informe_id = (int) ($data['informe_id'] ?? 0);
        $usuario_id = (int) ($_SESSION['user']['id_usuario'] ?? 0);
        if ($informe_id <= 0 || $usuario_id <= 0) {
            $this->redirigirDiarioConError(date('Y-m-d'), 0, 'No se identificó el informe a guardar.');
        }

        $stmtInforme = $this->informeModel->getConnection()->prepare(
            "SELECT id_usuario, id_proyecto, tipo_informe, fecha_informe, estado_informe
             FROM informes WHERE id_informe = ? LIMIT 1"
        );
        $stmtInforme->execute([$informe_id]);
        $informeActual = $stmtInforme->fetch(PDO::FETCH_ASSOC);
        if (!$informeActual
            || (int) $informeActual['id_usuario'] !== $usuario_id
            || $informeActual['tipo_informe'] !== 'Diario') {
            $this->redirigirDiarioConError(date('Y-m-d'), 0, 'El informe diario no pertenece a este usuario.');
        }

        $fechaInforme = (string) $informeActual['fecha_informe'];
        $idProyectoInforme = (int) $informeActual['id_proyecto'];
        if (!\app_puede_redactar_informe_en_proyecto(
            $idProyectoInforme,
            (string) ($_SESSION['user_role'] ?? '')
        )) {
            $this->redirigirDiarioConError(
                $fechaInforme,
                $idProyectoInforme,
                'Gerencia y administración solo pueden redactar informes en la sede central.'
            );
        }
        if ($this->superaLimiteEdicion($fechaInforme)) {
            $this->redirigirDiarioConError(
                $fechaInforme,
                $idProyectoInforme,
                'No se pueden editar ni guardar informes con más de 30 días. Solicite al revisor que archive el informe si quedó incompleto o sin corrección.'
            );
        }
        if (!in_array($informeActual['estado_informe'], ['Borrador', 'Observado', 'En Correccion'], true)) {
            $this->redirigirDiarioConError(
                $fechaInforme,
                $idProyectoInforme,
                'El informe no se encuentra en un estado editable.'
            );
        }

        // ELIMINAR FOTO - AHORA CON ELIMINACIÓN FÍSICA
        if (isset($data['eliminar_foto'])) {
            $this->informeModel->eliminarFoto($data['eliminar_foto']);
            header("Location: " . BASE_PATH . "index.php?uri=informes/informeDiario&fecha=" . urlencode($fechaInforme) . '&proyecto=' . $idProyectoInforme);
            exit;
        }

        $accion = $data['accion'] ?? 'borrador';
        $esGuardarVersion = ($accion === 'guardar_version');

        $estadoActual = $this->informeModel->obtenerEstadoInforme($informe_id);
        $esCorreccion = in_array($estadoActual, ['Observado', 'En Correccion'], true);

        if ($accion === 'enviar') {
            $estado = 'Enviado';
        } elseif ($esGuardarVersion) {
            $estado = $esCorreccion ? 'En Correccion' : ($estadoActual ?: 'Borrador');
        } elseif ($esCorreccion) {
            $estado = 'En Correccion';
        } else {
            $estado = 'Borrador';
        }

        $datosInforme = ['estado' => $estado];
        if (array_key_exists('titulo', $data)) {
            $datosInforme['titulo'] = $data['titulo'];
        }
        $this->informeModel->actualizarInforme($informe_id, $datosInforme);

        // Contenido del editor WYSIWYG: se guarda sanitizado.
        // Los borradores de corrección se versionan después de guardar.
        if (array_key_exists('contenido_html', $data)) {
            $html = HtmlSanitizer::limpiar((string) $data['contenido_html']);
            $this->informeModel->actualizarContenidoHtml($informe_id, $html);
        }

        // El editor unificado del informe diario envía solo `contenido_html`.
        // Si el formulario no incluye actividades, el legado (`informe_detalles`
        // e `informe_fotos`) se conserva intacto para versiones e historial.
        if (array_key_exists('detalles', $data)) {
            $detalles = is_array($data['detalles']) ? $data['detalles'] : [];
            $ids_presentes = [];

            foreach ($detalles as $idx => $det) {
                $titulo = $det['titulo'] ?? '';
                // La descripción ahora proviene del editor enriquecido de la actividad.
                $desc = HtmlSanitizer::limpiar((string) ($det['descripcion'] ?? ''));
                $orden = $idx + 1;

                if (!empty($det['id_detalle']) && $det['id_detalle'] !== 'new') {
                    $id_detalle = $det['id_detalle'];
                    $this->informeModel->actualizarDetalle($id_detalle, $titulo, $desc, $orden, $desc !== '');
                } else {
                    $id_detalle = $this->informeModel->guardarDetalle($informe_id, $titulo, $desc, $orden, $desc !== '');
                }
                $ids_presentes[] = $id_detalle;

                $file_input = 'fotos_' . $idx;
                if (!empty($files[$file_input]['name'][0])) {
                    foreach ($files[$file_input]['tmp_name'] as $key => $tmp) {
                        if ($files[$file_input]['error'][$key] === UPLOAD_ERR_OK) {
                            $ext = pathinfo($files[$file_input]['name'][$key], PATHINFO_EXTENSION);
                            $nombre = time() . "_" . uniqid() . "." . $ext;

                            $uploadDir = __DIR__ . "/../../public/Uploads/informes/" . $usuario_id . "/";
                            if (!is_dir($uploadDir))
                                mkdir($uploadDir, 0777, true);

                            $nombre = time() . "_" . uniqid() . "." . $ext;
                            $destino = $uploadDir . $nombre;

                            $procesado = $this->redimensionarYGuardarImagen($tmp, $destino);
                            if (!$procesado) {
                                move_uploaded_file($tmp, $destino);
                            }

                            // Guardamos la ruta que incluye el id de usuario para poder rutearlo dinamicamente
                            $ruta_relativa = $usuario_id . "/" . $nombre;
                            $this->informeModel->guardarFoto($id_detalle, $ruta_relativa, '');
                        }
                    }
                }
            }

            // Eliminar detalles que el usuario borró en la vista
            $this->informeModel->eliminarDetallesNoPresentes($informe_id, $ids_presentes);
        }

        $fecha_informe = $this->obtenerFechaInforme($informe_id);

        if ($accion === 'enviar' && $estadoActual !== 'Enviado') {
            $this->registrarEnvioInforme((int) $informe_id, $estadoActual, (int) $usuario_id);
        }

        if ($esGuardarVersion) {
            try {
                $version = $this->guardarVersionManual(
                    (int) $informe_id,
                    (int) $usuario_id,
                    $data['comentario_version'] ?? null,
                    $esCorreccion ? 'Correccion' : 'Manual'
                );
                header("Location: " . BASE_PATH . "index.php?uri=informes/informeDiario&fecha=" . urlencode($fecha_informe) . "&version_ok=" . $version['numero'] . '&proyecto=' . $idProyectoInforme);
            } catch (\Throwable $e) {
                header("Location: " . BASE_PATH . "index.php?uri=informes/informeDiario&fecha=" . urlencode($fecha_informe) . "&error=" . urlencode($e->getMessage()) . '&proyecto=' . $idProyectoInforme);
            }
            exit;
        }

        if ($accion === 'enviar' || $esCorreccion) {
            try {
                $version = $this->guardarVersionManual(
                    (int) $informe_id,
                    (int) $usuario_id,
                    $esCorreccion
                        ? ($accion === 'enviar' ? 'Corrección enviada.' : 'Borrador de corrección guardado.')
                        : 'Informe enviado.',
                    $esCorreccion ? 'Correccion' : 'Manual'
                );
            } catch (\Throwable $e) {
                header("Location: " . BASE_PATH . "index.php?uri=informes/informeDiario&fecha=" . urlencode($fecha_informe) . "&error=" . urlencode($e->getMessage()) . '&proyecto=' . $idProyectoInforme);
                exit;
            }
        }

        if ($estado === 'Enviado') {
            header("Location: " . BASE_PATH . "index.php?uri=informes/verInformeDiario&id=" . $informe_id);
        } else {
            // Mantener la ventana del informe editado (día correspondiente), no ir al día actual
            header("Location: " . BASE_PATH . "index.php?uri=informes/informeDiario&fecha=" . urlencode($fecha_informe) . '&proyecto=' . $idProyectoInforme);
        }
        exit;
    }

    /**
     * Sube una imagen incrustada en el editor del informe diario.
     * Responde JSON con la ruta relativa que TinyMCE inserta en el documento.
     */
    public function subirImagenEditor(): void
    {
        if (ob_get_level() > 0) {
            ob_clean();
        }
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');

        $responder = static function (array $payload, int $estado = 200): void {
            http_response_code($estado);
            echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            exit;
        };

        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            $responder(['error' => 'Método no permitido.'], 405);
        }

        $usuario_id = (int) ($_SESSION['user']['id_usuario'] ?? 0);
        if ($usuario_id <= 0) {
            $responder(['error' => 'La sesión no es válida. Vuelva a iniciar sesión.'], 401);
        }

        $archivo = $_FILES['file'] ?? $_FILES['imagen'] ?? null;
        if (!is_array($archivo) || !isset($archivo['tmp_name'])) {
            $responder(['error' => 'No se recibió ninguna imagen.'], 400);
        }

        $erroresSubida = [
            UPLOAD_ERR_INI_SIZE => 'La imagen supera el tamaño permitido por el servidor.',
            UPLOAD_ERR_FORM_SIZE => 'La imagen supera el tamaño permitido por el formulario.',
            UPLOAD_ERR_PARTIAL => 'La imagen se subió de forma incompleta.',
            UPLOAD_ERR_NO_FILE => 'No se recibió ninguna imagen.',
            UPLOAD_ERR_NO_TMP_DIR => 'El servidor no tiene una carpeta temporal disponible.',
            UPLOAD_ERR_CANT_WRITE => 'El servidor no pudo escribir la imagen.',
            UPLOAD_ERR_EXTENSION => 'Una extensión del servidor detuvo la subida.',
        ];
        $codigoError = (int) ($archivo['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($codigoError !== UPLOAD_ERR_OK) {
            $responder(['error' => $erroresSubida[$codigoError] ?? 'No se pudo subir la imagen.'], 400);
        }

        $tamano = (int) ($archivo['size'] ?? 0);
        if ($tamano <= 0 || $tamano > 8 * 1024 * 1024) {
            $responder(['error' => 'La imagen debe pesar entre 1 byte y 8 MB.'], 400);
        }

        if (!is_uploaded_file($archivo['tmp_name'])) {
            $responder(['error' => 'El archivo recibido no es válido.'], 400);
        }

        $info = @getimagesize($archivo['tmp_name']);
        $mimesPermitidos = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        $mime = (string) ($info['mime'] ?? '');
        if (!isset($mimesPermitidos[$mime])) {
            $responder(['error' => 'Formato no permitido. Use JPG, PNG o WEBP.'], 415);
        }

        $carpeta = __DIR__ . '/../../public/Uploads/informes/' . $usuario_id . '/editor/';
        if (!is_dir($carpeta) && !mkdir($carpeta, 0775, true) && !is_dir($carpeta)) {
            $responder(['error' => 'No se pudo preparar la carpeta de imágenes.'], 500);
        }

        $nombre = 'editor_' . date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $mimesPermitidos[$mime];
        $destino = $carpeta . $nombre;

        $guardado = $this->redimensionarYGuardarImagen($archivo['tmp_name'], $destino, 1600);
        if (!$guardado) {
            $guardado = move_uploaded_file($archivo['tmp_name'], $destino);
        }
        if (!$guardado) {
            $responder(['error' => 'No se pudo guardar la imagen en el servidor.'], 500);
        }

        // Ruta relativa: funciona tanto dentro del iframe de TinyMCE como en las vistas.
        $responder([
            'location' => 'public/Uploads/informes/' . $usuario_id . '/editor/' . $nombre,
        ]);
    }

    /**
     * Crea una versión manual (snapshot inmutable) del informe actual.
     * No cambia el estado del informe; solo actualiza version_actual y el hash.
     *
     * @return array{id_version:int, numero:int, hash:string}
     */
    public function guardarVersionManual($idInforme, $idAutor, $comentario = null, $tipoVersion = 'Manual')
    {
        $db = $this->informeModel->getConnection();
        $versionModel = new InformeVersionModel($db);

        $stmt = $db->prepare("SELECT id_informe, estado_informe FROM informes WHERE id_informe = ? LIMIT 1");
        $stmt->execute([$idInforme]);
        $informe = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$informe) {
            throw new \RuntimeException('El informe no existe.');
        }

        $iniciaTransaccion = !$db->inTransaction();
        if ($iniciaTransaccion) {
            $db->beginTransaction();
        }
        try {
            $contenido = $versionModel->construirContenido((int) $informe['id_informe']);
            $json = $versionModel->serializar($contenido);
            $hash = $versionModel->calcularHash($json);
            $numero = $versionModel->siguienteNumero((int) $informe['id_informe']);
            $idVersionOrigen = $versionModel->obtenerUltimaVersionId((int) $informe['id_informe']);

            $comentarioLimpio = $comentario !== null ? trim((string) $comentario) : '';

            $idVersion = $versionModel->insertarVersion(
                (int) $informe['id_informe'],
                $numero,
                (int) $idAutor,
                (string) $tipoVersion,
                'Autor',
                InformeVersionModel::estadoVersionParaInforme($informe['estado_informe']),
                $json,
                $hash,
                $comentarioLimpio !== '' ? $comentarioLimpio : null,
                $idVersionOrigen
            );

            $db->prepare(
                "UPDATE informes
                 SET version_actual = :numero, hash_contenido = :hash
                 WHERE id_informe = :id"
            )->execute([
                ':numero' => $numero,
                ':hash' => $hash,
                ':id' => $informe['id_informe'],
            ]);

            if ($iniciaTransaccion) {
                $db->commit();
            }

            return ['id_version' => $idVersion, 'numero' => $numero, 'hash' => $hash];
        } catch (\Throwable $e) {
            if ($iniciaTransaccion && $db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Versiones visibles en el editor. Si la tabla aún no existe, devuelve [].
     */
    public function obtenerVersionesInforme($idInforme)
    {
        try {
            $modelo = new InformeVersionModel($this->informeModel->getConnection());
            return $modelo->listarVersiones((int) $idInforme);
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Observaciones, resumen e historial de estados de un informe (P6).
     * Si las tablas aún no existen devuelve estructuras vacías.
     */
    public function obtenerDatosRevision($idInforme): array
    {
        $vacio = [
            'observaciones' => [],
            'resumen' => [
                'total' => 0, 'pendientes' => 0, 'en_proceso' => 0,
                'subsanadas' => 0, 'cerradas' => 0, 'rechazadas' => 0,
                'abiertas' => 0, 'porcentaje_cumplimiento' => 0,
            ],
            'historial_estados' => [],
        ];

        if (empty($idInforme)) {
            return $vacio;
        }

        try {
            $modelo = new InformeRevisionModel($this->informeModel->getConnection());
            return [
                'observaciones' => $modelo->listarObservaciones((int) $idInforme),
                'resumen' => $modelo->resumenObservaciones((int) $idInforme),
                'historial_estados' => $modelo->historialEstados((int) $idInforme),
            ];
        } catch (\Throwable $e) {
            return $vacio;
        }
    }

    private function obtenerFechaInforme($informe_id)
    {
        if (!$informe_id) {
            return date('Y-m-d');
        }

        $db = $this->informeModel->getConnection();
        $stmt = $db->prepare("SELECT fecha_informe FROM informes WHERE id_informe = ? LIMIT 1");
        $stmt->execute([$informe_id]);
        return $stmt->fetchColumn() ?: date('Y-m-d');
    }

    /**
     * Marca la fecha de envío y deja constancia en el historial de estados.
     */
    private function registrarEnvioInforme(int $idInforme, ?string $estadoAnterior, int $idUsuario): void
    {
        $db = $this->informeModel->getConnection();
        $db->prepare(
            "UPDATE informes SET fecha_envio = COALESCE(fecha_envio, NOW()) WHERE id_informe = ?"
        )->execute([$idInforme]);

        try {
            $versionModel = new InformeVersionModel($db);
            $versionModel->registrarHistorialEstado(
                $idInforme,
                $estadoAnterior,
                'Enviado',
                $idUsuario,
                'Informe enviado a revisión.'
            );
        } catch (\Throwable $e) {
            // La trazabilidad no debe impedir el envío del informe.
        }

        // Solo los informes semanales generan aviso a los revisores. Los diarios
        // se revisan dentro del semanal y notificarlos saturaría a los revisores.
        try {
            $this->notificarEnvioSemanal($idInforme, $idUsuario);
        } catch (\Throwable $e) {
            // La notificación es complementaria: nunca bloquea el envío.
        }
    }

    /**
     * Avisa al Gerente General y al Residente de Obra del proyecto que un
     * informe semanal quedó pendiente de revisión.
     */
    private function notificarEnvioSemanal(int $idInforme, int $idUsuario): void
    {
        $db = $this->informeModel->getConnection();
        $stmt = $db->prepare(
            "SELECT i.id_informe, i.id_usuario, i.tipo_informe, i.id_proyecto,
                    i.fecha_informe, i.titulo_informe, p.nombre_proyecto
             FROM informes i
             LEFT JOIN proyectos p ON p.id_proyecto = i.id_proyecto
             WHERE i.id_informe = ?
             LIMIT 1"
        );
        $stmt->execute([$idInforme]);
        $informe = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$informe || (string) ($informe['tipo_informe'] ?? '') !== 'Semanal') {
            return;
        }

        $modelo = new NotificacionModel($db);
        $destinatarios = $modelo->destinatariosInforme(
            (int) $informe['id_proyecto'],
            [(int) $idUsuario]
        );

        if (empty($destinatarios)) {
            return;
        }

        $domingo = (string) $informe['fecha_informe'];
        $lunes = date('Y-m-d', strtotime('monday this week', strtotime($domingo)));
        $rango = date('d/m/Y', strtotime($lunes)) . ' al ' . date('d/m/Y', strtotime($domingo));
        $proyecto = trim((string) ($informe['nombre_proyecto'] ?? ''));
        $titulo = trim((string) ($informe['titulo_informe'] ?? ''));

        $mensaje = 'Envió el informe semanal de la semana del ' . $rango . '.';
        if ($proyecto !== '') {
            $mensaje .= ' Proyecto: ' . $proyecto . '.';
        }
        if ($titulo !== '') {
            $mensaje .= ' Título: ' . $titulo . '.';
        }
        $mensaje .= ' Requiere revisión.';

        $modelo->crearParaDestinatarios($destinatarios, [
            'id_origen' => $idUsuario,
            'id_informe' => $idInforme,
            'id_proyecto' => (int) $informe['id_proyecto'],
            'tipo' => 'informe_enviado',
            'categoria' => 'Informe',
            'asunto' => 'Informe semanal pendiente de revisión',
            'mensaje' => $mensaje,
            'enlace' => 'index.php?uri=informes/validarInforme&id=' . $idInforme,
        ]);
    }

    public function gestionarInformeSemanal($usuario_id, $fecha_target = null, $ventana_target = null, ?int $idProyecto = null)
    {
        $contextoProyecto = $this->resolverProyectoAsignado((int) $usuario_id, $idProyecto);
        if (!$contextoProyecto['proyecto']) {
            return ['error_proyecto' => $contextoProyecto['mensaje']];
        }
        $proyecto = $contextoProyecto['proyecto'];
        $idProyecto = (int) $proyecto['id_proyecto'];

        $hoy = date('Y-m-d');
        $lunesActual = date('Y-m-d', strtotime('monday this week', strtotime($hoy)));

        // Semana activa: nunca posterior a la semana actual.
        $fecha_uso = $fecha_target ?: $hoy;
        $lunes = date('Y-m-d', strtotime('monday this week', strtotime($fecha_uso)));
        if ($lunes > $lunesActual) {
            $lunes = $lunesActual;
        }

        // Inicio de la actividad: primera semana con informes del usuario.
        $primeraActividad = $this->informeModel->obtenerPrimeraActividad($usuario_id, $idProyecto);
        $primerLunes = $primeraActividad
            ? date('Y-m-d', strtotime('monday this week', strtotime($primeraActividad)))
            : $lunesActual;
        if ($primerLunes > $lunesActual) {
            $primerLunes = $lunesActual;
        }
        if ($lunes < $primerLunes) {
            $lunes = $primerLunes;
        }

        $domingo = date('Y-m-d', strtotime('sunday this week', strtotime($lunes)));

        // 1. Buscar informe semanal existente usando el nuevo método del modelo
        $informe = $this->informeModel->obtenerSemanalPorRango($usuario_id, $lunes, $domingo, $idProyecto);

        // 2. Obtener actividades e informes DIARIOS de la semana activa
        $actividades = $this->informeModel->obtenerActividadesSemanales($usuario_id, $lunes, $domingo, $idProyecto);
        $informesDiarios = $this->informeModel->obtenerInformesDiariosSemana($usuario_id, $lunes, $domingo, $idProyecto);

        $textos = null;
        $objetivos = [];
        if ($informe) {
            $textos = $this->informeModel->obtenerTextosSemanal($informe['id_informe']);
            if ($textos) {
                $objetivos = $this->informeModel->obtenerObjetivosSemanal($textos['id_texto']);
            }
        }

        $secciones = $this->seccionesSemanal($textos ?: [], $objetivos);
        $incluir = [
            'objetivos_especificos' => !empty($textos['incluir_objetivos_especificos']),
            'conclusiones' => !empty($textos['incluir_conclusiones']),
            'recomendaciones' => !empty($textos['incluir_recomendaciones']),
            'lecciones_aprendidas' => !empty($textos['incluir_lecciones_aprendidas']),
        ];

        $revision = $this->obtenerDatosRevision($informe['id_informe'] ?? null);

        // Navegador de semanas: se agrupan de 4 en 4 las semanas que tienen
        // actividad (informe semanal o algún informe diario). Las semanas sin
        // actividad no se listan, así que cada bloque muestra 4 semanas con
        // informes en lugar de 1 o 2.
        $semanasActividad = $this->informeModel->obtenerSemanasConActividad(
            $usuario_id,
            $primerLunes,
            $hoy,
            $idProyecto
        );
        $paginas = $semanasActividad ? array_chunk($semanasActividad, 4) : [];

        // Página visible: por el ancla recibida (ventana) o por la semana abierta.
        $indicePagina = null;
        if (!empty($ventana_target)) {
            $ancla = date('Y-m-d', strtotime('monday this week', strtotime($ventana_target)));
            foreach ($paginas as $i => $pagina) {
                if ($pagina[0] === $ancla) {
                    $indicePagina = $i;
                    break;
                }
            }
        }
        if ($indicePagina === null && $paginas) {
            foreach ($paginas as $i => $pagina) {
                if (end($pagina) <= $lunes) {
                    $indicePagina = $i;
                    break;
                }
            }
            if ($indicePagina === null) {
                $indicePagina = count($paginas) - 1;
            }
        }

        $semanasPagina = $indicePagina !== null ? $paginas[$indicePagina] : [];
        // La semana abierta se suma al bloque si aún hay espacio; así el bloque
        // conserva como máximo 4 semanas.
        if (!in_array($lunes, $semanasPagina, true) && count($semanasPagina) < 4) {
            $semanasPagina[] = $lunes;
            rsort($semanasPagina);
        }
        $semanasPagina = array_reverse($semanasPagina); // orden cronológico

        $ventana = $indicePagina !== null ? $paginas[$indicePagina][0] : $lunes;

        $semanas = [];
        foreach ($semanasPagina as $iniSemana) {
            $finSemana = date('Y-m-d', strtotime('+6 days', strtotime($iniSemana)));
            $informeSemana = $this->informeModel->obtenerSemanalPorRango(
                $usuario_id,
                $iniSemana,
                $finSemana,
                $idProyecto
            );
            $diariosSemana = $this->informeModel->contarInformesDiariosSemana(
                $usuario_id,
                $iniSemana,
                $finSemana,
                $idProyecto
            );
            $esActual = $iniSemana === $lunes;

            if ($informeSemana) {
                $estadoSemana = (string) $informeSemana['estado_informe'];
                $claseSemana = 'con-informe';
            } elseif ($diariosSemana > 0) {
                $estadoSemana = 'Sin informe semanal';
                $claseSemana = 'por-generar';
            } else {
                $estadoSemana = 'Sin actividad';
                $claseSemana = 'sin-actividad';
            }

            $semanas[] = [
                'inicio' => $iniSemana,
                'fin' => $finSemana,
                'numero' => (int) date('W', strtotime($iniSemana)),
                'rango' => date('d/m', strtotime($iniSemana)) . ' - ' . date('d/m', strtotime($finSemana)),
                'id_informe' => $informeSemana ? (int) $informeSemana['id_informe'] : 0,
                'estado' => $estadoSemana,
                'clase' => $claseSemana,
                'actual' => $esActual,
                'diarios' => $diariosSemana,
            ];
        }

        // Enlaces para desplazar el bloque de 4 semanas con actividad.
        $ventanaAnterior = null;
        $fechaAnterior = null;
        if ($indicePagina !== null && isset($paginas[$indicePagina + 1])) {
            $ventanaAnterior = $paginas[$indicePagina + 1][0];
            $fechaAnterior = $ventanaAnterior;
        }
        $ventanaSiguiente = null;
        $fechaSiguiente = null;
        if ($indicePagina !== null && $indicePagina > 0) {
            $ventanaSiguiente = $paginas[$indicePagina - 1][0];
            $fechaSiguiente = $ventanaSiguiente;
        }

        // Título sugerido: INFORME SEMANAL XX - SUPERVISIÓN DE PROYECTO XX.
        $nombreProyecto = (string) ($proyecto['nombre_proyecto'] ?? '');
        $codigoProyecto = $idProyecto ? str_pad((string) $idProyecto, 2, '0', STR_PAD_LEFT) : 'XX';
        $numeroSemana = str_pad(date('W', strtotime($lunes)), 2, '0', STR_PAD_LEFT);
        $tituloSugerido = 'INFORME SEMANAL ' . $numeroSemana . ' - SUPERVISIÓN DE PROYECTO ' . $codigoProyecto;

        $tieneDiarios = count($informesDiarios) > 0;
        $rangoProyecto = $this->proyectoModel->validarRangoSemanal($idProyecto, $lunes, $domingo);
        $fechaInformeSemanal = $informe ? (string) $informe['fecha_informe'] : $domingo;
        $edicionBloqueada = $informe && $this->superaLimiteEdicion($fechaInformeSemanal);

        return [
            'informe' => $informe,
            'id_proyecto' => $idProyecto,
            'nombre_proyecto' => $nombreProyecto,
            'actividades' => $actividades,
            'informes_diarios' => $informesDiarios,
            'textos' => $textos,
            'objetivos' => $objetivos,
            'secciones' => $secciones,
            'incluir' => $incluir,
            'titulo' => (string) ($informe['titulo_informe'] ?? ''),
            'titulo_sugerido' => $tituloSugerido,
            'proyecto' => ['id' => (int) $idProyecto, 'nombre' => $nombreProyecto, 'codigo' => $codigoProyecto],
            'numero_semana' => (int) $numeroSemana,
            'semanas' => $semanas,
            'ventana' => $ventana,
            'semanas_anterior' => $ventanaAnterior,
            'semanas_siguiente' => $ventanaSiguiente,
            'fecha_anterior' => $fechaAnterior,
            'fecha_siguiente' => $fechaSiguiente,
            'tiene_diarios' => $tieneDiarios,
            'puede_crear' => !$informe && $tieneDiarios && $rangoProyecto['valido']
                && !$this->superaLimiteEdicion($domingo),
            'error_generacion' => !$rangoProyecto['valido'] ? $rangoProyecto['mensaje']
                : ($this->superaLimiteEdicion($domingo)
                    ? 'Solo se permite crear o guardar informes semanales de los últimos 30 días.'
                    : ''),
            'sin_actividad' => !$informe && !$tieneDiarios,
            'contenido_html' => $this->componerContenidoSemanal($secciones, $incluir),
            'version_actual' => (int) ($informe['version_actual'] ?? 1),
            'versiones' => $informe ? $this->obtenerVersionesInforme((int) $informe['id_informe']) : [],
            'es_editable' => $informe
                ? (in_array($informe['estado_informe'], ['Borrador', 'En Correccion', 'Observado'], true)
                    && !$edicionBloqueada)
                : false,
            'edicion_bloqueada' => (bool) $edicionBloqueada,
            'observaciones' => $revision['observaciones'],
            'obs_resumen' => $revision['resumen'],
            'historial_estados' => $revision['historial_estados'],
            'rango' => ['inicio' => $lunes, 'fin' => $domingo]
        ];
    }

    /**
     * Construye el valor editable de cada sección del informe semanal.
     * Si el valor histórico es texto plano se convierte a HTML; si ya es HTML
     * (guardado con el editor) se conserva tal cual.
     *
     * @param array<string, mixed> $textos
     * @param array<int, array<string, mixed>> $objetivos
     * @return array<string, string>
     */
    private function seccionesSemanal(array $textos, array $objetivos): array
    {
        $generales = array_values(array_filter($objetivos, static fn($o) => ($o['tipo_objetivo'] ?? '') === 'General'));
        $especificos = array_values(array_filter($objetivos, static fn($o) => ($o['tipo_objetivo'] ?? '') === 'Especifico'));

        return [
            'introduccion' => $this->valorSeccionHtml($textos['introduccion'] ?? ''),
            'objetivos_generales' => $this->valorObjetivosHtml($textos['objetivos_generales'] ?? '', $generales),
            'objetivos_especificos' => $this->valorObjetivosHtml($textos['objetivos_especificos'] ?? '', $especificos),
            'conclusiones' => $this->valorSeccionHtml($textos['conclusiones'] ?? ''),
            'recomendaciones' => $this->valorSeccionHtml($textos['recomendaciones'] ?? ''),
            'lecciones_aprendidas' => $this->valorSeccionHtml($textos['lecciones_aprendidas'] ?? ''),
        ];
    }

    private function pareceHtml(string $valor): bool
    {
        return (bool) preg_match('/<(p|br|div|span|h[1-6]|ul|ol|li|strong|em|b|i|u|table|figure|img|blockquote)\b/i', $valor);
    }

    private function valorSeccionHtml($valor): string
    {
        $valor = trim((string) $valor);
        if ($valor === '') {
            return '';
        }

        if ($this->pareceHtml($valor)) {
            return $valor;
        }

        return nl2br(htmlspecialchars($valor, ENT_QUOTES, 'UTF-8'));
    }

    /**
     * @param array<int, array<string, mixed>> $objetivos
     */
    private function valorObjetivosHtml($resumen, array $objetivos): string
    {
        $resumen = trim((string) $resumen);

        // Si el resumen ya es HTML guardado por el editor, contiene también la lista.
        if ($resumen !== '' && $this->pareceHtml($resumen)) {
            return $resumen;
        }

        $partes = [];
        if ($resumen !== '') {
            $partes[] = '<p>' . nl2br(htmlspecialchars($resumen, ENT_QUOTES, 'UTF-8')) . '</p>';
        }

        if (!empty($objetivos)) {
            $items = [];
            foreach ($objetivos as $objetivo) {
                $items[] = '<li>' . htmlspecialchars((string) ($objetivo['descripcion_objetivo'] ?? ''), ENT_QUOTES, 'UTF-8') . '</li>';
            }
            $partes[] = '<ul>' . implode('', $items) . '</ul>';
        }

        return implode("\n", $partes);
    }

    /**
     * Compone el documento HTML que se guarda para versiones e impresión.
     * La introducción y los objetivos generales siempre forman parte.
     *
     * @param array<string, string> $secciones
     * @param array<string, bool> $incluir
     */
    private function componerContenidoSemanal(array $secciones, array $incluir): string
    {
        $documento = [];
        $documento[] = '<h2>Introducción</h2>' . ($secciones['introduccion'] !== '' ? $secciones['introduccion'] : '<p><br></p>');
        $documento[] = '<h2>Objetivos generales</h2>' . ($secciones['objetivos_generales'] !== '' ? $secciones['objetivos_generales'] : '<p><br></p>');

        // Objetivos específicos solo se conserva en informes anteriores a la
        // implementación del nuevo orden de secciones.
        if (!empty($incluir['objetivos_especificos'])) {
            $contenido = $secciones['objetivos_especificos'] ?? '';
            if ($contenido !== '') {
                $documento[] = '<h2>Objetivos específicos</h2>' . $contenido;
            }
        }

        // Conclusiones pasa a ser una sección fija del informe semanal.
        $documento[] = '<h2>Conclusiones</h2>' . (($secciones['conclusiones'] ?? '') !== '' ? $secciones['conclusiones'] : '<p><br></p>');

        $opcionales = [
            'recomendaciones' => 'Recomendaciones',
            'lecciones_aprendidas' => 'Lecciones aprendidas',
        ];

        foreach ($opcionales as $clave => $titulo) {
            if (empty($incluir[$clave])) {
                continue;
            }
            $contenido = $secciones[$clave] ?? '';
            $documento[] = '<h2>' . $titulo . '</h2>' . ($contenido !== '' ? $contenido : '<p><br></p>');
        }

        return implode("\n", $documento);
    }

    public function guardarSemanal($post)
    {
        $usuario_id = (int) ($_SESSION['user']['id_usuario'] ?? 0);
        $id_informe = !empty($post['id_informe']) ? (int) $post['id_informe'] : null;
        $accion = $post['accion'] ?? '';
        $esGuardarVersion = ($accion === 'guardar_version');
        $estado = $post['estado'] ?? 'Borrador'; // 'Borrador' o 'Enviado'
        $fecha_uso = !empty($post['fecha_target']) ? $post['fecha_target'] : date('Y-m-d');
        $idProyecto = (int) ($post['id_proyecto'] ?? 0);

        $contextoProyecto = $this->resolverProyectoAsignado($usuario_id, $idProyecto);
        if (!$contextoProyecto['proyecto']) {
            $this->redirigirSemanalConError($fecha_uso, $idProyecto, $contextoProyecto['mensaje']);
        }
        $idProyecto = (int) $contextoProyecto['proyecto']['id_proyecto'];
        if (!\app_puede_redactar_informe_en_proyecto(
            $idProyecto,
            (string) ($_SESSION['user_role'] ?? '')
        )) {
            $this->redirigirSemanalConError(
                $fecha_uso,
                $idProyecto,
                'Gerencia y administración solo pueden redactar informes en la sede central.'
            );
        }

        $fechaValida = \DateTime::createFromFormat('Y-m-d', (string) $fecha_uso);
        if (!$fechaValida || $fechaValida->format('Y-m-d') !== $fecha_uso || $fecha_uso > date('Y-m-d')) {
            $this->redirigirSemanalConError($fecha_uso, $idProyecto, 'La fecha de la semana no es válida.');
        }

        $lunesSemana = date('Y-m-d', strtotime('monday this week', strtotime($fecha_uso)));
        $domingoSemana = date('Y-m-d', strtotime('sunday this week', strtotime($fecha_uso)));
        $rangoProyecto = $this->proyectoModel->validarRangoSemanal($idProyecto, $lunesSemana, $domingoSemana);
        if (!$rangoProyecto['valido']) {
            $this->redirigirSemanalConError($lunesSemana, $idProyecto, $rangoProyecto['mensaje']);
        }

        if (!$id_informe) {
            $coincidente = $this->informeModel->obtenerSemanalPorRango(
                $usuario_id,
                $lunesSemana,
                $domingoSemana,
                $idProyecto
            );
            if ($coincidente) {
                $id_informe = (int) $coincidente['id_informe'];
            }
        }

        if ($id_informe) {
            $stmtPropietario = $this->informeModel->getConnection()->prepare(
                "SELECT id_usuario, id_proyecto, tipo_informe, fecha_informe, semana_inicio, estado_informe
                 FROM informes WHERE id_informe = ? LIMIT 1"
            );
            $stmtPropietario->execute([$id_informe]);
            $informeExistente = $stmtPropietario->fetch(PDO::FETCH_ASSOC);
            if (!$informeExistente
                || (int) $informeExistente['id_usuario'] !== $usuario_id
                || (int) $informeExistente['id_proyecto'] !== $idProyecto
                || $informeExistente['tipo_informe'] !== 'Semanal') {
                $this->redirigirSemanalConError($lunesSemana, $idProyecto, 'El informe semanal no corresponde a este usuario, proyecto o semana.');
            }

            $semanaExistente = (string) ($informeExistente['semana_inicio'] ?? '');
            if ($semanaExistente === '') {
                $semanaExistente = date(
                    'Y-m-d',
                    strtotime('monday this week', strtotime((string) $informeExistente['fecha_informe']))
                );
            }
            if ($semanaExistente !== $lunesSemana) {
                $this->redirigirSemanalConError($lunesSemana, $idProyecto, 'El informe semanal no corresponde a la semana seleccionada.');
            }
            if ($informeExistente['estado_informe'] === 'Archivado') {
                $this->redirigirSemanalConError($lunesSemana, $idProyecto, 'El informe está archivado y ya no se puede modificar.');
            }
            if (!in_array($informeExistente['estado_informe'], ['Borrador', 'Observado', 'En Correccion'], true)) {
                $this->redirigirSemanalConError($lunesSemana, $idProyecto, 'El informe no se encuentra en un estado editable.');
            }
            if ($this->superaLimiteEdicion((string) $informeExistente['fecha_informe'])) {
                $this->redirigirSemanalConError($lunesSemana, $idProyecto, 'No se pueden editar ni guardar informes con más de 30 días.');
            }
        } elseif ($this->superaLimiteEdicion($domingoSemana)) {
            $this->redirigirSemanalConError($lunesSemana, $idProyecto, 'No se pueden generar ni guardar informes con más de 30 días.');
        }

        // El título es solo una sugerencia: se guarda únicamente lo que escriba
        // el usuario y puede quedar vacío.
        $titulo_informe = trim((string) ($post['titulo_informe'] ?? ''));

        if ($esGuardarVersion && $id_informe) {
            // Una corrección guardada pasa a En Corrección; otros snapshots conservan su estado.
            $estadoActual = $this->informeModel->obtenerEstadoInforme($id_informe) ?: 'Borrador';
            $estado = in_array($estadoActual, ['Observado', 'En Correccion'], true)
                ? 'En Correccion'
                : $estadoActual;
        }

        $estadoAnterior = $id_informe ? (string) $this->informeModel->obtenerEstadoInforme($id_informe) : null;
        $esCorreccion = in_array($estadoAnterior, ['Observado', 'En Correccion'], true);

        if (!$esGuardarVersion && $estado === 'Borrador' && $esCorreccion) {
            $estado = 'En Correccion';
        }

        $db = $this->informeModel->getConnection();

        // Solo corresponde crear el semanal si la semana tiene informes diarios.
        if (!$id_informe
            && $this->informeModel->contarInformesDiariosSemana(
                $usuario_id,
                $lunesSemana,
                $domingoSemana,
                $idProyecto
            ) === 0) {
            $this->redirigirSemanalConError(
                $lunesSemana,
                $idProyecto,
                'No hay informes diarios de este proyecto en la semana; no corresponde generar el informe semanal.'
            );
        }

        $db->beginTransaction();

        try {
            $fecha_informe = date('Y-m-d', strtotime('sunday this week', strtotime($fecha_uso)));

            if (!$id_informe) {
                // Verificar si ya existe un informe para esta semana para evitar duplicados
                $lunes = $lunesSemana;
                $domingo = $domingoSemana;
                
                $existing = $this->informeModel->obtenerSemanalPorRango(
                    $usuario_id,
                    $lunes,
                    $domingo,
                    $idProyecto
                );

                if ($existing) {
                    if (!in_array($existing['estado_informe'], ['Borrador', 'Observado', 'En Correccion'], true)) {
                        $this->redirigirSemanalConError($lunesSemana, $idProyecto, 'El informe semanal existente ya no se puede modificar.');
                    }
                    if ($this->superaLimiteEdicion((string) $existing['fecha_informe'])) {
                        $this->redirigirSemanalConError($lunesSemana, $idProyecto, 'No se pueden editar ni guardar informes con más de 30 días.');
                    }
                    $id_informe = (int) $existing['id_informe'];
                    $db->prepare(
                        "UPDATE informes SET semana_inicio = ? WHERE id_informe = ?"
                    )->execute([$lunes, $id_informe]);
                    if ($esGuardarVersion) {
                        if ($esCorreccion) {
                            $sql = "UPDATE informes SET estado_informe = ?, titulo_informe = ? WHERE id_informe = ?";
                            $db->prepare($sql)->execute([$estado, $titulo_informe, $id_informe]);
                        } else {
                            $sql = "UPDATE informes SET titulo_informe = ? WHERE id_informe = ?";
                            $db->prepare($sql)->execute([$titulo_informe, $id_informe]);
                        }
                    } else {
                        $sql = "UPDATE informes SET estado_informe = ?, titulo_informe = ? WHERE id_informe = ?";
                        $db->prepare($sql)->execute([$estado, $titulo_informe, $id_informe]);
                    }
                } else {
                    $sql = "INSERT INTO informes
                                (id_usuario, id_proyecto, tipo_informe, fecha_informe, semana_inicio,
                                 estado_informe, titulo_informe)
                            VALUES (?, ?, 'Semanal', ?, ?, ?, ?)";
                    $stmt = $db->prepare($sql);
                    $stmt->execute([
                        $usuario_id,
                        $idProyecto,
                        $fecha_informe,
                        $lunes,
                        $estado,
                        $titulo_informe,
                    ]);
                    $id_informe = $db->lastInsertId();
                }
            } else {
                $db->prepare(
                    "UPDATE informes SET semana_inicio = ? WHERE id_informe = ?"
                )->execute([$lunesSemana, $id_informe]);
                if ($esGuardarVersion) {
                    if ($esCorreccion) {
                        $sql = "UPDATE informes SET estado_informe = ?, titulo_informe = ? WHERE id_informe = ?";
                        $db->prepare($sql)->execute([$estado, $titulo_informe, $id_informe]);
                    } else {
                        $sql = "UPDATE informes SET titulo_informe = ? WHERE id_informe = ?";
                        $db->prepare($sql)->execute([$titulo_informe, $id_informe]);
                    }
                } else {
                    $sql = "UPDATE informes SET estado_informe = ?, titulo_informe = ? WHERE id_informe = ?";
                    $db->prepare($sql)->execute([$estado, $titulo_informe, $id_informe]);
                }
            }

            // Editor por secciones del informe semanal.
            $camposEditor = [
                'introduccion' => 'introduccion_html',
                'objetivos_generales' => 'objetivos_generales_html',
                'objetivos_especificos' => 'objetivos_especificos_html',
                'conclusiones' => 'conclusiones_html',
                'recomendaciones' => 'recomendaciones_html',
                'lecciones_aprendidas' => 'lecciones_aprendidas_html',
            ];

            $tieneEditorSecciones = false;
            foreach ($camposEditor as $campo) {
                if (array_key_exists($campo, $post)) {
                    $tieneEditorSecciones = true;
                    break;
                }
            }

            if ($tieneEditorSecciones) {
                $secciones = [];
                foreach ($camposEditor as $clave => $campo) {
                    $secciones[$clave] = HtmlSanitizer::limpiar((string) ($post[$campo] ?? ''));
                }

                $incluir = [
                    'objetivos_especificos' => !empty($post['incluir_objetivos_especificos']),
                    'conclusiones' => true,
                    'recomendaciones' => !empty($post['incluir_recomendaciones']),
                    'lecciones_aprendidas' => !empty($post['incluir_lecciones_aprendidas']),
                ];

                $this->informeModel->guardarSeccionesSemanal($id_informe, $secciones, $incluir);
                $this->informeModel->actualizarContenidoHtml(
                    $id_informe,
                    $this->componerContenidoSemanal($secciones, $incluir)
                );
            } else {
                // Compatibilidad con formularios antiguos de documento único.
                if (array_key_exists('contenido_html', $post)) {
                    $html = HtmlSanitizer::limpiar((string) $post['contenido_html']);
                    $this->informeModel->actualizarContenidoHtml($id_informe, $html);
                }

                $tieneCamposTexto = array_key_exists('introduccion', $post)
                    || array_key_exists('conclusiones', $post)
                    || array_key_exists('recomendaciones', $post)
                    || array_key_exists('lecciones_aprendidas', $post)
                    || array_key_exists('objetivos_generales_resumen', $post)
                    || array_key_exists('objetivos_especificos_resumen', $post);

                if ($tieneCamposTexto) {
                    // Gestionar Textos usando el nuevo método aislado
                    $id_texto = $this->informeModel->gestionarTextosSemanal($id_informe, $post);

                    // Gestionar Objetivos
                    $objetivos = [];
                    if (isset($post['obj_gen_puntos'])) {
                        foreach ($post['obj_gen_puntos'] as $p) {
                            if (trim($p) !== '') $objetivos[] = ['tipo' => 'General', 'desc' => $p];
                        }
                    }
                    if (isset($post['obj_esp_puntos'])) {
                        foreach ($post['obj_esp_puntos'] as $p) {
                            if (trim($p) !== '') $objetivos[] = ['tipo' => 'Especifico', 'desc' => $p];
                        }
                    }
                    $this->informeModel->gestionarObjetivosSemanal($id_texto, $objetivos);
                }
            }

            if (!$esGuardarVersion && ($estado === 'Enviado' || $esCorreccion)) {
                $this->guardarVersionManual(
                    (int) $id_informe,
                    (int) $usuario_id,
                    $esCorreccion
                        ? ($estado === 'Enviado' ? 'Corrección enviada.' : 'Borrador de corrección guardado.')
                        : 'Informe enviado.',
                    $esCorreccion ? 'Correccion' : 'Manual'
                );
            }

            $db->commit();

            $fecha_redir = !empty($post['fecha_target']) ? $post['fecha_target'] : $fecha_informe;
            $ventana_redir = !empty($post['ventana']) ? '&ventana=' . urlencode((string) $post['ventana']) : '';
            $proyecto_redir = '&proyecto=' . $idProyecto;

            if ($estado === 'Enviado' && $estadoAnterior !== 'Enviado') {
                $this->registrarEnvioInforme((int) $id_informe, $estadoAnterior, (int) $usuario_id);
            }

            if ($esGuardarVersion) {
                try {
                    $version = $this->guardarVersionManual(
                        (int) $id_informe,
                        (int) $usuario_id,
                        $post['comentario_version'] ?? null,
                        $esCorreccion ? 'Correccion' : 'Manual'
                    );
                    header("Location: " . BASE_PATH . "index.php?uri=informes/informeSemanal&fecha=" . urlencode($fecha_redir) . "&version_ok=" . $version['numero'] . $ventana_redir . $proyecto_redir);
                } catch (\Throwable $e) {
                    header("Location: " . BASE_PATH . "index.php?uri=informes/informeSemanal&fecha=" . urlencode($fecha_redir) . "&error=" . urlencode($e->getMessage()) . $ventana_redir . $proyecto_redir);
                }
                exit;
            }

            // Mantener la ventana de la semana editada (Borrador o Enviado)
            $success = ($estado === 'Enviado') ? 'sent' : 'saved';
            header("Location: " . BASE_PATH . "index.php?uri=informes/informeSemanal&fecha=" . urlencode($fecha_redir) . "&success=" . $success . $ventana_redir . $proyecto_redir);
            exit;

        } catch (\Exception $e) {
            if ($db->inTransaction()) $db->rollBack();
            $fecha_redir = !empty($post['fecha_target']) ? $post['fecha_target'] : date('Y-m-d');
            $ventana_redir = !empty($post['ventana']) ? '&ventana=' . urlencode((string) $post['ventana']) : '';
            header("Location: " . BASE_PATH . "index.php?uri=informes/informeSemanal&fecha=" . urlencode($fecha_redir) . "&error=" . urlencode($e->getMessage()) . $ventana_redir . '&proyecto=' . $idProyecto);
            exit;
        }
    }

    private function redirigirDiarioConError(string $fecha, int $idProyecto, string $mensaje): void
    {
        header(
            'Location: ' . BASE_PATH . 'index.php?uri=informes/informeDiario'
            . '&fecha=' . urlencode($fecha)
            . '&error=' . urlencode($mensaje)
            . ($idProyecto > 0 ? '&proyecto=' . $idProyecto : '')
        );
        exit;
    }

    private function redirigirSemanalConError(string $fecha, int $idProyecto, string $mensaje): void
    {
        header(
            'Location: ' . BASE_PATH . 'index.php?uri=informes/informeSemanal'
            . '&fecha=' . urlencode($fecha)
            . '&error=' . urlencode($mensaje)
            . '&proyecto=' . $idProyecto
        );
        exit;
    }

    // --- GENERACIÓN DE INFORMES SIN ASISTENCIA (P7) ---

    /** Días hacia atrás permitidos para generar un informe sin asistencia. */
    public const DIAS_GENERACION_SIN_ASISTENCIA = 30;

    /**
     * Genera el informe diario de una fecha sin asistencia.
     * Valida fecha, rango, proyecto, motivo, duplicados y auditoría.
     */
    public function generarSinAsistencia()
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            header('Location: ' . BASE_PATH . 'index.php?uri=informes/informeDiario');
            exit;
        }

        $idSesion = (int) ($_SESSION['user']['id_usuario'] ?? 0);
        $rol = strtolower((string) ($_SESSION['user_role'] ?? ''));
        $idUsuario = (int) ($_POST['id_usuario'] ?? $idSesion);

        $fecha = trim((string) ($_POST['fecha'] ?? ''));
        $fechaRedir = $fecha !== '' ? $fecha : date('Y-m-d');

        try {
            if ($idUsuario <= 0) {
                throw new \RuntimeException('No se identificó al usuario del informe.');
            }

            if ($idUsuario !== $idSesion && !in_array($rol, ['admin', 'gerente_general'], true)) {
                throw new \RuntimeException('Solo un administrador o el gerente general pueden generar informes de otro usuario.');
            }

            $fechaObj = \DateTime::createFromFormat('Y-m-d', $fecha);
            if (!$fechaObj || $fechaObj->format('Y-m-d') !== $fecha) {
                throw new \RuntimeException('La fecha indicada no es válida.');
            }

            $hoy = date('Y-m-d');
            if ($fecha > $hoy) {
                throw new \RuntimeException('No se pueden generar informes con fechas futuras.');
            }

            $limite = date('Y-m-d', strtotime('-' . self::DIAS_GENERACION_SIN_ASISTENCIA . ' days'));
            if ($fecha < $limite) {
                throw new \RuntimeException(
                    'Solo se permite generar informes de los últimos ' .
                    self::DIAS_GENERACION_SIN_ASISTENCIA . ' días.'
                );
            }

            $idProyecto = (int) ($_POST['id_proyecto'] ?? 0);
            if ($idProyecto <= 0) {
                throw new \RuntimeException('Seleccione el proyecto u obra del informe.');
            }
            if (!\app_puede_redactar_informe_en_proyecto($idProyecto, $rol)) {
                throw new \RuntimeException('Gerencia y administración solo pueden redactar informes en la sede central.');
            }

            $motivo = trim((string) ($_POST['motivo'] ?? ''));
            if ($motivo === '') {
                throw new \RuntimeException('Indique el motivo o sustento de la generación.');
            }
            if (mb_strlen($motivo) < 10) {
                throw new \RuntimeException('El motivo debe tener al menos 10 caracteres.');
            }

            if (!$this->informeModel->existeUsuario($idUsuario)) {
                throw new \RuntimeException('El usuario indicado no existe.');
            }

            if (!$this->proyectoModel->usuarioAsignado($idUsuario, $idProyecto)) {
                throw new \RuntimeException('El usuario no está asignado al proyecto seleccionado.');
            }

            $rangoProyecto = $this->proyectoModel->validarFechaInforme($idProyecto, $fecha);
            if (!$rangoProyecto['valido']) {
                throw new \RuntimeException($rangoProyecto['mensaje']);
            }

            if ($this->informeModel->obtenerAsistenciaPorFecha($idUsuario, $fecha, $idProyecto) !== null) {
                throw new \RuntimeException(
                    'Ese día ya tiene asistencia registrada. Abra el informe desde el flujo normal.'
                );
            }

            if ($this->informeModel->obtenerInformeDiarioId($idUsuario, $fecha, $idProyecto) !== null) {
                throw new \RuntimeException('Ya existe un informe diario para esa fecha.');
            }

            $db = $this->informeModel->getConnection();
            $db->beginTransaction();
            try {
                $idInforme = $this->informeModel->crearInformeSinAsistencia(
                    $idUsuario,
                    $idProyecto,
                    $fecha,
                    $motivo,
                    $idSesion
                );

                (new InformeVersionModel($db))->registrarHistorialEstado(
                    $idInforme,
                    null,
                    'Borrador',
                    $idSesion,
                    'Informe generado sin asistencia. Motivo: ' . $motivo
                );

                $db->commit();
            } catch (\Throwable $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                throw $e;
            }

            $this->redirigirGeneracion(
                'Informe generado sin asistencia. Complete el contenido del día.',
                $fecha,
                false,
                $idProyecto
            );
        } catch (\Throwable $e) {
            $this->redirigirGeneracion(
                $e->getMessage(),
                $fechaRedir,
                true,
                (int) ($_POST['id_proyecto'] ?? 0)
            );
        }
    }

    private function redirigirGeneracion(
        string $mensaje,
        string $fecha,
        bool $error = false,
        int $idProyecto = 0
    ): void
    {
        $parametro = $error ? 'generacion_error' : 'generacion_ok';

        header(
            'Location: ' . BASE_PATH . 'index.php?uri=informes/informeDiario'
            . '&fecha=' . urlencode($fecha) . '&' . $parametro . '=' . urlencode($mensaje)
            . ($idProyecto > 0 ? '&proyecto=' . $idProyecto : '')
        );
        exit;
    }

    /**
     * Genera el informe diario de una fecha que ya tiene asistencia, cuando el
     * colaborador decide crearlo (por ejemplo, sábado o domingo).
     */
    public function generarDesdeAsistencia(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            header('Location: ' . BASE_PATH . 'index.php?uri=informes/informeDiario');
            exit;
        }

        $idSesion = (int) ($_SESSION['user']['id_usuario'] ?? 0);
        $rol = strtolower((string) ($_SESSION['user_role'] ?? ''));
        $idUsuario = (int) ($_POST['id_usuario'] ?? $idSesion);

        $fecha = trim((string) ($_POST['fecha'] ?? ''));
        $fechaRedir = $fecha !== '' ? $fecha : date('Y-m-d');

        try {
            if ($idUsuario <= 0) {
                throw new \RuntimeException('No se identificó al usuario del informe.');
            }

            if ($idUsuario !== $idSesion && !in_array($rol, ['admin', 'gerente_general'], true)) {
                throw new \RuntimeException('Solo un administrador o el gerente general pueden generar informes de otro usuario.');
            }

            $fechaObj = \DateTime::createFromFormat('Y-m-d', $fecha);
            if (!$fechaObj || $fechaObj->format('Y-m-d') !== $fecha) {
                throw new \RuntimeException('La fecha indicada no es válida.');
            }

            if ($fecha > date('Y-m-d')) {
                throw new \RuntimeException('No se pueden generar informes con fechas futuras.');
            }

            $limite = date('Y-m-d', strtotime('-' . self::DIAS_GENERACION_SIN_ASISTENCIA . ' days'));
            if ($fecha < $limite) {
                throw new \RuntimeException(
                    'Solo se permite generar informes de los últimos ' .
                    self::DIAS_GENERACION_SIN_ASISTENCIA . ' días.'
                );
            }

            $idProyectoSeleccionado = (int) ($_POST['id_proyecto'] ?? 0);
            $asistencia = $this->informeModel->obtenerDatosAsistenciaPorFecha(
                $idUsuario,
                $fecha,
                $idProyectoSeleccionado > 0 ? $idProyectoSeleccionado : null
            );
            if (!$asistencia) {
                throw new \RuntimeException(
                    'No hay asistencia registrada para esa fecha. Use la generación sin asistencia.'
                );
            }

            $idProyecto = (int) $asistencia['id_proyecto'];
            if (!\app_puede_redactar_informe_en_proyecto($idProyecto, $rol)) {
                throw new \RuntimeException('Gerencia y administración solo pueden redactar informes en la sede central.');
            }
            if (!$this->proyectoModel->usuarioAsignado($idUsuario, $idProyecto)) {
                throw new \RuntimeException('El usuario ya no está asignado al proyecto de la asistencia.');
            }

            $rangoProyecto = $this->proyectoModel->validarFechaInforme($idProyecto, $fecha);
            if (!$rangoProyecto['valido']) {
                throw new \RuntimeException($rangoProyecto['mensaje']);
            }

            if ($this->informeModel->obtenerInformeDiarioId($idUsuario, $fecha, $idProyecto) !== null) {
                throw new \RuntimeException('Ya existe un informe diario para esa fecha.');
            }

            $this->informeModel->crearInforme(
                $idUsuario,
                (int) $asistencia['id_asistencia'],
                (int) $asistencia['id_proyecto'],
                $fecha
            );

            $this->redirigirGeneracion(
                'Informe del día generado. Complete el contenido.',
                $fecha,
                false,
                $idProyecto
            );
        } catch (\Throwable $e) {
            $this->redirigirGeneracion(
                $e->getMessage(),
                $fechaRedir,
                true,
                (int) ($_POST['id_proyecto'] ?? 0)
            );
        }
    }

    // --- MÉTODOS DE VALIDACIÓN ---

    public function obtenerValidaciones($roles_usuario, $search = null, $page = 1, $tipo = null, $proyectoSolicitado = 0, $usuarioSolicitado = 0)
    {
        $limit = 20;
        $page = max(1, (int) $page);
        $offset = ($page - 1) * $limit;
        $estados = ['Enviado', 'En Revision', 'Observado', 'En Correccion'];
        $tipo = in_array($tipo, ['Diario', 'Semanal'], true) ? $tipo : null;
        $rol = strtolower((string) $roles_usuario);
        $proyectoSolicitado = max(0, (int) $proyectoSolicitado);
        $usuarioSolicitado = max(0, (int) $usuarioSolicitado);

        $proyectoId = null;
        $proyectoParaUsuario = $proyectoSolicitado;
        $proyectoNoPermitido = false;
        $usuarioNoPermitido = false;
        $usuarioRequiereProyecto = false;
        $sinProyecto = false;
        $alcanceGlobal = in_array($rol, ['admin', 'gerente_general'], true);

        if ($alcanceGlobal) {
            $proyectosActivos = array_map(
                'intval',
                array_column($this->proyectoModel->getActivos(), 'id_proyecto')
            );
            if ($proyectoSolicitado > 0) {
                $proyectoNoPermitido = !in_array($proyectoSolicitado, $proyectosActivos, true);
                $proyectoId = $proyectoNoPermitido ? [] : $proyectoSolicitado;
            } elseif ($usuarioSolicitado > 0) {
                $usuarioRequiereProyecto = true;
            } else {
                $proyectoId = $proyectosActivos;
            }
        } else {
            $stmtProyectos = $this->informeModel->getConnection()->prepare(
                'SELECT DISTINCT id_proyecto
                 FROM asignaciones_proyecto
                 WHERE id_usuario = :id_usuario'
            );
            $stmtProyectos->execute([
                ':id_usuario' => (int) ($_SESSION['user']['id_usuario'] ?? 0),
            ]);
            $proyectosAsignados = array_values(array_unique(array_map('intval', $stmtProyectos->fetchAll(PDO::FETCH_COLUMN))));
            $sinProyecto = empty($proyectosAsignados);

            if ($proyectoSolicitado > 0) {
                $proyectoNoPermitido = !in_array($proyectoSolicitado, $proyectosAsignados, true);
                $proyectoId = $proyectoNoPermitido ? [] : $proyectoSolicitado;
            } else {
                $proyectoId = $proyectosAsignados;
            }
        }

        if ($usuarioSolicitado > 0 && !$proyectoNoPermitido && !$usuarioRequiereProyecto) {
            if ($proyectoParaUsuario <= 0) {
                $usuarioRequiereProyecto = true;
            } else {
                $usuariosProyecto = $this->informeModel->obtenerUsuariosPorProyecto($proyectoParaUsuario);
                $idsUsuariosProyecto = array_map('intval', array_column($usuariosProyecto, 'id_usuario'));
                $usuarioNoPermitido = !in_array($usuarioSolicitado, $idsUsuariosProyecto, true);
            }
        }

        $filtroInvalido = $proyectoNoPermitido || $usuarioNoPermitido || $usuarioRequiereProyecto || $sinProyecto;
        $data = $filtroInvalido
            ? []
            : $this->informeModel->obtenerInformesPorEstado($estados, $proyectoId, $search, $limit, $offset, $tipo, $usuarioSolicitado ?: null);
        $total = $filtroInvalido
            ? 0
            : $this->informeModel->contarInformesPorEstado($estados, $proyectoId, $search, $tipo, $usuarioSolicitado ?: null);

        if (!empty($data)) {
            $revisionModel = new InformeRevisionModel($this->informeModel->getConnection());
            foreach ($data as &$fila) {
                try {
                    $fila['obs_resumen'] = $revisionModel->resumenObservaciones((int) $fila['id_informe']);
                } catch (\Throwable $e) {
                    $fila['obs_resumen'] = ['abiertas' => 0, 'total' => 0];
                }
            }
            unset($fila);
        }

        return [
            'data' => $data,
            'total' => $total,
            'limit' => $limit,
            'page' => $page,
            'proyecto_id' => $proyectoId,
            'proyecto_no_permitido' => $proyectoNoPermitido,
            'usuario_no_permitido' => $usuarioNoPermitido,
            'usuario_requiere_proyecto' => $usuarioRequiereProyecto,
            'sin_proyecto' => $sinProyecto,
        ];
    }

    /**
     * Proyecto actual asignado a un usuario (el más reciente).
     */
    public function proyectoActualDelUsuario($idUsuario)
    {
        return $this->asistenciaModel->obtenerProyectoActual((int) $idUsuario);
    }

    public function procesarValidacion($post)
    {
        if (isset($post['accion'], $post['id_informe'])) {
            $idInforme = (int) $post['id_informe'];
            $idUsuario = (int) ($_SESSION['user']['id_usuario'] ?? 0);
            $mensaje = '';
            $ok = true;

            try {
                $revisionModel = new InformeRevisionModel($this->informeModel->getConnection());
                if ($post['accion'] === 'aprobar') {
                    $revisionModel->aprobar($idInforme, $idUsuario);
                    $mensaje = 'Informe aprobado correctamente.';
                } elseif ($post['accion'] === 'rechazar') {
                    $estadoAnterior = $this->informeModel->obtenerEstadoInforme($idInforme);
                    $this->informeModel->cambiarEstadoInforme($idInforme, 'En Correccion');
                    (new InformeVersionModel($this->informeModel->getConnection()))->registrarHistorialEstado(
                        $idInforme,
                        $estadoAnterior,
                        'En Correccion',
                        $idUsuario,
                        'Informe devuelto para corrección.'
                    );
                    $mensaje = 'Informe marcado En Corrección.';
                }
            } catch (\Throwable $e) {
                $ok = false;
                $mensaje = $e->getMessage();
            }

            header("Location: " . BASE_PATH . "index.php?uri=informes/validarInforme&id=" . $idInforme
                . ($ok ? "&revision_ok=" : "&revision_error=") . urlencode($mensaje));
            exit;
        }
        header("Location: " . BASE_PATH . "index.php?uri=informes/validarInforme");
        exit;
    }

    // --- MÉTODOS DE CORRECCIÓN ---

    public function obtenerDiariosPorCorregir($usuario_id)
    {
        return $this->informeModel->obtenerDiariosFaltantesOCorrecion($usuario_id);
    }

    public function obtenerSemanalesPorCorregir($usuario_id)
    {
        return $this->informeModel->obtenerSemanalesFaltantesOCorrecion($usuario_id);
    }

    public function obtenerCalendarioInformes($usuario_id, $desde, $hasta, ?int $idProyecto = null)
    {
        return $this->informeModel->obtenerDatosCalendario($usuario_id, $desde, $hasta, $idProyecto);
    }

    public function obtenerHistorial($filtros, $page = 1, $maxResultados = 200)
    {
        $limit = 20;
        $offset = ($page - 1) * $limit;

        $data = $this->informeModel->obtenerHistorial($filtros, $limit, $offset);
        $total = $this->informeModel->contarHistorial($filtros);

        if ((int) $maxResultados > 0 && $total > (int) $maxResultados) {
            $total = (int) $maxResultados;
        }

        return [
            'data' => $data,
            'total' => (int)$total,
            'limit' => $limit,
            'page' => $page
        ];
    }
}

