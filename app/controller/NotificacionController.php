<?php

namespace App\Controller;

use App\Models\NotificacionModel;

require_once __DIR__ . '/../helpers/notificaciones.php';

/**
 * Endpoints y acciones del módulo de notificaciones.
 */
class NotificacionController
{
    private const ROLES_ENVIO = [
        'Admin',
        'Gerente_General',
        'Jefe_Proyectos',
        'Residente_Obra',
        'Administrador_Oficina',
    ];

    private const ROLES_HISTORIAL = ['Admin', 'Gerente_General', 'Jefe_Proyectos'];

    private NotificacionModel $model;

    public function __construct()
    {
        date_default_timezone_set('America/Lima');
        $this->model = new NotificacionModel();
    }

    public static function puedeEnviar(string $rol): bool
    {
        foreach (self::ROLES_ENVIO as $permitido) {
            if (strcasecmp($rol, $permitido) === 0) {
                return true;
            }
        }

        return false;
    }

    public static function puedeVerHistorial(string $rol): bool
    {
        foreach (self::ROLES_HISTORIAL as $permitido) {
            if (strcasecmp($rol, $permitido) === 0) {
                return true;
            }
        }

        return false;
    }

    public static function etiquetaTipo(string $tipo): string
    {
        return match ($tipo) {
            'informe_enviado' => 'Informe enviado',
            'informe_revision' => 'Revisión',
            'informe_observacion' => 'Observación',
            'informe_aprobado' => 'Aprobación',
            'informe_subsanado' => 'Subsanación',
            'recordatorio' => 'Recordatorio',
            'mensaje' => 'Mensaje',
            default => 'Sistema',
        };
    }

    public static function iconoTipo(string $tipo): string
    {
        return match ($tipo) {
            'informe_enviado' => '📤',
            'informe_revision' => '📝',
            'informe_observacion' => '⚠️',
            'informe_aprobado' => '✅',
            'informe_subsanado' => '🔁',
            'recordatorio' => '⏰',
            'mensaje' => '✉️',
            default => '🔔',
        };
    }

    /** AJAX: primeras notificaciones de los últimos 30 días. */
    public function listar(): void
    {
        $this->responderListado();
    }

    /** AJAX: siguientes notificaciones del desplegable. */
    public function cargarMas(): void
    {
        $this->responderListado();
    }

    /** AJAX: contador de no leídas. */
    public function contar(): void
    {
        $idUsuario = (int) ($_SESSION['user']['id_usuario'] ?? 0);
        $this->json([
            'ok' => true,
            'no_leidas' => $this->model->contarNoLeidas($idUsuario, 30),
        ]);
    }

    /** AJAX: marca una notificación o todas como leídas. */
    public function marcarLeidas(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->json(['ok' => false, 'error' => 'Método no permitido.'], 405);
        }

        $idUsuario = (int) ($_SESSION['user']['id_usuario'] ?? 0);
        $id = (int) ($_POST['id'] ?? 0);

        if ($id > 0) {
            $this->model->marcarLeida($id, $idUsuario);
            $marcadas = 1;
        } else {
            $marcadas = $this->model->marcarTodasLeidas($idUsuario, 30);
        }

