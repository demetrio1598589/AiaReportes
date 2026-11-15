/**
 * Autocierre de avisos temporales (.aia-alert).
 *
 * Los mensajes de revisión/validación ("Observación cerrada correctamente.",
 * "Observación marcada como subsanada.", errores, etc.) se muestran durante
 * 1 minuto y luego se ocultan con un fade suave.
 * Al cerrar también se limpian los parámetros del aviso en la URL para que
 * una recarga no vuelva a mostrarlo.
 *
 * Uso: incluir con <script onload="aiaAutoCerrarAlertas()"> o llamarla
 * directamente; se puede invocar varias veces, los avisos ya procesados se ignoran.
 */
function aiaAutoCerrarAlertas(duracionMs) {
    var MILISAGUINTEGUTOS = 60000;
    var avisos = document.querySelectorAll('.aia-alert');

    avisos.forEach(function (aviso) {
        if (aviso.dataset.autocierre) return;
        aviso.dataset.autocierre = '1';

        setTimeout(function () {
            aviso.style.transition = 'opacity .5s ease';
            aviso.style.opacity = '0';
            setTimeout(function () {
                aviso.remove();
                limpiarParametrosAviso();
            }, 500);
        }, duracionMs || MILISAGUINTEGUTOS);
    });
}

function limpiarParametrosAviso() {
    if (!window.history || !history.replaceState) return;

    var url = new URL(window.location.href);
    var cambio = false;
    ['revision_ok', 'revision_error', 'version_ok', 'error'].forEach(function (parametro) {
        if (url.searchParams.has(parametro)) {
            url.searchParams.delete(parametro);
            cambio = true;
        }
    });

    if (cambio) {
        history.replaceState(null, '', url.toString());
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () {
        aiaAutoCerrarAlertas();
    });
} else {
    aiaAutoCerrarAlertas();
}
