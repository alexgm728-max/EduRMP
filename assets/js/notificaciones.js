/* assets/js/notificaciones.js */

document.addEventListener("DOMContentLoaded", function() {
    cargarNotificaciones();
});

function cargarNotificaciones() {
    const contenedor = document.getElementById('lista-notificaciones');
    const badge = document.getElementById('badge-notificaciones');
    const bellIcon = document.getElementById('bell-icon');

    if (!contenedor || !badge) return;

    fetch('../../controller/NotificacionesController.php')
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                const notificaciones = data.data;
                const leidas = JSON.parse(localStorage.getItem('notificaciones_leidas') || '[]');
                
                let nuevasCount = 0;
                let html = '';

                if (notificaciones.length === 0) {
                    contenedor.innerHTML = '<li class="dropdown-item text-center text-muted small py-3">Sin notificaciones recientes</li>';
                    badge.classList.add('d-none');
                    return;
                }

                notificaciones.forEach(notif => {
                    const esLeida = leidas.includes(notif.id);
                    if (!esLeida) nuevasCount++;

                    const bgClass = esLeida ? 'bg-white' : 'bg-light';
                    const textClass = esLeida ? 'text-muted' : 'fw-bold text-dark';
                    const iconOpacity = esLeida ? 'opacity-50' : '';

                    // AQUÍ ESTÁ LA CLAVE: Usamos el texto que ya viene del PHP
                    const fechaTexto = notif.fecha_texto || 'Reciente';

                    html += `
                        <li>
                            <a class="dropdown-item d-flex align-items-center p-3 border-bottom ${bgClass}" 
                               href="${notif.url}" 
                               onclick="marcarComoLeida('${notif.id}')">
                                
                                <div class="rounded-circle bg-${notif.color} bg-opacity-10 p-2 me-3 ${iconOpacity} d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                    <i class="fa-solid ${notif.icono} text-${notif.color}"></i>
                                </div>
                                
                                <div class="flex-grow-1">
                                    <div class="${textClass} small mb-1">${notif.titulo}</div>
                                    <div class="text-secondary small text-truncate" style="max-width: 200px;">${notif.texto}</div>
                                    <div class="text-muted" style="font-size: 0.75rem;">${fechaTexto}</div>
                                </div>
                                
                                ${!esLeida ? '<span class="badge bg-primary rounded-circle p-1 ms-2" style="font-size: 5px;"> </span>' : ''}
                            </a>
                        </li>
                    `;
                });

                html += `<li><a class="dropdown-item text-center small text-primary fw-bold py-2" href="#" onclick="marcarTodasLeidas(event)">Marcar todo como leído</a></li>`;
                contenedor.innerHTML = html;

                if (nuevasCount > 0) {
                    badge.innerText = nuevasCount > 9 ? '9+' : nuevasCount;
                    badge.classList.remove('d-none');
                    if(bellIcon) bellIcon.classList.add('fa-shake');
                } else {
                    badge.classList.add('d-none');
                    if(bellIcon) bellIcon.classList.remove('fa-shake');
                }
            }
        })
        .catch(err => console.error('Error cargando notificaciones:', err));
}

function marcarComoLeida(id) {
    const leidas = JSON.parse(localStorage.getItem('notificaciones_leidas') || '[]');
    if (!leidas.includes(id)) {
        leidas.push(id);
        localStorage.setItem('notificaciones_leidas', JSON.stringify(leidas));
    }
}

function marcarTodasLeidas(e) {
    e.preventDefault();
    e.stopPropagation();
    fetch('../../controller/NotificacionesController.php')
        .then(r => r.json())
        .then(data => {
            if(data.data) {
                const ids = data.data.map(n => n.id);
                const leidasViejas = JSON.parse(localStorage.getItem('notificaciones_leidas') || '[]');
                const nuevasLeidas = [...new Set([...leidasViejas, ...ids])];
                localStorage.setItem('notificaciones_leidas', JSON.stringify(nuevasLeidas));
                cargarNotificaciones();
            }
        });
}