<?php
/**
 * Editor único del informe diario (P5 - revisión).
 *
 * Un solo documento WYSIWYG: las actividades son títulos dentro del texto y
 * las fotos se insertan en el flujo. Las imágenes se suben al endpoint propio
 * `informes/subirImagenEditor`; la cámara del equipo usa getUserMedia y, si no
 * está disponible, se recurre al input con `capture` del dispositivo.
 *
 * Requiere: $data (informe) y $esEditable.
 */

$contenidoHtml = (string) ($data['contenido_html'] ?? '');
$versionEditor = max(1, (int) ($data['version_actual'] ?? 1));
$actualizadoEn = $data['contenido_actualizado_en'] ?? null;
$actualizadoTexto = '';
if (!empty($actualizadoEn)) {
    $marca = strtotime((string) $actualizadoEn);
    if ($marca !== false) {
        $actualizadoTexto = date('d/m/Y H:i', $marca);
    }
}
?>
<div class="informe-editor documento-unico" data-informe-id="<?= (int) ($data['id_informe'] ?? 0) ?>">
    <div class="informe-editor-header">
        <div class="documento-titulo">
            <h3>Documento del informe</h3>
            <span class="documento-hint">Redacte el informe completo. Use títulos para cada actividad e inserte las
                fotos dentro del texto.</span>
        </div>
        <div class="documento-badges">
            <span class="version-badge">Versión actual: v<?= $versionEditor ?></span>
            <?php if ($actualizadoTexto !== ''): ?>
                <span class="documento-fecha">Editado: <?= htmlspecialchars($actualizadoTexto) ?></span>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($esEditable): ?>
        <div class="editor-acciones" role="toolbar" aria-label="Acciones del documento">
            <button type="button" class="btn-editor" id="doc-insertar-actividad">➕ Insertar actividad</button>
            <button type="button" class="btn-editor" id="doc-insertar-imagen">🖼 Insertar imagen</button>
            <button type="button" class="btn-editor" id="doc-tomar-foto">📷 Tomar foto</button>
            <span class="editor-ayuda-inline">También puede arrastrar o pegar imágenes dentro del editor.</span>
        </div>

        <input type="file" id="doc-input-imagen" accept="image/*" hidden>
        <input type="file" id="doc-input-camara" accept="image/*" capture="environment" hidden>

        <textarea name="contenido_html" id="contenido_html"
            rows="18"><?= htmlspecialchars($contenidoHtml, ENT_QUOTES, 'UTF-8') ?></textarea>
    <?php else: ?>
        <div class="informe-html"><?= $contenidoHtml ?></div>
    <?php endif; ?>
</div>

