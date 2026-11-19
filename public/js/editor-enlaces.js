/**
 * Diálogo de enlaces para los editores TinyMCE de informes.
 *
 * Pide siempre la URL de la página y el texto a mostrar, abre el enlace en una
 * ventana nueva y no incluye el campo "título".
 */
(function (global) {
    'use strict';

    function normalizarUrl(valor) {
        const url = String(valor || '').trim();
        if (url === '' || url.startsWith('#') || url.startsWith('/')) {
            return url;
        }
        if (/^[a-z][a-z0-9+.-]*:/i.test(url)) {
            return url;
        }
        return 'https://' + url;
    }

    function abrirDialogo(editor) {
        if (!editor) return;

        const enlaceExistente = editor.dom.getParent(editor.selection.getNode(), 'a[href]');
        const textoSeleccionado = String(editor.selection.getContent({ format: 'text' }) || '').trim();

        editor.windowManager.open({
            title: enlaceExistente ? 'Editar enlace' : 'Insertar enlace',
            body: {
                type: 'panel',
                items: [
                    {
                        type: 'input',
                        name: 'url',
                        label: 'URL de la página',
                        placeholder: 'https://ejemplo.com/pagina'
                    },
                    {
                        type: 'input',
                        name: 'texto',
                        label: 'Texto a mostrar',
                        placeholder: 'Texto del enlace'
                    }
                ]
            },
            initialData: {
                url: enlaceExistente ? String(enlaceExistente.getAttribute('href') || '') : '',
                texto: enlaceExistente
                    ? String(enlaceExistente.textContent || '').trim()
                    : textoSeleccionado
            },
            buttons: [
                { type: 'cancel', text: 'Cancelar' },
                {
                    type: 'submit',
                    text: enlaceExistente ? 'Guardar enlace' : 'Insertar enlace',
                    buttonType: 'primary'
                }
            ],
            onSubmit: function (api) {
                const datos = api.getData();
                const url = normalizarUrl(datos.url);
                const texto = String(datos.texto || '').trim();

                if (url === '') {
                    alert('Indique la URL de la página.');
                    return;
                }
                if (texto === '') {
                    alert('Indique el texto que se mostrará en el enlace.');
                    return;
                }

                editor.undoManager.transact(function () {
                    if (enlaceExistente) {
                        editor.dom.setAttribs(enlaceExistente, {
                            href: url,
                            target: '_blank',
                            rel: 'noopener noreferrer'
                        });
                        enlaceExistente.textContent = texto;
                        return;
                    }

                    const nuevoEnlace = editor.dom.create('a', {
                        href: url,
                        target: '_blank',
                        rel: 'noopener noreferrer'
                    });
                    nuevoEnlace.textContent = texto;
                    editor.insertContent(nuevoEnlace.outerHTML);
                });

                editor.save();
                api.close();
            }
        });
    }

    function registrarBoton(editor) {
        if (!editor || !editor.ui || !editor.ui.registry) return;

        editor.ui.registry.addButton('insertarEnlace', {
            icon: 'link',
            tooltip: 'Insertar o editar enlace',
            onAction: function () {
                abrirDialogo(editor);
            }
        });
    }

    global.AiaEditorEnlaces = {
        abrirDialogo: abrirDialogo,
        registrarBoton: registrarBoton
    };
})(window);
