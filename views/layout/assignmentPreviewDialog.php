<dialog class="company-assignment-dialog" id="company-assignment-dialog"
    data-endpoint="<?= htmlspecialchars(BASE_PATH . 'index.php?uri=adminEmpresa/personalAsignado', ENT_QUOTES, 'UTF-8') ?>"
    data-user-edit-url="<?= htmlspecialchars(BASE_PATH . 'index.php?uri=adminUsuarios/altaUsuario', ENT_QUOTES, 'UTF-8') ?>"
    aria-labelledby="company-assignment-title">
    <header class="company-assignment-dialog__head">
        <div>
            <h2 id="company-assignment-title">Personal asignado</h2>
            <p data-assignment-description>Consulta las asignaciones del personal.</p>
        </div>
        <button type="button" class="company-assignment-dialog__close" data-assignment-close
            aria-label="Cerrar ventana">&times;</button>
    </header>
    <div class="company-assignment-dialog__body" data-assignment-results aria-live="polite" role="status">
        <p class="company-assignment-state">Selecciona un área, cargo o proyecto para consultar su personal.</p>
    </div>
</dialog>
