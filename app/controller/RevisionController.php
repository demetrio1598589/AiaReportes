<?php

namespace App\Controller;

use App\Models\InformeRevisionModel;
use App\Models\InformeModel;

/**
 * Controlador de revisión, observaciones y aprobación (P6).
 */
class RevisionController
{
    private const ROLES_REVISOR = [
        'Admin',
        'Gerente_General',
        'Jefe_Proyectos',
        'Residente_Obra',
        'Administrador_Oficina',
    ];

    private $revisionModel;
    private $informeModel;

    public function __construct()
    {
        date_default_timezone_set('America/Lima');
        $this->revisionModel = new InformeRevisionModel();
        $this->informeModel = new InformeModel($this->revisionModel->getConnection());
    }

    public function guardarRevision(): void
    {
        $this->exigirPost();

        $idInforme = (int) ($_POST['id_informe'] ?? 0);
        if ($idInforme <= 0) {
            $this->redirigir('revisor', null, 'No se identificó el informe a revisar.');
        }

        if (!$this->puedeGestionarInforme($idInforme)) {
            $this->redirigir(
                'revisor',
                $idInforme,
                'Solo los revisores autorizados pueden guardar observaciones sobre este informe.'
            );
        }

        $observaciones = [];
        foreach ((array) ($_POST['observaciones'] ?? []) as $fila) {
            if (is_array($fila)) {
                $observaciones[] = $fila;
            }
        }

        $comentarioRevision = trim((string) ($_POST['comentario_revision'] ?? ''));
        if ($comentarioRevision !== '') {
            $observaciones[] = [
                'seccion' => 'General',
                'prioridad' => (string) ($_POST['prioridad_revision'] ?? 'Media'),
                'observacion' => $comentarioRevision,
            ];
        }

        try {
            $resultado = $this->revisionModel->registrarRevision(
                $idInforme,
                (int) ($_SESSION['user']['id_usuario'] ?? 0),
                $observaciones,
                $comentarioRevision !== '' ? $comentarioRevision : null
            );

            $this->redirigir(
                'revisor',
                $idInforme,
                'Revisión guardada. Versión v' . $resultado['numero'] . ' con ' .
                $resultado['observaciones'] . ' observación(es).',
                false
            );
        } catch (\Throwable $e) {
            $this->redirigir('revisor', $idInforme, $e->getMessage());
        }
    }

    public function procesarObservacion(): void
    {
        $this->exigirPost();

        $accion = (string) ($_POST['accion'] ?? '');
        $idObservacion = (int) ($_POST['id_observacion'] ?? 0);
        $observacion = $this->revisionModel->obtenerObservacion($idObservacion);

        if (!$observacion) {
            $this->redirigir('revisor', null, 'La observación indicada no existe.');
        }

        $idInforme = (int) $observacion['id_informe'];
        $idUsuario = (int) ($_SESSION['user']['id_usuario'] ?? 0);
        $comentario = trim((string) ($_POST['comentario'] ?? ''));

        try {
            if ($accion === 'subsanar') {
                // El autor real es el dueño del informe (id_autor_informe); el id_usuario de la
                // observación es el revisor que la registró.
                $esAutor = $idUsuario === (int) $observacion['id_usuario']
                    || $idUsuario === (int) ($observacion['id_autor_informe'] ?? 0);
                $esAdmin = in_array(
                    strtolower((string) ($_SESSION['user_role'] ?? '')),
                    ['admin', 'gerente_general'],
                    true
                );
                if (!$esAutor && !$esAdmin) {
                    throw new \RuntimeException('Solo el autor del informe puede marcar la observación como subsanada.');
                }

                if (!in_array($observacion['estado_informe'], ['Observado', 'En Correccion', 'En Revision'], true)) {
                    throw new \RuntimeException('El informe no se encuentra en una etapa de subsanación.');
                }

                $this->revisionModel->marcarSubsanada($idObservacion, $idUsuario, $comentario);
                $this->redirigir(
                    (string) ($_POST['destino'] ?? 'revisor'),
                    $idInforme,
                    'Observación marcada como subsanada.',
                    false
                );
            }

            if (in_array($accion, ['cerrar', 'reabrir'], true)) {
                if (!$this->puedeGestionarInforme($idInforme)) {
                    throw new \RuntimeException('Solo los revisores autorizados pueden cerrar o reabrir observaciones.');
                }

                if ($accion === 'cerrar') {
                    $this->revisionModel->cerrarObservacion($idObservacion, $idUsuario, $comentario);
                    $this->redirigir(
                        (string) ($_POST['destino'] ?? 'revisor'),
                        $idInforme,
                        'Observación cerrada correctamente.',
                        false
                    );
                }

                $this->revisionModel->reabrirObservacion($idObservacion, $idUsuario, $comentario);
                $this->redirigir(
                    (string) ($_POST['destino'] ?? 'revisor'),
                    $idInforme,
                    'Observación reabierta.',
                    false
                );
            }

            throw new \RuntimeException('Acción de observación no reconocida.');
        } catch (\Throwable $e) {
            $this->redirigir(
                (string) ($_POST['destino'] ?? 'revisor'),
                $idInforme,
                $e->getMessage()
            );
        }
    }

