// Inicializar el mapa
let map;
let marker;
let radiusCircle;

document.addEventListener("DOMContentLoaded", function() {
    initMap();
});

function initMap() {
    // Si no hay contenedor de mapa en la vista actual, no inicializar
    if (!document.getElementById('map')) return;

    // Coordenadas por defecto (Puno, Perú)
    const defaultLocation = [-15.8402, -70.0219];
    
    // Crear mapa de Leaflet
    map = L.map('map').setView(defaultLocation, 15);
    
    // Capa de OpenStreetMap
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
        maxZoom: 19
    }).addTo(map);
    
    // Crear marcador inicial
    marker = L.marker(defaultLocation, {
        draggable: true
    }).addTo(map);
    
    // Evento cuando se arrastra el marcador
    marker.on('dragend', function(event) {
        const position = marker.getLatLng();
        updateCoordinates(position.lat, position.lng);
        getAddressFromLatLng(position.lat, position.lng);
    });
    
    // Evento click en el mapa
    map.on('click', function(event) {
        marker.setLatLng(event.latlng);
        updateCoordinates(event.latlng.lat, event.latlng.lng);
        getAddressFromLatLng(event.latlng.lat, event.latlng.lng);
    });
    
    // Cargar datos si es edición
    const proyectoId = document.getElementById('proyecto_id').value;
    if (proyectoId && proyectoId !== '') {
        loadProyectoData(proyectoId);
    }
}

// Actualizar campos de coordenadas
function updateCoordinates(lat, lng) {
    const latInput = document.getElementById('latitud_centro');
    const lngInput = document.getElementById('longitud_centro');
    if (latInput) latInput.value = parseFloat(lat).toFixed(8);
    if (lngInput) lngInput.value = parseFloat(lng).toFixed(8);
}

// Obtener dirección desde coordenadas usando Nominatim de OpenStreetMap
function getAddressFromLatLng(lat, lng) {
    fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}`)
        .then(response => response.json())
        .then(data => {
            if (data && data.display_name) {
                const addressInput = document.getElementById('ubicacion_nombre');
                if (addressInput) addressInput.value = data.display_name;
            }
        })
        .catch(error => console.error('Error al obtener la dirección:', error));
}

// Buscar dirección usando Nominatim
function searchAddress() {
    const address = document.getElementById('search_address').value;
    if (!address) return;
    
    fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(address)}`)
        .then(response => response.json())
        .then(data => {
            if (data && data.length > 0) {
                const lat = parseFloat(data[0].lat);
                const lng = parseFloat(data[0].lon);
                
                map.setView([lat, lng], 15);
                marker.setLatLng([lat, lng]);
                updateCoordinates(lat, lng);
                
                const addressInput = document.getElementById('ubicacion_nombre');
                if (addressInput) addressInput.value = data[0].display_name;
                
                updateRadiusCircle();
            } else {
                alert('No se encontró la dirección');
            }
        })
        .catch(error => console.error('Error al buscar la dirección:', error));
}

// Cargar datos del proyecto para editar
function loadProyectoData(id) {
    const basePath = window.BASE_PATH || '';
    fetch(`${basePath}/proyectos/get/${id}`)
        .then(response => response.json())
        .then(data => {
            if (data) {
                const nombreInput = document.getElementById('nombre_proyecto');
                const ubicacionInput = document.getElementById('ubicacion_nombre');
                const latInput = document.getElementById('latitud_centro');
                const lngInput = document.getElementById('longitud_centro');
                const radioInput = document.getElementById('radio_permitido_metros');
                const tipoSelect = document.getElementById('tipo_lugar');
                const estadoSelect = document.getElementById('estado_proyecto');
                const fechaInicio = document.getElementById('fecha_inicio');
                const fechaFin = document.getElementById('fecha_fin_estimada');
                
                if (nombreInput) nombreInput.value = data.nombre_proyecto;
                if (ubicacionInput) ubicacionInput.value = data.ubicacion_nombre;
                if (latInput) latInput.value = data.latitud_centro;
                if (lngInput) lngInput.value = data.longitud_centro;
                if (radioInput) radioInput.value = data.radio_permitido_metros;
                if (tipoSelect) tipoSelect.value = data.tipo_lugar;
                if (estadoSelect) estadoSelect.value = data.estado_proyecto;
                if (fechaInicio) fechaInicio.value = data.fecha_inicio || '';
                if (fechaFin) fechaFin.value = data.fecha_fin_estimada || '';
                
                // Centrar mapa en la ubicación del proyecto
                const location = [parseFloat(data.latitud_centro), parseFloat(data.longitud_centro)];
                map.setView(location, 16);
                marker.setLatLng(location);
                
                // Dibujar círculo de radio
                drawRadiusCircle(location, data.radio_permitido_metros);
            }
        })
        .catch(error => console.error('Error:', error));
}

