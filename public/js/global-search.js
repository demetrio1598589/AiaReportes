const globalSearchForm = document.getElementById('globalSearchForm');
const globalSearchToggle = document.getElementById('globalSearchToggle');
const globalSearchInput = document.getElementById('globalSearchInput');
const globalSearchFilter = document.getElementById('globalSearchFilter');
const globalSearchFilterSummary = document.getElementById('globalSearchFilterSummary');
const globalSearchFilterValue = document.getElementById('globalSearchFilterValue');
const globalSearchType = document.getElementById('globalSearchType');

if (globalSearchFilter && globalSearchFilterSummary && globalSearchFilterValue && globalSearchType) {
    const updateGlobalSearchTypeLabel = () => {
        const selectedOption = globalSearchType.options[globalSearchType.selectedIndex];
        const selectedLabel = selectedOption ? selectedOption.textContent.trim() : 'Todo';
        globalSearchFilterValue.textContent = selectedLabel;
        globalSearchFilterSummary.setAttribute('aria-label', `Tipo de búsqueda: ${selectedLabel}`);
    };

    globalSearchType.addEventListener('change', () => {
        updateGlobalSearchTypeLabel();
        globalSearchFilter.open = false;
    });

    updateGlobalSearchTypeLabel();
}

if (globalSearchForm && globalSearchToggle && globalSearchInput) {
    const closeGlobalSearch = () => {
        globalSearchForm.classList.remove('is-expanded');
        globalSearchToggle.setAttribute('aria-expanded', 'false');
        globalSearchToggle.setAttribute('aria-label', 'Abrir búsqueda');
    };

    globalSearchToggle.addEventListener('click', () => {
        const expanded = globalSearchForm.classList.toggle('is-expanded');
        globalSearchToggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        globalSearchToggle.setAttribute('aria-label', expanded ? 'Cerrar búsqueda' : 'Abrir búsqueda');
        if (expanded) {
            globalSearchInput.focus();
        }
    });

    document.addEventListener('click', (event) => {
        if (!globalSearchForm.contains(event.target)) {
            if (globalSearchFilter) {
                globalSearchFilter.open = false;
            }
            closeGlobalSearch();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && globalSearchFilter && globalSearchFilter.open) {
            globalSearchFilter.open = false;
            globalSearchFilterSummary.focus();
            return;
        }
        if (event.key === 'Escape' && globalSearchForm.classList.contains('is-expanded')) {
            closeGlobalSearch();
            globalSearchToggle.focus();
        }
    });
}
