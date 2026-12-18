</div>
</div>
<div class="fab-container">
    <div class="fab-options bg-body-tertiary" id="fabOptions">
        <h6 class="dropdown-header px-0 text-uppercase mb-2"><i class="fa-solid fa-eye"></i> Apariencia</h6>
        <div class="form-check form-switch mb-3">
            <input class="form-check-input" type="checkbox" id="darkModeSwitch">
            <label class="form-check-label small" for="darkModeSwitch">Modo Oscuro</label>
        </div>
        <label class="form-label small mb-1">Tamaño de texto:</label>
        <div class="btn-group w-100 btn-group-sm" role="group">
            <button type="button" class="btn btn-outline-secondary" onclick="changeFontSize('normal')">A</button>
            <button type="button" class="btn btn-outline-secondary" onclick="changeFontSize('lg')">A+</button>
            <button type="button" class="btn btn-outline-secondary" onclick="changeFontSize('xl')">A++</button>
        </div>
    </div>
    <button class="btn btn-primary rounded-circle shadow p-0 d-flex align-items-center justify-content-center"
        style="width: 50px; height: 50px;"
        onclick="toggleFab()">
        <i class="fa-solid fa-universal-access fa-lg"></i>
    </button>
</div>

<!-- 1) Interfaz del layout: se ejecuta ya (archivo pequeño) para que el contenido aparezca sin esperar a las librerías -->
<script src="../../assets/js/dashboard-ui.js"></script>

<!-- 2) Librerías con defer: se descargan en paralelo sin bloquear el pintado y quedan listas antes de DOMContentLoaded -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11" defer></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js" defer></script>
<script src="../../assets/js/main.js" defer></script>
<!-- XLSX y html2pdf (≈1.3 MB) ya no se cargan en todas las páginas: solo en las vistas que los usan -->

</body>

</html>