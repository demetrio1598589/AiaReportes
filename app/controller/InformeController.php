<?php
namespace App\Controller;
use App\Models\InformeModel;
use App\Models\InformeVersionModel;
use App\Models\InformeRevisionModel;
use App\Models\AsistenciaModel;
use App\Utils\HtmlSanitizer;
use PDO;

class InformeController
{
    private $informeModel;
    private $asistenciaModel;

    public function __construct()
    {
        date_default_timezone_set('America/Lima');
        $this->informeModel = new InformeModel();
        $this->asistenciaModel = new AsistenciaModel();
    }

    public function gestionarInformeDiario($usuario_id, $fecha_target = null)
    {
        $fecha_uso = $fecha_target ?: date('Y-m-d');
        // Usamos AsistenciaModel (deberíamos tener un metodo que reciba la fecha también, pero para simplificar, usaremos la DB directa)
        $db = $this->informeModel->getConnection();
        $stmtA = $db->prepare("SELECT * FROM asistencias WHERE id_usuario = ? AND fecha = ? LIMIT 1");
        $stmtA->execute([$usuario_id, $fecha_uso]);
        $asistencia = $stmtA->fetch(PDO::FETCH_ASSOC);

        if (!$asistencia && !$fecha_target) {
            // Si es hoy y no marcó, no le dejamos
            if ($fecha_uso === date('Y-m-d')) {
                return ['error' => 'debe_marcar_asistencia'];
            }
        }

        $informe = $this->informeModel->obtenerInformePorFecha($usuario_id, $fecha_uso);

        if (!$informe && $asistencia) {
            $asistencia_id = $asistencia['id_asistencia'];
            $proyecto_id = $this->obtenerProyectoDesdeAsistencia($asistencia_id);

            $this->informeModel->crearInforme($usuario_id, $asistencia_id, $proyecto_id, $fecha_uso);
            $informe = $this->informeModel->obtenerInformePorFecha($usuario_id, $fecha_uso);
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

        $informes_semana = $this->informeModel->obtenerInformesSemana($usuario_id);
        $revision = $this->obtenerDatosRevision($informe['id_informe'] ?? null);

        return [
            'id_informe' => $informe['id_informe'] ?? null,
            'titulo_informe' => $informe['titulo_informe'] ?? '',
            'estado_informe' => $informe['estado_informe'] ?? 'Borrador',
            'contenido_html' => $informe['contenido_html'] ?? '',
            'version_actual' => (int) ($informe['version_actual'] ?? 1),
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
        $sql = "SELECT * FROM informes WHERE id_informe = ? AND id_usuario = ?";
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
            'version_actual' => (int) ($informe['version_actual'] ?? 1),
            'versiones' => $this->obtenerVersionesInforme((int) $informe['id_informe']),
            'fecha_informe' => $informe['fecha_informe'],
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
        $informe_id = $data['informe_id'] ?? null;
        if (!$informe_id)
            return false;

        // ELIMINAR FOTO - AHORA CON ELIMINACIÓN FÍSICA
        if (isset($data['eliminar_foto'])) {
            $this->informeModel->eliminarFoto($data['eliminar_foto']);
            header("Location: " . BASE_PATH . "index.php?uri=informes/informeDiario&fecha=" . urlencode($this->obtenerFechaInforme($informe_id)));
            exit;
        }

        $usuario_id = $_SESSION['user']['id_usuario'] ?? '0';
        $accion = $data['accion'] ?? 'borrador';
        $esGuardarVersion = ($accion === 'guardar_version');

        $estadoActual = $this->informeModel->obtenerEstadoInforme($informe_id);

        if ($accion === 'enviar') {
            $estado = 'Enviado';
        } elseif ($esGuardarVersion) {
            $estado = $estadoActual ?: 'Borrador';
        } elseif (in_array($estadoActual, ['Observado', 'En Correccion'], true)) {
            // La corrección del redactor conserva la etapa de revisión.
            $estado = $estadoActual;
        } else {
            $estado = 'Borrador';
        }

        $datosInforme = ['estado' => $estado];
        if (array_key_exists('titulo', $data)) {
            $datosInforme['titulo'] = $data['titulo'];
        }
        $this->informeModel->actualizarInforme($informe_id, $datosInforme);

        // Contenido del editor WYSIWYG: se guarda sanitizado.
        // El guardado normal no crea versiones.
        if (array_key_exists('contenido_html', $data)) {
            $html = HtmlSanitizer::limpiar((string) $data['contenido_html']);
            $this->informeModel->actualizarContenidoHtml($informe_id, $html);
        }

        $detalles = $data['detalles'] ?? [];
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

        $fecha_informe = $this->obtenerFechaInforme($informe_id);

        if ($accion === 'enviar' && $estadoActual !== 'Enviado') {
            $this->registrarEnvioInforme((int) $informe_id, $estadoActual, (int) $usuario_id);
        }

        if ($esGuardarVersion) {
            try {
                $version = $this->guardarVersionManual(
                    (int) $informe_id,
                    (int) $usuario_id,
                    $data['comentario_version'] ?? null
                );
                header("Location: " . BASE_PATH . "index.php?uri=informes/informeDiario&fecha=" . urlencode($fecha_informe) . "&version_ok=" . $version['numero']);
            } catch (\Throwable $e) {
                header("Location: " . BASE_PATH . "index.php?uri=informes/informeDiario&fecha=" . urlencode($fecha_informe) . "&error=" . urlencode($e->getMessage()));
            }
            exit;
        }

        if ($estado === 'Enviado') {
            header("Location: " . BASE_PATH . "index.php?uri=informes/verInformeDiario&id=" . $informe_id);
        } else {
            // Mantener la ventana del informe editado (día correspondiente), no ir al día actual
            header("Location: " . BASE_PATH . "index.php?uri=informes/informeDiario&fecha=" . urlencode($fecha_informe));
        }
        exit;
    }

    /**
     * Crea una versión manual (snapshot inmutable) del informe actual.
     * No cambia el estado del informe; solo actualiza version_actual y el hash.
     *
     * @return array{id_version:int, numero:int, hash:string}
     */
    public function guardarVersionManual($idInforme, $idAutor, $comentario = null)
    {
        $db = $this->informeModel->getConnection();
        $versionModel = new InformeVersionModel($db);

        $stmt = $db->prepare("SELECT id_informe, estado_informe FROM informes WHERE id_informe = ? LIMIT 1");
        $stmt->execute([$idInforme]);
        $informe = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$informe) {
            throw new \RuntimeException('El informe no existe.');
        }

        $db->beginTransaction();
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
                'Manual',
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

            $db->commit();

            return ['id_version' => $idVersion, 'numero' => $numero, 'hash' => $hash];
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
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
    }

    public function gestionarInformeSemanal($usuario_id, $fecha_target = null)
    {
        $fecha_uso = $fecha_target ?: date('Y-m-d');
        // Para la semana actual o la de $fecha_uso
        $lunes = date('Y-m-d', strtotime('monday this week', strtotime($fecha_uso)));
        $domingo = date('Y-m-d', strtotime('sunday this week', strtotime($fecha_uso)));

        // 1. Buscar informe semanal existente usando el nuevo método del modelo
        $informe = $this->informeModel->obtenerSemanalPorRango($usuario_id, $lunes, $domingo);

        // 2. Obtener actividades DIARIAS usando el nuevo método específico
        $actividades = $this->informeModel->obtenerActividadesSemanales($usuario_id, $lunes, $domingo);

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

        return [
            'informe' => $informe,
            'actividades' => $actividades,
            'textos' => $textos,
            'objetivos' => $objetivos,
            'secciones' => $secciones,
            'incluir' => $incluir,
            'titulo' => (string) ($informe['titulo_informe'] ?? ''),
            'contenido_html' => $this->componerContenidoSemanal($secciones, $incluir),
            'version_actual' => (int) ($informe['version_actual'] ?? 1),
            'versiones' => $informe ? $this->obtenerVersionesInforme((int) $informe['id_informe']) : [],
            'es_editable' => (!$informe || in_array($informe['estado_informe'], ['Borrador', 'En Correccion', 'Observado'], true)),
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

        $opcionales = [
            'objetivos_especificos' => 'Objetivos específicos',
            'conclusiones' => 'Conclusiones',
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
        $usuario_id = $_SESSION['user']['id_usuario'];
        $id_informe = !empty($post['id_informe']) ? $post['id_informe'] : null;
        $accion = $post['accion'] ?? '';
        $esGuardarVersion = ($accion === 'guardar_version');
        $estado = $post['estado'] ?? 'Borrador'; // 'Borrador' o 'Enviado'
        $titulo_informe = !empty($post['titulo_informe']) ? $post['titulo_informe'] : "Informe Semanal";

        if ($esGuardarVersion && $id_informe) {
            // Guardar versión no cambia el estado del informe.
            $estado = $this->informeModel->obtenerEstadoInforme($id_informe) ?: 'Borrador';
        }

        $estadoAnterior = $id_informe ? (string) $this->informeModel->obtenerEstadoInforme($id_informe) : null;

        if (!$esGuardarVersion && $estado === 'Borrador'
            && in_array($estadoAnterior, ['Observado', 'En Correccion'], true)) {
            // Guardar una corrección no devuelve el informe a Borrador.
            $estado = $estadoAnterior;
        }

        $db = $this->informeModel->getConnection();
        $db->beginTransaction();

        try {
            $fecha_uso = !empty($post['fecha_target']) ? $post['fecha_target'] : date('Y-m-d');
            $fecha_informe = date('Y-m-d', strtotime('sunday this week', strtotime($fecha_uso)));

            if (!$id_informe) {
                // Verificar si ya existe un informe para esta semana para evitar duplicados
                $lunes = date('Y-m-d', strtotime('monday this week', strtotime($fecha_uso)));
                $domingo = $fecha_informe;
                
                $checkExisting = $db->prepare("SELECT id_informe FROM informes WHERE id_usuario = ? AND tipo_informe = 'Semanal' AND fecha_informe BETWEEN ? AND ?");
                $checkExisting->execute([$usuario_id, $lunes, $domingo]);
                $existing = $checkExisting->fetch();

                if ($existing) {
                    $id_informe = $existing['id_informe'];
                    if ($esGuardarVersion) {
                        $sql = "UPDATE informes SET titulo_informe = ? WHERE id_informe = ?";
                        $db->prepare($sql)->execute([$titulo_informe, $id_informe]);
                    } else {
                        $sql = "UPDATE informes SET estado_informe = ?, titulo_informe = ? WHERE id_informe = ?";
                        $db->prepare($sql)->execute([$estado, $titulo_informe, $id_informe]);
                    }
                } else {
                    // Obtener proyecto de la última asignación o informe
                    $sqlProy = "SELECT id_proyecto FROM informes WHERE id_usuario = ? ORDER BY id_informe DESC LIMIT 1";
                    $stmtP = $db->prepare($sqlProy);
                    $stmtP->execute([$usuario_id]);
                    $proy = $stmtP->fetch();
                    $id_proyecto = $proy ? $proy['id_proyecto'] : 1;

                    $sql = "INSERT INTO informes (id_usuario, id_proyecto, tipo_informe, fecha_informe, estado_informe, titulo_informe) 
                            VALUES (?, ?, 'Semanal', ?, ?, ?)";
                    $stmt = $db->prepare($sql);
                    $stmt->execute([$usuario_id, $id_proyecto, $fecha_informe, $estado, $titulo_informe]);
                    $id_informe = $db->lastInsertId();
                }
            } else {
                if ($esGuardarVersion) {
                    $sql = "UPDATE informes SET titulo_informe = ? WHERE id_informe = ?";
                    $db->prepare($sql)->execute([$titulo_informe, $id_informe]);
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
                    'conclusiones' => !empty($post['incluir_conclusiones']),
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

            $db->commit();

            $fecha_redir = !empty($post['fecha_target']) ? $post['fecha_target'] : $fecha_informe;

            if ($estado === 'Enviado' && $estadoAnterior !== 'Enviado') {
                $this->registrarEnvioInforme((int) $id_informe, $estadoAnterior, (int) $usuario_id);
            }

            if ($esGuardarVersion) {
                try {
                    $version = $this->guardarVersionManual(
                        (int) $id_informe,
                        (int) $usuario_id,
                        $post['comentario_version'] ?? null
                    );
                    header("Location: " . BASE_PATH . "index.php?uri=informes/informeSemanal&fecha=" . urlencode($fecha_redir) . "&version_ok=" . $version['numero']);
                } catch (\Throwable $e) {
                    header("Location: " . BASE_PATH . "index.php?uri=informes/informeSemanal&fecha=" . urlencode($fecha_redir) . "&error=" . urlencode($e->getMessage()));
                }
                exit;
            }

            // Mantener la ventana de la semana editada (Borrador o Enviado)
            $success = ($estado === 'Enviado') ? 'sent' : 'saved';
            header("Location: " . BASE_PATH . "index.php?uri=informes/informeSemanal&fecha=" . urlencode($fecha_redir) . "&success=" . $success);
            exit;

        } catch (\Exception $e) {
            if ($db->inTransaction()) $db->rollBack();
            $fecha_redir = !empty($post['fecha_target']) ? $post['fecha_target'] : date('Y-m-d');
            header("Location: " . BASE_PATH . "index.php?uri=informes/informeSemanal&fecha=" . urlencode($fecha_redir) . "&error=" . urlencode($e->getMessage()));
            exit;
        }
    }

    // --- MÉTODOS DE VALIDACIÓN ---

    public function obtenerValidaciones($roles_usuario, $search = null, $page = 1, $tipo = null)
    {
        $limit = 20;
        $offset = ($page - 1) * $limit;
        $estados = ['Enviado', 'En Revision', 'Observado', 'En Correccion'];
        $tipo = in_array($tipo, ['Diario', 'Semanal'], true) ? $tipo : null;
        
        $data = $this->informeModel->obtenerInformesPorEstado($estados, null, $search, $limit, $offset, $tipo);
        $total = $this->informeModel->contarInformesPorEstado($estados, null, $search, $tipo);
        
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
            'page' => $page
        ];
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

    public function obtenerHistorial($filtros, $page = 1)
    {
        $limit = 20;
        $offset = ($page - 1) * $limit;
        
        // Paginado max 200 total según requerimiento
        $max_results = 200;
        
        $data = $this->informeModel->obtenerHistorial($filtros, $limit, $offset);
        $total = $this->informeModel->contarHistorial($filtros);
        
        if ($total > $max_results) {
            $total = $max_results;
        }

        return [
            'data' => $data,
            'total' => (int)$total,
            'limit' => $limit,
            'page' => $page
        ];
    }
}