<?php if ($esEditable): ?>
    <div id="doc-camara-modal" class="doc-camara-modal" role="dialog" aria-modal="true"
        aria-labelledby="doc-camara-titulo" aria-hidden="true">
        <div class="doc-camara-card">
            <h3 id="doc-camara-titulo">Tomar foto para el informe</h3>
            <video id="doc-camara-video" autoplay playsinline muted></video>
            <div class="doc-camara-acciones">
                <button type="button" class="btn-send" id="doc-camara-capturar" hidden>📸 Usar esta foto</button>
                <button type="button" class="btn-save" id="doc-camara-respaldo" hidden>📱 Cámara del dispositivo</button>
                <button type="button" class="btn-save" id="doc-camara-cerrar">Cancelar</button>
            </div>
            <p id="doc-camara-estado" class="doc-camara-estado"></p>
        </div>
    </div>

    <script src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/vendor/tinymce/tinymce.min.js"></script>
    <script src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/editor-enlaces.js?v=20261118"></script>
    <script>
        (function () {
            'use strict';

            const URL_SUBIDA = '<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>index.php?uri=informes/subirImagenEditor';
            const TINYMCE_ES = '<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/vendor/tinymce/langs/es.js';
            const modal = document.getElementById('doc-camara-modal');
            const video = document.getElementById('doc-camara-video');
            const estado = document.getElementById('doc-camara-estado');
            const btnCapturar = document.getElementById('doc-camara-capturar');
            const btnRespaldo = document.getElementById('doc-camara-respaldo');
            const btnCerrar = document.getElementById('doc-camara-cerrar');
            const inputImagen = document.getElementById('doc-input-imagen');
            const inputCamara = document.getElementById('doc-input-camara');
            const btnActividad = document.getElementById('doc-insertar-actividad');
            const btnInsertarImagen = document.getElementById('doc-insertar-imagen');
            const btnTomarFoto = document.getElementById('doc-tomar-foto');
            let stream = null;
            let contenidoInicial = null;
            let guardando = false;
            const MENSAJE_CAMBIOS = 'Tiene cambios sin guardar en el informe. Si sale de esta página, se perderán.';

            function editor() {
                return window.tinymce ? window.tinymce.get('contenido_html') : null;
            }

            function hayCambiosSinGuardar() {
                const ed = editor();
                if (!ed || contenidoInicial === null) return false;
                return ed.getContent() !== contenidoInicial;
            }

            function insertarHtml(html) {
                const ed = editor();
                if (!ed) return;
                ed.insertContent(html);
                ed.save();
                ed.focus();
            }

            function escaparHtml(valor) {
                return String(valor == null ? '' : valor)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }

            function urlImagenValida(valor) {
                const url = String(valor == null ? '' : valor).trim();
                if (!url) return false;
                const plano = url.replace(/[\x00-\x20]+/g, '').toLowerCase();
                if (plano.indexOf('data:') === 0) {
                    return plano.indexOf('data:image/') === 0;
                }
                return !/^(javascript|vbscript|file):/.test(plano);
            }

            function insertarFigura(url, alt, pie) {
                let html = '<figure><img src="' + escaparHtml(url.trim()) + '" alt="'
                    + escaparHtml((alt || '').trim() || 'Imagen del informe') + '" loading="lazy">';
                if ((pie || '').trim() !== '') {
                    html += '<figcaption>' + escaparHtml(pie.trim()) + '</figcaption>';
                }
                html += '</figure><p><br></p>';
                insertarHtml(html);
            }

            function abrirDialogoImagenUrl() {
                const ed = editor();
                if (!ed) return;

                ed.windowManager.open({
                    title: 'Insertar imagen desde URL',
                    size: 'normal',
                    body: {
                        type: 'panel',
                        items: [
                            {
                                type: 'input',
                                name: 'url',
                                label: 'URL de la imagen',
                                placeholder: 'https://ejemplo.com/imagen.jpg'
                            },
                            {
                                type: 'input',
                                name: 'alt',
                                label: 'Texto alternativo',
                                placeholder: 'Describa brevemente la imagen'
                            },
                            {
                                type: 'input',
                                name: 'pie',
                                label: 'Pie de foto (opcional)',
                                placeholder: 'Texto que aparecerá debajo de la imagen'
                            }
                        ]
                    },
                    buttons: [
                        { type: 'cancel', text: 'Cancelar' },
                        { type: 'submit', text: 'Insertar imagen', primary: true }
                    ],
                    initialData: { url: '', alt: '', pie: '' },
                    onSubmit: function (api) {
                        const datos = api.getData();
                        if (!urlImagenValida(datos.url)) {
                            ed.notificationManager.open({
                                text: 'Ingrese una URL de imagen válida.',
                                type: 'error'
                            });
                            return;
                        }
                        insertarFigura(datos.url, datos.alt, datos.pie);
                        api.close();
                    }
                });
            }

            function comprimirImagen(archivo) {
                return new Promise(function (resolve) {
                    if (!archivo.type || !archivo.type.startsWith('image/') || archivo.type === 'image/gif') {
                        resolve(archivo);
                        return;
                    }
                    const lector = new FileReader();
                    lector.onload = function (evento) {
                        const imagen = new Image();
                        imagen.onload = function () {
                            const MAX = 1600;
                            let ancho = imagen.width;
                            let alto = imagen.height;
                            if (ancho > MAX || alto > MAX) {
                                if (ancho > alto) {
                                    alto = Math.round(alto * MAX / ancho);
                                    ancho = MAX;
                                } else {
                                    ancho = Math.round(ancho * MAX / alto);
                                    alto = MAX;
                                }
                            }
                            const lienzo = document.createElement('canvas');
                            lienzo.width = ancho;
                            lienzo.height = alto;
                            const ctx = lienzo.getContext('2d');
                            ctx.fillStyle = '#ffffff';
                            ctx.fillRect(0, 0, ancho, alto);
                            ctx.drawImage(imagen, 0, 0, ancho, alto);
                            lienzo.toBlob(function (blob) {
                                if (!blob) {
                                    resolve(archivo);
                                    return;
                                }
                                const nombre = (archivo.name || 'imagen').replace(/\.[^.]+$/, '') + '.jpg';
                                resolve(new File([blob], nombre, { type: 'image/jpeg' }));
                            }, 'image/jpeg', 0.85);
                        };
                        imagen.onerror = function () { resolve(archivo); };
                        imagen.src = evento.target.result;
                    };
                    lector.onerror = function () { resolve(archivo); };
                    lector.readAsDataURL(archivo);
                });
            }

            async function subirImagen(archivo) {
                const comprimida = await comprimirImagen(archivo);
                const datos = new FormData();
                datos.append('file', comprimida, comprimida.name || 'imagen.jpg');

                const respuesta = await fetch(URL_SUBIDA, {
                    method: 'POST',
                    body: datos,
                    credentials: 'same-origin',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });

                let cuerpo = {};
                try {
                    cuerpo = await respuesta.json();
                } catch (error) {
                    cuerpo = {};
                }

                if (!respuesta.ok || !cuerpo.location) {
                    throw new Error(cuerpo.error || 'No se pudo subir la imagen.');
                }
                return cuerpo.location;
            }

            async function subirEInsertar(archivo) {
                try {
                    const ruta = await subirImagen(archivo);
                    insertarHtml('<p><img src="' + ruta + '" alt="Imagen del informe" loading="lazy"></p><p><br></p>');
                } catch (error) {
                    console.error('Error al subir la imagen:', error);
                    alert(error.message);
                }
            }

            function cerrarCamara() {
                if (modal) {
                    modal.classList.remove('is-open');
                    modal.setAttribute('aria-hidden', 'true');
                }
                if (stream) {
                    stream.getTracks().forEach(function (track) { track.stop(); });
                    stream = null;
                }
                if (video) {
                    video.srcObject = null;
                }
            }

            async function abrirCamara() {
                if (!modal || !video) return;

                modal.classList.add('is-open');
                modal.setAttribute('aria-hidden', 'false');
                video.hidden = false;
                if (btnCapturar) btnCapturar.hidden = true;
                if (btnRespaldo) btnRespaldo.hidden = true;
                if (estado) estado.textContent = 'Solicitando permiso de cámara...';

                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    mostrarRespaldo('Este navegador no permite abrir la cámara desde aquí.');
                    return;
                }

                try {
                    stream = await navigator.mediaDevices.getUserMedia({
                        video: { facingMode: { ideal: 'environment' } },
                        audio: false
                    });
                    video.srcObject = stream;
                    try { await video.play(); } catch (error) { /* el navegador puede requerir toque */ }
                    if (btnCapturar) btnCapturar.hidden = false;
                    if (estado) estado.textContent = 'Encuadre la foto y pulse “Usar esta foto”.';
                } catch (error) {
                    console.warn('No se pudo abrir la cámara del equipo:', error);
                    mostrarRespaldo('No se pudo abrir la cámara del equipo. Use la cámara del dispositivo.');
                }
            }

            function mostrarRespaldo(mensaje) {
                if (video) video.hidden = true;
                if (btnCapturar) btnCapturar.hidden = true;
                if (btnRespaldo) btnRespaldo.hidden = false;
                if (estado) estado.textContent = mensaje;
            }

            async function capturarFoto() {
                if (!video || !stream || !video.videoWidth) {
                    if (estado) estado.textContent = 'La cámara aún no está lista.';
                    return;
                }

                const lienzo = document.createElement('canvas');
                lienzo.width = video.videoWidth;
                lienzo.height = video.videoHeight;
                lienzo.getContext('2d').drawImage(video, 0, 0, lienzo.width, lienzo.height);

                const blob = await new Promise(function (resolve) {
                    lienzo.toBlob(resolve, 'image/jpeg', 0.92);
                });
                if (!blob) {
                    if (estado) estado.textContent = 'No se pudo capturar la foto.';
                    return;
                }

                const archivo = new File([blob], 'foto_' + Date.now() + '.jpg', { type: 'image/jpeg' });
                cerrarCamara();
                await subirEInsertar(archivo);
            }

            function iniciarEditor() {
                if (!window.tinymce) return;

                window.tinymce.init({
                    selector: '#contenido_html',
                    license_key: 'gpl',
                    language: 'es',
                    language_url: TINYMCE_ES,
                    height: 560,
                    min_height: 420,
                    menubar: false,
                    toolbar_mode: 'sliding',
                    branding: false,
                    promotion: false,
                    plugins: 'lists link table image code fullscreen autolink',
                    toolbar: 'undo redo | blocks | bold italic underline | bullist numlist | alignleft aligncenter alignright | insertarEnlace table insertarImagen | removeformat code fullscreen',
                    link_title: false,
                    link_default_target: '_blank',
                    block_formats: 'Párrafo=p; Título 3=h3; Título 4=h4',
                    placeholder: 'Redacte aquí el informe del día. Use “Insertar actividad” para ordenar el documento.',
                    content_style: 'body { font-family: "Segoe UI", Arial, sans-serif; font-size: 15px; color: #1f2937; line-height: 1.65; } h3 { margin-top: 1.3em; } table { border-collapse: collapse; width: 100%; } td, th { border: 1px solid #cbd5e1; padding: 6px; } img { max-width: 100%; height: auto; border-radius: 6px; } figure { margin: 14px 0; } figcaption { color: #64748b; font-size: 0.9em; }',
                    paste_data_images: true,
                    automatic_uploads: true,
                    images_upload_url: URL_SUBIDA,
                    images_upload_credentials: true,
                    images_upload_handler: function (blobInfo, progress) {
                        return new Promise(function (resolve, reject) {
                            subirImagen(blobInfo.blob()).then(function (ruta) {
                                if (progress) progress(100);
                                resolve({ location: ruta });
                            }).catch(function (error) {
                                reject({ message: error.message, remove: true });
                            });
                        });
                    },
                    convert_urls: false,
                    setup: function (ed) {
                        // Guarda el contenido inicial para detectar cambios sin guardar.
                        ed.on('init', function () {
                            contenidoInicial = ed.getContent();
                        });

                        if (window.AiaEditorEnlaces) {
                            window.AiaEditorEnlaces.registrarBoton(ed);
                            ed.addShortcut('Meta+K', 'Insertar o editar enlace', function () {
                                window.AiaEditorEnlaces.abrirDialogo(ed);
                            });
                        }

                        // Botón de imagen: por defecto abre el archivo del equipo.
                        // El menú desplegable permite insertar una imagen por URL.
                        ed.ui.registry.addSplitButton('insertarImagen', {
                            icon: 'image',
                            tooltip: 'Insertar imagen',
                            fetch: function (callback) {
                                callback([
                                    { type: 'choiceitem', text: 'Subir desde el equipo', value: 'archivo' },
                                    { type: 'choiceitem', text: 'Desde una URL', value: 'url' }
                                ]);
                            },
                            onAction: function () {
                                if (inputImagen) inputImagen.click();
                            },
                            onItemAction: function (_boton, valor) {
                                if (valor === 'url') {
                                    abrirDialogoImagenUrl();
                                } else if (inputImagen) {
                                    inputImagen.click();
                                }
                            }
                        });

                        ed.on('change', function () {
                            ed.save();
                        });
                    }
                });
            }

            if (btnActividad) {
                btnActividad.addEventListener('click', function () {
                    const ed = editor();
                    if (!ed) return;
                    const contenido = ed.getContent();
                    const total = (contenido.match(/<h3[^>]*>\s*Actividad/gi) || []).length + 1;
                    ed.insertContent('<h3>Actividad ' + total + '</h3><p><br></p>');
                    ed.save();
                    ed.focus();
                });
            }

            if (btnInsertarImagen && inputImagen) {
                btnInsertarImagen.addEventListener('click', function () { inputImagen.click(); });
            }

            if (inputImagen) {
                inputImagen.addEventListener('change', function () {
                    const archivo = inputImagen.files && inputImagen.files[0];
                    inputImagen.value = '';
                    if (archivo) subirEInsertar(archivo);
                });
            }

            if (btnTomarFoto) {
                btnTomarFoto.addEventListener('click', abrirCamara);
            }

            if (btnRespaldo && inputCamara) {
                btnRespaldo.addEventListener('click', function () {
                    cerrarCamara();
                    inputCamara.click();
                });
            }

            if (inputCamara) {
                inputCamara.addEventListener('change', function () {
                    const archivo = inputCamara.files && inputCamara.files[0];
                    inputCamara.value = '';
                    if (archivo) subirEInsertar(archivo);
                });
            }

            if (btnCapturar) btnCapturar.addEventListener('click', capturarFoto);
            if (btnCerrar) btnCerrar.addEventListener('click', cerrarCamara);

            if (modal) {
                modal.addEventListener('click', function (evento) {
                    if (evento.target === modal) cerrarCamara();
                });
            }

            document.addEventListener('keydown', function (evento) {
                if (evento.key === 'Escape' && modal && modal.classList.contains('is-open')) {
                    cerrarCamara();
                }
            });

            const formulario = document.getElementById('form-informe');
            if (formulario) {
                formulario.addEventListener('submit', function (evento) {
                    if (window.tinymce) window.tinymce.triggerSave();
                    // Si el envío no fue cancelado por otra validación, ya se está guardando.
                    window.setTimeout(function () {
                        if (!evento.defaultPrevented) guardando = true;
                    }, 0);
                });
            }

            // Aviso al cerrar o recargar la pestaña con cambios sin guardar.
            window.addEventListener('beforeunload', function (evento) {
                if (guardando || !hayCambiosSinGuardar()) return;
                evento.preventDefault();
                evento.returnValue = '';
            });

            // Aviso al pulsar enlaces internos (días, semanas, menú, ayuda, etc.).
            document.addEventListener('click', function (evento) {
                if (evento.defaultPrevented || evento.button !== 0 || evento.metaKey || evento.ctrlKey
                    || evento.shiftKey || evento.altKey) {
                    return;
                }
                const enlace = evento.target && evento.target.closest ? evento.target.closest('a[href]') : null;
                if (!enlace) return;
                const destino = enlace.getAttribute('href') || '';
                if (!destino || destino.charAt(0) === '#' || /^(javascript|mailto|tel):/i.test(destino)) return;
                if (enlace.target && enlace.target !== '' && enlace.target !== '_self') return;
                if (!hayCambiosSinGuardar()) return;
                if (!window.confirm(MENSAJE_CAMBIOS)) {
                    evento.preventDefault();
                    evento.stopPropagation();
                }
            }, true);

            // Aviso al enviar otros formularios de la página (buscador de días, generación, etc.).
            document.addEventListener('submit', function (evento) {
                const destino = evento.target;
                if (!destino || destino.id === 'form-informe') return;
                if (!hayCambiosSinGuardar()) return;
                if (!window.confirm(MENSAJE_CAMBIOS)) {
                    evento.preventDefault();
                    evento.stopPropagation();
                }
            }, true);

            document.addEventListener('DOMContentLoaded', iniciarEditor);
        })();
    </script>
<?php endif; ?>