// Dibujar círculo de radio
function drawRadiusCircle(center, radius) {
    if (radiusCircle) {
        map.removeLayer(radiusCircle);
    }
    
    radiusCircle = L.circle(center, {
        color: 'red',
        fillColor: '#f03',
        fillOpacity: 0.1,
        radius: parseFloat(radius) // En metros
    }).addTo(map);
}

// Actualizar círculo cuando cambia el radio
function updateRadiusCircle() {
    const radius = document.getElementById('radio_permitido_metros').value;
    const center = marker.getLatLng();
    if (radius && center && parseFloat(radius) > 0) {
        drawRadiusCircle([center.lat, center.lng], radius);
    } else if (radiusCircle) {
        map.removeLayer(radiusCircle);
        radiusCircle = null;
    }
}

// Validar formulario
function validateForm() {
    const nombre = document.getElementById('nombre_proyecto').value;
    const lat = document.getElementById('latitud_centro').value;
    const lng = document.getElementById('longitud_centro').value;
    const radio = document.getElementById('radio_permitido_metros').value;
    
    if (!nombre) {
        alert('El nombre del proyecto es requerido');
        return false;
    }
    if (!lat || !lng) {
        alert('La ubicación en el mapa es requerida');
        return false;
    }
    if (!radio || radio <= 0) {
        alert('El radio permitido debe ser mayor a 0 metros');
        return false;
    }
    return true;
}

// Confirmar eliminación
function confirmDelete(id, nombre) {
    if (confirm(`¿Está seguro de eliminar el proyecto "${nombre}"?`)) {
        const basePath = window.BASE_PATH || '';
        window.location.href = `${basePath}/proyectos/delete/${id}`;
    }
}

// Limpiar formulario y resetear entorno visual
function clearForm() {
    const proyectoId = document.getElementById('proyecto_id');
    const nombreInput = document.getElementById('nombre_proyecto');
    const ubicacionInput = document.getElementById('ubicacion_nombre');
    const latInput = document.getElementById('latitud_centro');
    const lngInput = document.getElementById('longitud_centro');
    const radioInput = document.getElementById('radio_permitido_metros');
    const tipoSelect = document.getElementById('tipo_lugar');
    const estadoSelect = document.getElementById('estado_proyecto');
    const fechaInicio = document.getElementById('fecha_inicio');
    const fechaFin = document.getElementById('fecha_fin_estimada');
    const searchAddressInput = document.getElementById('search_address');
    
    if (proyectoId) proyectoId.value = '';
    if (nombreInput) nombreInput.value = '';
    if (ubicacionInput) ubicacionInput.value = '';
    if (latInput) latInput.value = '';
    if (lngInput) lngInput.value = '';
    if (radioInput) radioInput.value = '50';
    if (tipoSelect) tipoSelect.value = 'Oficina';
    if (estadoSelect) estadoSelect.value = 'Activo';
    if (fechaInicio) fechaInicio.value = '';
    if (fechaFin) fechaFin.value = '';
    if (searchAddressInput) searchAddressInput.value = '';
    
    // Actualizar título del formulario
    const formTitle = document.getElementById('form-title');
    if (formTitle) formTitle.textContent = 'Nuevo Proyecto';
    
    // Resetear mapa a ubicación por defecto
    const defaultLocation = [-15.8402, -70.0219];
    if (map && marker) {
        map.setView(defaultLocation, 15);
        marker.setLatLng(defaultLocation);
        if (radiusCircle) {
            map.removeLayer(radiusCircle);
            radiusCircle = null;
        }
    }
}

// Hacer las funciones globales para ser accesibles desde el HTML
window.validateForm = validateForm;
window.confirmDelete = confirmDelete;
window.clearForm = clearForm;
window.searchAddress = searchAddress;
window.updateRadiusCircle = updateRadiusCircle;