    public function aprobarInforme(): void
    {
        $this->exigirPost();

        $idInforme = (int) ($_POST['id_informe'] ?? 0);
        if ($idInforme <= 0) {
            $this->redirigir('revisor', null, 'No se identificó el informe a aprobar.');
        }

        if (!$this->puedeGestionarInforme($idInforme)) {
            $this->redirigir(
                'revisor',
                $idInforme,
                'Solo los revisores autorizados pueden aprobar este informe.'
            );
        }

        try {
            $resultado = $this->revisionModel->aprobar(
                $idInforme,
                (int) ($_SESSION['user']['id_usuario'] ?? 0),
                trim((string) ($_POST['comentario_aprobacion'] ?? ''))
            );

            $this->redirigir(
                'revisor',
                $idInforme,
                'Informe aprobado. Versión oficial v' . $resultado['numero'] . ' registrada.',
                false
            );
        } catch (\Throwable $e) {
            $this->redirigir('revisor', $idInforme, $e->getMessage());
        }
    }

    private function exigirPost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Location: ' . BASE_PATH . 'index.php?uri=informes/validarInforme');
            exit;
        }
    }

    private function esRevisor(): bool
    {
        $rol = strtolower((string) ($_SESSION['user_role'] ?? ''));
        foreach (self::ROLES_REVISOR as $permitido) {
            if ($rol === strtolower($permitido)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Un residente de obra solo puede gestionar informes de su proyecto asignado.
     * El resto de revisores autorizados mantiene alcance global.
     */
    private function puedeGestionarInforme(int $idInforme): bool
    {
        if (!$this->esRevisor()) {
            return false;
        }

        $rol = strtolower((string) ($_SESSION['user_role'] ?? ''));
        if ($rol !== 'residente_obra') {
            return true;
        }

        $idUsuario = (int) ($_SESSION['user']['id_usuario'] ?? 0);
        $proyectoUsuario = (int) ((new \App\Models\AsistenciaModel())->obtenerProyectoActual($idUsuario) ?? 0);
        if ($proyectoUsuario <= 0) {
            return false;
        }

        $stmt = $this->informeModel->getConnection()->prepare(
            'SELECT id_proyecto FROM informes WHERE id_informe = ? LIMIT 1'
        );
        $stmt->execute([$idInforme]);
        $proyectoInforme = (int) $stmt->fetchColumn();

        return $proyectoInforme > 0 && $proyectoInforme === $proyectoUsuario;
    }

    private function redirigir(string $destino, ?int $idInforme, string $mensaje, bool $error = true): void
    {
        $destino = in_array($destino, ['revisor', 'diario', 'semanal', 'ver_diario'], true)
            ? $destino
            : 'revisor';

        $parametros = [];
        switch ($destino) {
            case 'diario':
                $uri = 'informes/informeDiario';
                $parametros['fecha'] = (string) ($_POST['fecha'] ?? date('Y-m-d'));
                break;
            case 'semanal':
                $uri = 'informes/informeSemanal';
                $parametros['fecha'] = (string) ($_POST['fecha'] ?? date('Y-m-d'));
                break;
            case 'ver_diario':
                $uri = 'informes/verInformeDiario';
                $parametros['id'] = $idInforme;
                break;
            default:
                $uri = 'informes/validarInforme';
                if ($idInforme !== null) {
                    $parametros['id'] = $idInforme;
                }
                break;
        }

        $parametros[$error ? 'revision_error' : 'revision_ok'] = $mensaje;

        header('Location: ' . BASE_PATH . 'index.php?uri=' . $uri . '&' . http_build_query($parametros) . '#observaciones');
        exit;
    }
}
