<?php
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

use App\Middleware\AuthMiddleware;

// Verificar sesión y rol para esta pagina
AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Jefe_Proyectos', 'Residente_Obra', 'Supervisor_Campo', 'Administrador_Oficina', 'Empleado', 'Practicante']);

$usuario = $_SESSION['user'] ?? null;

if (!$usuario) {
    header("Location: /login");
    exit;
}

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Sistema de Asistencia - Gestión de Ayudas</title>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/header.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/footer.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/menu.js"></script>
    <style>
        :root {
            --primary-blue: #1e3a8a;
            --light-blue: #f1f5f9;
            --accent-blue: #2563eb;
            --text-dark: #0f172a;
            --text-muted: #475569;
            --border-color: #e2e8f0;
            --shadow-sm: 0 1px 2px rgba(0,0,0,0.05);
            --shadow-md: 0 4px 6px -1px rgba(0,0,0,0.1), 0 2px 4px -1px rgba(0,0,0,0.06);
        }

        .help-container {
            display: flex;
            gap: 30px;
            margin-top: 20px;
            animation: fadeIn 0.5s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Sidebar Navigation */
        .help-sidebar {
            width: 300px;
            position: sticky;
            top: 100px;
            height: fit-content;
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-color);
        }

        .sidebar-title {
            font-size: 0.9rem;
            font-weight: 800;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 15px;
            padding-left: 10px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 15px;
            color: var(--text-dark);
            text-decoration: none;
            border-radius: 6px;
            font-size: 0.95rem;
            font-weight: 500;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            margin-bottom: 4px;
        }

        .nav-link:hover {
            background: var(--light-blue);
            color: var(--primary-blue);
        }

        .nav-link.active {
            background: var(--primary-blue);
            color: white;
        }

        .nav-link i {
            font-size: 1.1rem;
        }

        /* Main Content */
        .help-main {
            flex: 1;
            background: white;
            padding: 40px;
            border-radius: 12px;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-color);
        }

        .help-section {
            display: none;
            margin-bottom: 40px;
        }

        .help-section.active {
            display: block;
        }

        .help-section h2 {
            color: var(--primary-blue);
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .help-section h2 i {
            font-size: 1.5rem;
        }

        .guide-card {
            background: #f8fafc;
            border-left: 4px solid var(--primary-blue);
            padding: 20px;
            border-radius: 0 8px 8px 0;
            margin-bottom: 25px;
        }

        .guide-card h3 {
            font-size: 1.1rem;
            margin-bottom: 10px;
            color: var(--text-dark);
        }

        .guide-step {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 1px dashed var(--border-color);
        }

        .step-number {
            width: 32px;
            height: 32px;
            background: var(--primary-blue);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            flex-shrink: 0;
        }

        .step-content p {
            line-height: 1.6;
            color: var(--text-muted);
            margin-top: 5px;
        }

        /* FAQ Accordion */
        .faq-item {
            border: 1px solid var(--border-color);
            border-radius: 8px;
            margin-bottom: 15px;
            overflow: hidden;
        }

        .faq-question {
            width: 100%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 18px 25px;
            background: white;
            border: none;
            text-align: left;
            font-weight: 600;
            color: var(--text-dark);
            cursor: pointer;
            transition: background 0.2s;
        }

        .faq-question:hover {
            background: var(--light-blue);
        }

        .faq-answer {
            padding: 0 25px;
            max-height: 0;
            overflow: hidden;
            transition: all 0.3s ease-in-out;
            background: #fcfdfe;
        }

        .faq-answer.open {
            padding: 20px 25px;
            max-height: 500px;
            border-top: 1px solid var(--border-color);
        }

        /* Quick Info Bar */
        .info-bar {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .info-card {
            background: var(--light-blue);
            padding: 20px;
            border-radius: 12px;
            text-align: center;
        }

        .info-card i {
            font-size: 1.5rem;
            color: var(--primary-blue);
            margin-bottom: 10px;
            display: block;
        }

        .info-card h4 {
            font-size: 0.9rem;
            color: var(--text-dark);
        }

        @media (max-width: 992px) {
            .help-container {
                flex-direction: column;
            }
            .help-sidebar {
                width: 100%;
                position: static;
            }
        }
    </style>
</head>

<body>
    <?php require __DIR__ . '/../layout/header.php'; ?>

    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>

        <main class="content">
            <div class="title" style="margin-bottom: 35px;">
                <h1 style="font-weight: 700; color: var(--primary-blue); font-size: 2rem; letter-spacing: -0.025em;">Centro de Ayuda</h1>

            </div>

            <div class="help-container">
                <!-- Navegación Lateral -->
                <aside class="help-sidebar">
                    <div class="sidebar-title">Guías de Usuario</div>
                    <nav>
                        <a href="javascript:void(0)" class="nav-link active" onclick="showSection('inicio')">
                            <i class="bi bi-house-door"></i> Inicio
                        </a>
                        <a href="javascript:void(0)" class="nav-link" onclick="showSection('asistencia')">
                            <i class="bi bi-calendar-check"></i> Marcar Asistencia
                        </a>
                        <a href="javascript:void(0)" class="nav-link" onclick="showSection('justificaciones')">
                            <i class="bi bi-file-earmark-text"></i> Justificaciones
                        </a>
                        <a href="javascript:void(0)" class="nav-link" onclick="showSection('historial')">
                            <i class="bi bi-clock-history"></i> Reportes y Historial
                        </a>
                        <div class="sidebar-title" style="margin-top: 20px;">Soporte</div>
                        <a href="javascript:void(0)" class="nav-link" onclick="showSection('faq')">
                            <i class="bi bi-question-circle"></i> Preguntas Frecuentes
                        </a>
                    </nav>
                </aside>

                <!-- Área de Contenido -->
                <div class="help-main">
                    
                    <!-- SECCIÓN: INICIO -->
                    <section id="inicio" class="help-section active">
                        <h2><i class="bi bi-rocket-takeoff"></i> Bienvenido al Sistema AIA</h2>
                        <div class="info-bar">
                            <div class="info-card">
                                <i class="bi bi-geo-fill"></i>
                                <h4>Geolocalización</h4>
                            </div>
                            <div class="info-card">
                                <i class="bi bi-shield-check"></i>
                                <h4>Datos Seguros</h4>
                            </div>
                            <div class="info-card">
                                <i class="bi bi-phone"></i>
                                <h4>Acceso Móvil</h4>
                            </div>
                        </div>
                        <div class="guide-card">
                            <h3>Resumen General</h3>
                            <p>El sistema AIA permite registrar tu jornada laboral de forma precisa utilizando herramientas de geolocalización. Asegúrate de tener activado el GPS en tu dispositivo para un registro exitoso.</p>
                        </div>
                    </section>

                    <!-- SECCIÓN: ASISTENCIA -->
                    <section id="asistencia" class="help-section">
                        <h2><i class="bi bi-calendar-check"></i> Cómo Marcar Asistencia</h2>
                        
                        <div class="guide-step">
                            <div class="step-number">1</div>
                            <div class="step-content">
                                <h3>Accede al Dashboard</h3>
                                <p>Desde tu panel principal, ubica la tarjeta "Marcar Asistencia".</p>
                            </div>
                        </div>

                        <div class="guide-step">
                            <div class="step-number">2</div>
                            <div class="step-content">
                                <h3>Permite Ubicación</h3>
                                <p>El navegador te solicitará acceso a tu ubicación. Haz clic en "Permitir" para que el sistema valide que te encuentras en la zona del proyecto asignado.</p>
                            </div>
                        </div>

                        <div class="guide-step">
                            <div class="step-number">3</div>
                            <div class="step-content">
                                <h3>Registra Entrada / Salida</h3>
                                <p>Haz clic en el botón verde para "Marcar Entrada" al iniciar tu turno, o en el azul para "Marcar Salida" al finalizar.</p>
                            </div>
                        </div>

                        <div class="guide-card" style="border-color: #f59e0b; background: #fffbeb;">
                            <h3 style="color: #92400e;"><i class="bi bi-exclamation-triangle"></i> Importante</h3>
                            <p style="color: #92400e;">Si te encuentras fuera del radio permitido de tu proyecto, el sistema no permitirá el registro y mostrará un aviso.</p>
                        </div>
                    </section>

                    <!-- SECCIÓN: JUSTIFICACIONES -->
                    <section id="justificaciones" class="help-section">
                        <h2><i class="bi bi-file-earmark-text"></i> Gestión de Justificaciones</h2>
                        <p style="color: var(--text-muted); margin-bottom: 25px;">Si tuviste una tardanza o falta, puedes justificarla adjuntando una evidencia válida.</p>

                        <div class="guide-step">
                            <div class="step-number">1</div>
                            <div class="step-content">
                                <h3>Menú Justificar</h3>
                                <p>Ingresa a "Justificar Asistencia" desde el menú lateral.</p>
                            </div>
                        </div>

                        <div class="guide-step">
                            <div class="step-number">2</div>
                            <div class="step-content">
                                <h3>Selecciona el Registro</h3>
                                <p>Verás una lista de tus registros pendientes de justificar. Selecciona el que desees tramitar.</p>
                            </div>
                        </div>

                        <div class="guide-step">
                            <div class="step-number">3</div>
                            <div class="step-content">
                                <h3>Adjunta Evidencia</h3>
                                <p>Explica el motivo y sube un archivo (PDF, JPG, PNG). Puede ser un certificado médico, foto de incidente, etc.</p>
                            </div>
                        </div>
                    </section>

                    <!-- SECCIÓN: HISTORIAL -->
                    <section id="historial" class="help-section">
                        <h2><i class="bi bi-clock-history"></i> Tus Reportes</h2>
                        <div class="guide-card">
                            <p>Puedes consultar todos tus registros históricos desde "Historial de Asistencias". Filtra por rango de fechas para ver tu puntualidad, tardanzas o faltas justificadas.</p>
                        </div>
                    </section>

                    <!-- SECCIÓN: FAQ -->
                    <section id="faq" class="help-section">
                        <h2><i class="bi bi-question-circle"></i> Preguntas Frecuentes</h2>
                        
                        <div class="faq-item">
                            <button class="faq-question">
                                ¿Qué hago si olvidé marcar mi salida?
                                <i class="bi bi-chevron-down"></i>
                            </button>
                            <div class="faq-answer">
                                <p>Debes comunicarte de inmediato con tu supervisor o encargado de oficina para que realicen la corrección manual o justifiques la incidencia al día siguiente.</p>
                            </div>
                        </div>

                        <div class="faq-item">
                            <button class="faq-question">
                                El sistema dice que estoy fuera de zona pero estoy en obra.
                                <i class="bi bi-chevron-down"></i>
                            </button>
                            <div class="faq-answer">
                                <p>Esto puede deberse a interferencias en el GPS. Intenta salir a un espacio abierto, refresca la página y asegúrate de que el GPS de tu celular esté en modo "Alta Precisión".</p>
                            </div>
                        </div>

                        <div class="faq-item">
                            <button class="faq-question">
                                ¿Cómo sé si mi justificación fue aprobada?
                                <i class="bi bi-chevron-down"></i>
                            </button>
                            <div class="faq-answer">
                                <p>En el módulo de justificaciones podrás ver el estado: "Pendiente", "Aprobado" o "Rechazado". Una vez aprobada, el estado de tu asistencia cambiará automáticamente a "Justificada".</p>
                            </div>
                        </div>
                    </section>

                </div>
            </div>
        </main>
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>

    <script>
        function showSection(sectionId) {
            // Actualizar pestañas sidebar
            document.querySelectorAll('.nav-link').forEach(link => {
                link.classList.remove('active');
                if(link.getAttribute('onclick').includes(sectionId)) {
                    link.classList.add('active');
                }
            });

            // Actualizar contenido principal
            document.querySelectorAll('.help-section').forEach(section => {
                section.classList.remove('active');
            });
            document.getElementById(sectionId).classList.add('active');

            // Scroll suave
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        // Lógica de Acordeón
        document.querySelectorAll('.faq-question').forEach(button => {
            button.addEventListener('click', () => {
                const answer = button.nextElementSibling;
                const icon = button.querySelector('i');
                
                // Cerrar otros
                document.querySelectorAll('.faq-answer').forEach(ans => {
                    if(ans !== answer) {
                        ans.classList.remove('open');
                        ans.previousElementSibling.querySelector('i').classList.replace('bi-chevron-up', 'bi-chevron-down');
                    }
                });

                // Alternar actual
                answer.classList.toggle('open');
                if(answer.classList.contains('open')) {
                    icon.classList.replace('bi-chevron-down', 'bi-chevron-up');
                } else {
                    icon.classList.replace('bi-chevron-up', 'bi-chevron-down');
                }
            });
        });
    </script>
</body>

</html>