        $this->json([
            'ok' => true,
            'marcadas' => $marcadas,
            'no_leidas' => $this->model->contarNoLeidas($idUsuario, 30),
        ]);
    }

    /**
     * Abre una notificación: la marca como leída y redirige al enlace guardado.
     */
    public function abrir(): void
    {
        $idUsuario = (int) ($_SESSION['user']['id_usuario'] ?? 0);
        $id = (int) ($_GET['id'] ?? 0);
        $notificacion = $id > 0 ? $this->model->obtenerParaUsuario($id, $idUsuario) : null;

        if (!$notificacion) {
            $this->redirigir('index.php?uri=notificaciones/gestionNotificaciones');
        }

        $this->model->marcarLeida($id, $idUsuario);

        $enlace = trim((string) ($notificacion['enlace'] ?? ''));
        if ($enlace !== '') {
            if (preg_match('#^https?://#i', $enlace) || str_starts_with($enlace, '//')) {
                header('Location: ' . $enlace);
                exit();
            }

            if (str_starts_with($enlace, '/')) {
                header('Location: ' . $enlace);
                exit();
            }

            $this->redirigir($enlace);
        }

        $this->redirigir('index.php?uri=notificaciones/gestionNotificaciones');
    }

    /**
     * Envía una notificación manual a uno o varios destinatarios.
     */
    public function procesarEnvio(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirigir('index.php?uri=notificaciones/gestionNotificaciones');
        }

        $rol = (string) ($_SESSION['user_role'] ?? '');
        if (!self::puedeEnviar($rol)) {
            $_SESSION['notif_error'] = 'Su rol no puede enviar notificaciones.';
            $this->redirigir('index.php?uri=notificaciones/gestionNotificaciones');
        }

        $idOrigen = (int) ($_SESSION['user']['id_usuario'] ?? 0);
        $idProyecto = (int) ($_POST['id_proyecto'] ?? 0);
        $esJefe = strcasecmp($rol, 'Jefe_Proyectos') === 0;
        $destinatariosPermitidos = [];
        if ($esJefe) {
            $proyectosDisponibles = array_map(
                static fn(array $proyecto): int => (int) $proyecto['id_proyecto'],
                $this->model->proyectosEnAlcance($idOrigen, $rol, true)
            );
            if ($idProyecto <= 0 || !in_array($idProyecto, $proyectosDisponibles, true)) {
                $_SESSION['notif_error'] = 'Seleccione uno de sus proyectos activos o pausados.';
                $this->redirigir('index.php?uri=notificaciones/enviarNotificacion');
            }

            $destinatariosPermitidos = array_merge(
                $this->model->destinatariosPorGrupo('gerentes'),
                $this->model->destinatariosProyecto($idProyecto, $idOrigen)
            );
        } else {
            $destinatariosPermitidos = array_map(
                'intval',
                array_column($this->model->listarUsuariosNotificables($idOrigen, $rol), 'id_usuario')
            );
        }
        $destinatariosPermitidos = array_fill_keys($destinatariosPermitidos, true);

        $mensaje = trim((string) ($_POST['mensaje'] ?? ''));
        $asunto = trim((string) ($_POST['asunto'] ?? ''));

        if ($mensaje === '') {
            $_SESSION['notif_error'] = 'Escriba el mensaje de la notificación.';
            $this->redirigir('index.php?uri=notificaciones/enviarNotificacion');
        }

        $destinatarios = [];

        foreach ((array) ($_POST['grupos'] ?? []) as $grupo) {
            $idsGrupo = $esJefe && (string) $grupo === 'personal_proyecto'
                ? $this->model->destinatariosProyecto($idProyecto, $idOrigen)
                : $this->model->destinatariosPorGrupo((string) $grupo);
            foreach ($idsGrupo as $id) {
                $destinatarios[(int) $id] = (int) $id;
            }
        }

        foreach ((array) ($_POST['destinatarios'] ?? []) as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $destinatarios[$id] = $id;
            }
        }

        $destinatarios = array_intersect_key($destinatarios, $destinatariosPermitidos);
        if (empty($destinatarios)) {
            $_SESSION['notif_error'] = $esJefe
                ? 'Seleccione a Gerencia o personal del proyecto elegido.'
                : 'Seleccione al menos un destinatario activo o un grupo.';
            $this->redirigir('index.php?uri=notificaciones/enviarNotificacion');
        }

        if (count($destinatarios) > 500) {
            $_SESSION['notif_error'] = 'El envío supera el límite de 500 destinatarios por vez.';
            $this->redirigir('index.php?uri=notificaciones/enviarNotificacion');
        }

        $enlace = trim((string) ($_POST['enlace'] ?? ''));
        if ($enlace !== '' && !preg_match('#^(https?://|/|\?|index\.php)#i', $enlace)) {
            // Se aceptan enlaces internos relativos; se normaliza el resto.
            $enlace = 'index.php?uri=' . ltrim($enlace, '/');
        }

        try {
            $creadas = $this->model->crearParaDestinatarios(array_values($destinatarios), [
                'id_origen' => $idOrigen,
                'tipo' => 'mensaje',
                'categoria' => 'Mensaje',
                'asunto' => $asunto !== '' ? $asunto : 'Notificación de ' . ($_SESSION['user']['nombres'] ?? 'Usuario'),
                'mensaje' => $mensaje,
                'enlace' => $enlace,
                'id_proyecto' => $esJefe ? $idProyecto : null,
                'abrir_nueva_pestana' => !empty($_POST['abrir_nueva_pestana']),
            ]);

            $_SESSION['notif_success'] = 'Notificación enviada a ' . $creadas . ' usuario(s).';
        } catch (\Throwable $e) {
            $_SESSION['notif_error'] = 'No se pudo enviar la notificación: ' . $e->getMessage();
        }

        $this->redirigir('index.php?uri=notificaciones/gestionNotificaciones');
    }

    private function responderListado(): void
    {
        $idUsuario = (int) ($_SESSION['user']['id_usuario'] ?? 0);
        $limit = max(1, min(30, (int) ($_GET['limit'] ?? 10)));
        $offset = max(0, (int) ($_GET['offset'] ?? 0));

        $notificaciones = $this->model->listarPorUsuario($idUsuario, $limit, $offset, 30);
        $total = $this->model->contarPorUsuario($idUsuario, 30);

        $items = [];
        foreach ($notificaciones as $notificacion) {
            $items[] = $this->formatearItem($notificacion);
        }

        $this->json([
            'ok' => true,
            'items' => $items,
            'total' => $total,
            'offset' => $offset,
            'limit' => $limit,
            'has_more' => ($offset + count($items)) < $total,
            'no_leidas' => $this->model->contarNoLeidas($idUsuario, 30),
        ]);
    }

    /**
     * @param array<string, mixed> $notificacion
     * @return array<string, mixed>
     */
    private function formatearItem(array $notificacion): array
    {
        $fecha = (string) ($notificacion['fecha_creacion'] ?? '');
        $marca = $fecha !== '' ? strtotime($fecha) : false;
        $fechaDia = $marca ? date('Y-m-d', $marca) : 'sin-fecha';
        $hoy = date('Y-m-d');
        $ayer = date('Y-m-d', strtotime('-1 day'));
        $etiquetaDia = $fechaDia === $hoy
            ? 'Hoy'
            : ($fechaDia === $ayer
                ? 'Ayer'
                : ($marca ? date('d/m/Y', $marca) : 'Sin fecha'));

        $mensaje = (string) ($notificacion['mensaje'] ?? '');
        $resumenMensaje = \App\Helpers\app_notificacion_resumen_mensaje($mensaje);

        return [
            'id' => (int) $notificacion['id_notificacion'],
            'tipo' => (string) $notificacion['tipo'],
            'categoria' => (string) $notificacion['categoria'],
            'etiqueta' => self::etiquetaTipo((string) $notificacion['tipo']),
            'icono' => self::iconoTipo((string) $notificacion['tipo']),
            'asunto' => (string) ($notificacion['asunto'] ?? ''),
            'mensaje' => $mensaje,
            'mensaje_resumen' => $resumenMensaje['texto'],
            'mensaje_truncado' => $resumenMensaje['truncado'],
            'origen' => trim((string) ($notificacion['origen_nombre'] ?? '')),
            'origen_rol' => (string) ($notificacion['origen_rol'] ?? ''),
            'leida' => (int) $notificacion['leida'] === 1,
            'nueva_pestana' => (int) $notificacion['abrir_nueva_pestana'] === 1,
            'fecha' => $marca ? date('d/m/Y H:i', $marca) : '',
            'fecha_dia' => $fechaDia,
            'fecha_dia_etiqueta' => $etiquetaDia,
            'url' => $this->baseUrl() . 'index.php?uri=notificaciones/abrir&id=' . (int) $notificacion['id_notificacion'],
        ];
    }

    /** @param array<string, mixed> $datos */
    private function json(array $datos, int $estado = 200): void
    {
        http_response_code($estado);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit();
    }

    private function redirigir(string $destino): void
    {
        if (preg_match('#^https?://#i', $destino)) {
            header('Location: ' . $destino);
        } else {
            header('Location: ' . $this->baseUrl() . ltrim($destino, '/'));
        }
        exit();
    }

    private function baseUrl(): string
    {
        return defined('BASE_PATH') ? BASE_PATH : '/';
    }
}
