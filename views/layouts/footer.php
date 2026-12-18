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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script src="https://cdn.sheetjs.com/xlsx-0.19.3/package/dist/xlsx.full.min.js"></script>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

<!-- Chart.js fijado a 4.x: barras que crecen desde la base y arcos de dona/medidor animados -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>

<script src="../../assets/js/main.js"></script>
<script src="../../assets/js/dashboard-ui.js"></script>

</body>

</html>