<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../App/Middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../autoload.php';

use App\Middleware\AuthMiddleware;
use App\Controller\InformeController;

AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Jefe_Proyectos', 'Residente_Obra', 'Supervisor_Campo', 'Administrador_Oficina', 'Empleado', 'Practicante']);

$usuario = $_SESSION['user'];
$controller = new InformeController();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $controller->guardarSemanal($_POST);
}

$fecha_req = $_GET['fecha'] ?? null;
$data = $controller->gestionarInformeSemanal($usuario['id_usuario'], $fecha_req);

$informe = $data['informe'];
$esEditable = $data['es_editable'];
$textos = $data['textos'];
$objetivos = $data['objetivos'] ?? [];

$obj_gen = array_filter($objetivos, function ($o) { return $o['tipo_objetivo'] === 'General'; });
$obj_esp = array_filter($objetivos, function ($o) { return $o['tipo_objetivo'] === 'Especifico'; });

// Formatear fechas para el título
$fechaInicio = date('d/m/Y', strtotime($data['rango']['inicio']));
$fechaFin = date('d/m/Y', strtotime($data['rango']['fin']));
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Informe Semanal | AIA Ingenieros</title>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>Public/css/styles.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>Public/css/header.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>Public/css/footer.css">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>Public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>Public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>Public/js/menu.js"></script>
    <style>
        :root {
            --primary-blue: #0056b3;
            --accent-orange: #fc7f00;
            --bg-gray: #f4f7f6;
            --text-dark: #2d3748;
            --text-muted: #718096;
            --border-color: #e2e8f0;
        }

        .card-informe-wrapper {
            max-width: 1100px;
            margin: 30px auto;
            padding: 0 15px;
        }

        .unified-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
            border: 1px solid var(--border-color);
            overflow: hidden;
        }

        .report-header-banner {
            background: linear-gradient(135deg, #0056b3 0%, #003d7a 100%);
            color: white;
            padding: 40px 30px;
            text-align: center;
        }

        .report-header-banner h1 {
            margin: 0;
            font-size: 1.8rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .report-header-banner .period {
            margin-top: 10px;
            font-size: 1.1rem;
            opacity: 0.9;
        }

        .form-body {
            padding: 40px;
        }

        .section-container {
            margin-bottom: 40px;
            border-bottom: 1px dashed var(--border-color);
            padding-bottom: 30px;
        }

        .section-container:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }

        .section-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
        }

        .section-title {
            font-size: 1.15rem;
            font-weight: 700;
            color: var(--primary-blue);
            text-transform: uppercase;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-title::before {
            content: "";
            display: inline-block;
            width: 4px;
            height: 24px;
            background: var(--primary-blue);
            border-radius: 2px;
        }

        .toggle-label {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--text-muted);
            cursor: pointer;
            padding: 6px 12px;
            background: #f8fafc;
            border-radius: 20px;
            border: 1px solid #cbd5e0;
            transition: all 0.2s;
        }

        .toggle-label:hover {
            background: #edf2f7;
        }

        .toggle-label input {
            cursor: pointer;
        }

        .content-area {
            animation: fadeIn 0.3s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(5px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .hidden-section {
            display: none;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--text-dark);
            font-size: 0.9rem;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #cbd5e0;
            border-radius: 8px;
            font-size: 1rem;
            transition: border-color 0.2s;
            background: #fcfcfc;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 3px rgba(0, 86, 179, 0.1);
        }

        textarea.form-control {
            min-height: 120px;
            resize: vertical;
        }

        /* Dynamic Points List */
        .points-list {
            list-style: none;
            padding: 0;
            margin: 15px 0;
        }

        .point-item {
            display: flex;
            gap: 10px;
            margin-bottom: 10px;
            align-items: center;
        }

        .point-input {
            flex: 1;
        }

        .btn-remove {
            background: #fee2e2;
            color: #dc2626;
            border: none;
            width: 32px;
            height: 32px;
            border-radius: 6px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            transition: all 0.2s;
        }

        .btn-remove:hover {
            background: #fecaca;
        }

        .btn-add {
            background: #f0fdf4;
            color: #16a34a;
            border: 1px dashed #bbf7d0;
            padding: 8px 16px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 5px;
        }

        .btn-add:hover {
            background: #dcfce7;
        }

        /* Activities Section */
        .dia-card {
            background: #fff;
            border: 1px solid var(--border-color);
            border-radius: 10px;
            margin-bottom: 20px;
            overflow: hidden;
        }

        .dia-card-header {
            background: #f8fafc;
            padding: 12px 20px;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 700;
            color: #4a5568;
        }

        .actividades-grid {
            padding: 20px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }

        .actividad-item {
            border-left: 4px solid var(--accent-orange);
            background: #fff;
            padding: 15px;
            border-radius: 6px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.03);
        }

        .actividad-item h4 {
            margin: 0 0 10px 0;
            color: var(--text-dark);
            font-size: 1rem;
        }

        .actividad-item p {
            margin: 0;
            font-size: 0.95rem;
            line-height: 1.5;
            color: #4a5568;
        }

        .fotos-strip {
            display: flex;
            gap: 10px;
            margin-top: 15px;
            overflow-x: auto;
            padding-bottom: 5px;
        }

        .foto-thumb {
            width: 80px;
            height: 60px;
            object-fit: cover;
            border-radius: 4px;
            border: 1px solid #ddd;
            cursor: pointer;
            flex-shrink: 0;
        }

        /* Actions Footer */
        .card-actions {
            background: #f8fafc;
            padding: 30px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid var(--border-color);
        }

        .btn-pill {
            padding: 12px 24px;
            border-radius: 30px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            border: none;
            font-size: 0.95rem;
        }

        .btn-draft {
            background: #e2e8f0;
            color: #475569;
        }

        .btn-draft:hover { background: #cbd5e0; }

        .btn-primary {
            background: var(--primary-blue);
            color: white;
        }

        .btn-primary:hover { background: #004494; }

        .btn-orange {
            background: var(--accent-orange);
            color: white;
        }

        .btn-orange:hover { background: #e67300; }

        .btn-orange:disabled {
            background: #fdba74;
            cursor: not-allowed;
        }
    </style>
</head>

<body>
    <?php require __DIR__ . '/../layout/header.php'; ?>
    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>
        <main class="content">
            <div class="card-informe-wrapper">
                <?php if (isset($_GET['success'])): ?>
                    <div style="background: #f0fdf4; border: 1px solid #bbf7d0; color: #16a34a; padding: 15px; border-radius: 8px; margin-bottom: 20px; font-weight: 600;">
                        ✓ <?= $_GET['success'] === 'saved' ? 'Borrador guardado correctamente.' : 'Informe entregado con éxito.' ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_GET['error'])): ?>
                    <div style="background: #fef2f2; border: 1px solid #fecaca; color: #dc2626; padding: 15px; border-radius: 8px; margin-bottom: 20px; font-weight: 600;">
                        ⚠ Error al guardar: <?= htmlspecialchars($_GET['error']) ?>
                    </div>
                <?php endif; ?>

                <form action="" method="POST" id="mainForm">
                    <input type="hidden" name="id_informe" value="<?= $informe['id_informe'] ?? '' ?>">
                    <input type="hidden" name="fecha_target" value="<?= htmlspecialchars($_GET['fecha'] ?? '') ?>">

                    <div class="unified-card">
                        <div class="report-header-banner">
                            <h1>Informe Semanal de Actividades</h1>
                            <div class="period">Periodo: <?= $fechaInicio ?> al <?= $fechaFin ?></div>
                        </div>

                        <div class="form-body">
                            <!-- Titulo del Informe -->
                            <div class="section-container">
                                <div class="form-group">
                                    <label for="titulo_informe">Título del Informe / Proyecto</label>
                                    <input type="text" name="titulo_informe" id="titulo_informe" class="form-control"
                                        placeholder="Ingrese el título del informe o proyecto..."
                                        value="<?= htmlspecialchars($informe['titulo_informe'] ?? '') ?>"
                                        <?= !$esEditable ? 'readonly' : '' ?>>
                                </div>
                            </div>

                            <!-- I. Introduccion -->
                            <div class="section-container">
                                <div class="section-header">
                                    <span class="section-title">I. Introducción</span>
                                </div>
                                <div class="content-area">
                                    <textarea name="introduccion" class="form-control"
                                        placeholder="Escriba una introducción general de la semana..."
                                        <?= !$esEditable ? 'readonly' : '' ?>><?= htmlspecialchars($textos['introduccion'] ?? '') ?></textarea>
                                </div>
                            </div>

                            <!-- II. Objetivos Generales -->
                            <div class="section-container">
                                <div class="section-header">
                                    <span class="section-title">II. Objetivos Generales</span>
                                    <?php if ($esEditable): ?>
                                    <label class="toggle-label">
                                        <input type="checkbox" id="toggle_gen" onchange="toggleBox('box_gen', this)"
                                            <?= (!empty($textos['objetivos_generales']) || !empty($obj_gen)) ? 'checked' : '' ?>>
                                        Incluir esta sección
                                    </label>
                                    <?php endif; ?>
                                </div>
                                <div id="box_gen" class="content-area <?= (empty($textos['objetivos_generales']) && empty($obj_gen) && $esEditable) ? 'hidden-section' : '' ?>">
                                    <div class="form-group">
                                        <label>Resumen de Objetivos Generales</label>
                                        <textarea name="objetivos_generales_resumen" class="form-control"
                                            placeholder="Contexto o resumen de los objetivos generales..."
                                            <?= !$esEditable ? 'readonly' : '' ?>><?= htmlspecialchars($textos['objetivos_generales'] ?? '') ?></textarea>
                                    </div>
                                    <label style="font-size: 0.9rem; font-weight: 600; color: var(--text-dark);">Puntos Específicos (Opcional)</label>
                                    <ul class="points-list" id="list_gen">
                                        <?php if (!empty($obj_gen)): foreach ($obj_gen as $og): ?>
                                        <li class="point-item">
                                            <input type="text" name="obj_gen_puntos[]" class="form-control point-input"
                                                value="<?= htmlspecialchars($og['descripcion_objetivo']) ?>" <?= !$esEditable ? 'readonly' : '' ?>>
                                            <?php if ($esEditable): ?>
                                            <button type="button" class="btn-remove" onclick="removePoint(this)">×</button>
                                            <?php endif; ?>
                                        </li>
                                        <?php endforeach; endif; ?>
                                    </ul>
                                    <?php if ($esEditable): ?>
                                    <button type="button" class="btn-add" onclick="addPoint('list_gen', 'obj_gen_puntos[]')">
                                        <span>+</span> Añadir punto específico
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- III. Objetivos Específicos -->
                            <div class="section-container">
                                <div class="section-header">
                                    <span class="section-title">III. Objetivos Específicos</span>
                                    <?php if ($esEditable): ?>
                                    <label class="toggle-label">
                                        <input type="checkbox" id="toggle_esp" onchange="toggleBox('box_esp', this)"
                                            <?= (!empty($textos['objetivos_especificos']) || !empty($obj_esp)) ? 'checked' : '' ?>>
                                        Incluir esta sección
                                    </label>
                                    <?php endif; ?>
                                </div>
                                <div id="box_esp" class="content-area <?= (empty($textos['objetivos_especificos']) && empty($obj_esp) && $esEditable) ? 'hidden-section' : '' ?>">
                                    <div class="form-group">
                                        <label>Resumen de Objetivos Específicos</label>
                                        <textarea name="objetivos_especificos_resumen" class="form-control"
                                            placeholder="Contexto o resumen de los objetivos específicos..."
                                            <?= !$esEditable ? 'readonly' : '' ?>><?= htmlspecialchars($textos['objetivos_especificos'] ?? '') ?></textarea>
                                    </div>
                                    <label style="font-size: 0.9rem; font-weight: 600; color: var(--text-dark);">Puntos Específicos del Periodo</label>
                                    <ul class="points-list" id="list_esp">
                                        <?php if (!empty($obj_esp)): foreach ($obj_esp as $oe): ?>
                                        <li class="point-item">
                                            <input type="text" name="obj_esp_puntos[]" class="form-control point-input"
                                                value="<?= htmlspecialchars($oe['descripcion_objetivo']) ?>" <?= !$esEditable ? 'readonly' : '' ?>>
                                            <?php if ($esEditable): ?>
                                            <button type="button" class="btn-remove" onclick="removePoint(this)">×</button>
                                            <?php endif; ?>
                                        </li>
                                        <?php endforeach; endif; ?>
                                    </ul>
                                    <?php if ($esEditable): ?>
                                    <button type="button" class="btn-add" onclick="addPoint('list_esp', 'obj_esp_puntos[]')">
                                        <span>+</span> Añadir punto específico
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- IV. Actividades -->
                            <div class="section-container">
                                <div class="section-header">
                                    <span class="section-title">IV. Actividades Realizadas</span>
                                </div>
                                <div class="content-area">
                                    <?php if (empty($data['actividades'])): ?>
                                        <div style="background: #fff5f5; border: 1px solid #feb2b2; color: #c53030; padding: 15px; border-radius: 8px; font-size: 0.9rem;">
                                            <strong>Nota:</strong> No se han detectado actividades en los informes diarios de esta semana. 
                                            Por favor, asegúrese de completar sus informes diarios para que aparezcan aquí.
                                        </div>
                                    <?php else:
                                        $dias_esp = ['Monday' => 'LUNES', 'Tuesday' => 'MARTES', 'Wednesday' => 'MIÉRCOLES', 'Thursday' => 'JUEVES', 'Friday' => 'VIERNES', 'Saturday' => 'SÁBADO', 'Sunday' => 'DOMINGO'];
                                        $grouped = [];
                                        foreach ($data['actividades'] as $a) { $grouped[$a['fecha_informe']][] = $a; }
                                        
                                        foreach ($grouped as $fecha => $items):
                                            $nombre_dia = $dias_esp[date('l', strtotime($fecha))] ?? 'DÍA';
                                        ?>
                                        <div class="dia-card">
                                            <div class="dia-card-header">
                                                <span><?= $nombre_dia ?> - <?= date('d/m/Y', strtotime($fecha)) ?></span>
                                            </div>
                                            <div class="actividades-grid">
                                                <?php $countAct = 1; foreach ($items as $it): ?>
                                                <div class="actividad-item">
                                                    <h4><?= $countAct++ ?>. <?= htmlspecialchars($it['titulo_actividad']) ?></h4>
                                                    <p><?= nl2br(htmlspecialchars($it['descripcion_actividad'])) ?></p>
                                                    <?php if (!empty($it['fotos'])): ?>
                                                        <div class="fotos-strip">
                                                            <?php 
                                                            $fotos_arr = explode(',', $it['fotos']); 
                                                            foreach ($fotos_arr as $f): 
                                                                $f = trim($f); if(empty($f)) continue;
                                                                $r = (defined('BASE_PATH') ? BASE_PATH : '') . 'Public/Uploads/informes/' . $f;
                                                            ?>
                                                                <img src="<?= $r ?>" class="foto-thumb" onclick="openLightbox('<?= $r ?>')" loading="lazy">
                                                            <?php endforeach; ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                        <?php endforeach; endif; ?>
                                </div>
                            </div>

                            <!-- V. Conclusiones -->
                            <div class="section-container">
                                <div class="section-header">
                                    <span class="section-title">V. Conclusiones</span>
                                </div>
                                <div class="content-area">
                                    <textarea name="conclusiones" class="form-control"
                                        placeholder="Escriba las conclusiones generales de la semana..."
                                        <?= !$esEditable ? 'readonly' : '' ?>><?= htmlspecialchars($textos['conclusiones'] ?? '') ?></textarea>
                                </div>
                            </div>

                            <!-- VI. Recomendaciones -->
                            <div class="section-container">
                                <div class="section-header">
                                    <span class="section-title">VI. Recomendaciones</span>
                                    <?php if ($esEditable): ?>
                                    <label class="toggle-label">
                                        <input type="checkbox" id="toggle_recom" onchange="toggleBox('box_recom', this)"
                                            <?= !empty($textos['recomendaciones']) ? 'checked' : '' ?>>
                                        Incluir esta sección
                                    </label>
                                    <?php endif; ?>
                                </div>
                                <div id="box_recom" class="content-area <?= (empty($textos['recomendaciones']) && $esEditable) ? 'hidden-section' : '' ?>">
                                    <textarea name="recomendaciones" class="form-control"
                                        placeholder="Escriba sus recomendaciones si las hubiera..."
                                        <?= !$esEditable ? 'readonly' : '' ?>><?= htmlspecialchars($textos['recomendaciones'] ?? '') ?></textarea>
                                </div>
                            </div>

                            <!-- VII. Lecciones Aprendidas -->
                            <div class="section-container">
                                <div class="section-header">
                                    <span class="section-title">VII. Lecciones Aprendidas</span>
                                    <?php if ($esEditable): ?>
                                    <label class="toggle-label">
                                        <input type="checkbox" id="toggle_lecc" onchange="toggleBox('box_lecc', this)"
                                            <?= !empty($textos['lecciones_aprendidas']) ? 'checked' : '' ?>>
                                        Incluir esta sección
                                    </label>
                                    <?php endif; ?>
                                </div>
                                <div id="box_lecc" class="content-area <?= (empty($textos['lecciones_aprendidas']) && $esEditable) ? 'hidden-section' : '' ?>">
                                    <textarea name="lecciones_aprendidas" class="form-control"
                                        placeholder="Escriba el conocimiento adquirido o lecciones aprendidas..."
                                        <?= !$esEditable ? 'readonly' : '' ?>><?= htmlspecialchars($textos['lecciones_aprendidas'] ?? '') ?></textarea>
                                </div>
                            </div>

                        </div> <!-- End form-body -->

                        <div class="card-actions">
                            <?php if ($esEditable): ?>
                                <button type="submit" name="estado" value="Borrador" class="btn-pill btn-draft">
                                    💾 Guardar Borrador
                                </button>
                                
                                <a href="?uri=informes/informeSemanalImprimir&fecha=<?= $data['rango']['inicio'] ?>" target="_blank" class="btn-pill btn-primary" style="text-decoration: none;">
                                    🖨️ Vista Previa
                                </a>

                                <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 8px;">
                                    <label style="font-size: 0.85rem; color: #4a5568; font-weight: 600;">
                                        <input type="checkbox" onchange="document.getElementById('btn_send').disabled = !this.checked">
                                        Confirmar datos correctos
                                    </label>
                                    <button type="submit" id="btn_send" name="estado" value="Enviado" class="btn-pill btn-orange" disabled>
                                        🚀 Entregar Informe
                                    </button>
                                </div>
                            <?php else: ?>
                                <div style="display: flex; align-items: center; gap: 15px; color: #2b6cb0;">
                                    <span style="font-size: 1.5rem;">ℹ️</span>
                                    <span style="font-weight: 600;">Este informe ya fue entregado y está en modo lectura.</span>
                                </div>
                                <a href="?uri=informes/informeSemanalImprimir&id=<?= $informe['id_informe'] ?>" target="_blank" class="btn-pill btn-orange" style="text-decoration: none;">
                                    📄 Ver PDF / Copia
                                </a>
                            <?php endif; ?>
                        </div>
                    </div> <!-- End unified-card -->
                </form>
            </div>
        </main>
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>

    <div id="lb" class="lightbox-modal" onclick="this.style.display='none'">
        <img id="lb_img" style="max-width: 90%; max-height: 90%; border-radius: 8px;">
    </div>

    <script>
        function toggleBox(id, chk) {
            const box = document.getElementById(id);
            if (chk.checked) {
                box.classList.remove('hidden-section');
            } else {
                box.classList.add('hidden-section');
            }
        }

        function addPoint(listId, nameAttr) {
            const list = document.getElementById(listId);
            const li = document.createElement('li');
            li.className = 'point-item';
            li.innerHTML = `
                <input type="text" name="${nameAttr}" class="form-control point-input" placeholder="Escriba un punto específico...">
                <button type="button" class="btn-remove" onclick="removePoint(this)">×</button>
            `;
            list.appendChild(li);
        }

        function removePoint(btn) {
            btn.parentElement.remove();
        }

        function openLightbox(src) {
            const lb = document.getElementById('lb');
            const img = document.getElementById('lb_img');
            img.src = src;
            lb.style.display = 'flex';
            lb.style.alignItems = 'center';
            lb.style.justifyContent = 'center';
            lb.style.position = 'fixed';
            lb.style.top = '0'; lb.style.left = '0';
            lb.style.width = '100%'; lb.style.height = '100%';
            lb.style.background = 'rgba(0,0,0,0.9)';
            lb.style.zIndex = '9999';
        }
    </script>
</body>

</html>
