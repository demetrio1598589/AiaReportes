<?php
namespace App\Controller;
use App\Models\InformeModel;
use App\Models\AsistenciaModel;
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
                $detalles[] = $det;
            }
        }

        $informes_semana = $this->informeModel->obtenerInformesSemana($usuario_id);

        return [
            'id_informe' => $informe['id_informe'] ?? null,
            'titulo_informe' => $informe['titulo_informe'] ?? '',
            'estado_informe' => $informe['estado_informe'] ?? 'Borrador',
            'detalles' => $detalles,
            'informes_semana' => $informes_semana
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
            $detalles[] = $det;
        }

        return [
            'id_informe' => $informe['id_informe'],
            'titulo_informe' => $informe['titulo_informe'],
            'estado_informe' => $informe['estado_informe'],
            'fecha_informe' => $informe['fecha_informe'],
            'detalles' => $detalles
        ];
    }

    private function obtenerProyectoDesdeAsistencia($id_asistencia)
    {
        $db = (new \Config\Database())->getConnection();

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
        $estado = ($data['accion'] === 'enviar') ? 'Enviado' : 'Borrador';

        $this->informeModel->actualizarInforme($informe_id, [
            'estado' => $estado,
            'titulo' => $data['titulo'] ?? ''
        ]);

        $detalles = $data['detalles'] ?? [];
        $ids_presentes = [];

        foreach ($detalles as $idx => $det) {
            $titulo = $det['titulo'] ?? '';
            $desc = $det['descripcion'] ?? '';
            $orden = $idx + 1;

            if (!empty($det['id_detalle']) && $det['id_detalle'] !== 'new') {
                $id_detalle = $det['id_detalle'];
                $this->informeModel->actualizarDetalle($id_detalle, $titulo, $desc, $orden);
            } else {
                $id_detalle = $this->informeModel->guardarDetalle($informe_id, $titulo, $desc, $orden);
            }
            $ids_presentes[] = $id_detalle;

            $file_input = 'fotos_' . $idx;
            if (!empty($files[$file_input]['name'][0])) {
                foreach ($files[$file_input]['tmp_name'] as $key => $tmp) {
                    if ($files[$file_input]['error'][$key] === UPLOAD_ERR_OK) {
                        $ext = pathinfo($files[$file_input]['name'][$key], PATHINFO_EXTENSION);
                        $nombre = time() . "_" . uniqid() . "." . $ext;

                        $uploadDir = __DIR__ . "/../../Public/Uploads/informes/" . $usuario_id . "/";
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

        if ($estado === 'Enviado') {
            header("Location: " . BASE_PATH . "index.php?uri=informes/verInformeDiario&id=" . $informe_id);
        } else {
            // Mantener la ventana del informe editado (día correspondiente), no ir al día actual
            header("Location: " . BASE_PATH . "index.php?uri=informes/informeDiario&fecha=" . urlencode($this->obtenerFechaInforme($informe_id)));
        }
        exit;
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

        return [
            'informe' => $informe,
            'actividades' => $actividades,
            'textos' => $textos,
            'objetivos' => $objetivos,
            'es_editable' => (!$informe || $informe['estado_informe'] === 'Borrador' || $informe['estado_informe'] === 'En Correccion'),
            'rango' => ['inicio' => $lunes, 'fin' => $domingo]
        ];
    }

    public function guardarSemanal($post)
    {
        $usuario_id = $_SESSION['user']['id_usuario'];
        $id_informe = !empty($post['id_informe']) ? $post['id_informe'] : null;
        $estado = $post['estado']; // 'Borrador' o 'Enviado'
        $titulo_informe = !empty($post['titulo_informe']) ? $post['titulo_informe'] : "Informe Semanal";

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
                    $sql = "UPDATE informes SET estado_informe = ?, titulo_informe = ? WHERE id_informe = ?";
                    $db->prepare($sql)->execute([$estado, $titulo_informe, $id_informe]);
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
                $sql = "UPDATE informes SET estado_informe = ?, titulo_informe = ? WHERE id_informe = ?";
                $db->prepare($sql)->execute([$estado, $titulo_informe, $id_informe]);
            }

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

            $db->commit();

            // Mantener la ventana de la semana editada (Borrador o Enviado)
            $fecha_redir = !empty($post['fecha_target']) ? $post['fecha_target'] : $fecha_informe;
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

    public function obtenerValidaciones($roles_usuario, $search = null, $page = 1)
    {
        $limit = 20;
        $offset = ($page - 1) * $limit;
        $estados = ['Enviado', 'Observado', 'En Correccion'];
        
        $data = $this->informeModel->obtenerInformesPorEstado($estados, null, $search, $limit, $offset);
        $total = $this->informeModel->contarInformesPorEstado($estados, null, $search);
        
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
            $estado = '';
            if ($post['accion'] === 'aprobar') {
                $estado = 'Aprobado';
            } elseif ($post['accion'] === 'rechazar') {
                $estado = 'En Correccion';
            }

            if ($estado) {
                $this->informeModel->cambiarEstadoInforme($post['id_informe'], $estado);
            }
        }
        header("Location: " . BASE_PATH . "index.php?uri=informes/validarInforme&success=1");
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

