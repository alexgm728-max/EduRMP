<?php
require_once __DIR__ . '/../../config/seguridad.php';
// views/admin/reconocimientos.php
// Dirección / Admin: otorga reconocimientos personalizados (Esfuerzo, Compañerismo...) y los imprime en PDF.
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['id_usuario']) || !in_array((int)($_SESSION['id_rol'] ?? 0), [1, 4], true)) {
    header("Location: ../../index.php?error=acceso_denegado");
    exit();
}
require_once '../../models/Usuario.php';
require_once '../../models/Reconocimiento.php';

$grupos = (new Usuario())->obtenerGrupos();
$otorgados = [];
try { $otorgados = (new Reconocimiento())->listarPersonalizados(); } catch (Throwable $e) { error_log($e->getMessage()); }
$rol = 'admin';
$nombre_usuario = $_SESSION['nombre'] ?? '';

include '../layouts/header.php';
include '../layouts/sidebar.php';
include '../layouts/navbar.php';
?>

<div class="container-fluid p-4 fade-in-anim">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="mb-4">
                <h2 class="fw-bold mb-0 text-primary"><i class="fa-solid fa-award me-2"></i> Reconocimientos personalizados</h2>
                <p class="text-muted mb-0">Otorga un reconocimiento a uno o varios alumnos (esfuerzo, compañerismo, participación...). Los de promedio y asistencia se calculan solos.</p>
            </div>

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">Nuevo reconocimiento</h5>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Grupo</label>
                            <select class="form-select" id="rp-grupo">
                                <option value="">Elige un grupo...</option>
                                <?php foreach ($grupos as $g): ?>
                                    <option value="<?php echo (int)$g['id_grupo']; ?>"><?php echo htmlspecialchars($g['nombre_grado'] . '° ' . $g['nombre_grupo'] . ' · ' . $g['turno']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label small fw-bold">Alumnos <span class="text-muted fw-normal">(marca uno o varios)</span></label>
                            <div class="border rounded p-2 bg-white" id="rp-alumnos" style="max-height: 170px; overflow:auto;">
                                <span class="text-muted small">Primero elige un grupo.</span>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Título</label>
                            <input class="form-control" id="rp-titulo" maxlength="80" placeholder="Ej. Esfuerzo y dedicación">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label small fw-bold">Motivo <span class="text-muted fw-normal">(el diploma dice: "por ...")</span></label>
                            <input class="form-control" id="rp-motivo" maxlength="300" placeholder="Ej. su constante esfuerzo y su actitud positiva durante el trimestre">
                        </div>
                        <div class="col-12 text-end">
                            <button class="btn btn-primary rounded-pill px-4" id="rp-guardar"><i class="fa-solid fa-award me-1"></i> Otorgar</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3"><h5 class="fw-bold mb-0">Otorgados</h5></div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light"><tr><th class="ps-4">Alumno</th><th>Grupo</th><th>Reconocimiento</th><th>Fecha</th><th class="text-end pe-4"></th></tr></thead>
                        <tbody>
                        <?php if (empty($otorgados)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">Aún no has otorgado reconocimientos personalizados.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($otorgados as $o): ?>
                            <tr id="fila-rp-<?php echo (int)$o['id_reconocimiento']; ?>">
                                <td class="ps-4 fw-bold"><?php echo htmlspecialchars($o['apellido_paterno'] . ' ' . $o['apellido_materno'] . ' ' . $o['nombre']); ?></td>
                                <td><?php echo htmlspecialchars($o['nombre_grupo'] ?? ''); ?></td>
                                <td><div class="fw-semibold"><?php echo htmlspecialchars($o['titulo']); ?></div><div class="small text-muted"><?php echo htmlspecialchars($o['motivo']); ?></div></td>
                                <td class="small text-muted"><?php echo date('d M Y', strtotime($o['fecha'])); ?></td>
                                <td class="text-end pe-4 text-nowrap">
                                    <a class="btn btn-sm btn-outline-primary rounded-pill" href="../../controller/ReconocimientoPdf.php?k=personal:<?php echo (int)$o['id_reconocimiento']; ?>&alumno=<?php echo (int)$o['id_alumno']; ?>"><i class="fa-solid fa-file-pdf me-1"></i>PDF</a>
                                    <button class="btn btn-sm btn-outline-danger rounded-pill" onclick="eliminarRp(<?php echo (int)$o['id_reconocimiento']; ?>)"><i class="fa-solid fa-trash"></i></button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const RP_URL = '../../controller/ReconocimientoAcciones.php';
const esc = t => String(t).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
async function rpPost(datos) {
    const fd = new FormData();
    Object.entries(datos).forEach(([k, v]) => fd.append(k, v));
    const r = await fetch(RP_URL, { method: 'POST', body: fd });
    return r.json();
}
document.getElementById('rp-grupo').addEventListener('change', async function () {
    const caja = document.getElementById('rp-alumnos');
    if (!this.value) { caja.innerHTML = '<span class="text-muted small">Primero elige un grupo.</span>'; return; }
    const d = await rpPost({ accion: 'alumnos', id_grupo: this.value });
    if (d.status !== 'success' || !d.alumnos.length) { caja.innerHTML = '<span class="text-muted small">Este grupo no tiene alumnos activos.</span>'; return; }
    caja.innerHTML = '<div class="form-check mb-1 border-bottom pb-1"><input class="form-check-input" type="checkbox" id="rp-todos"><label class="form-check-label small fw-bold" for="rp-todos">Todo el grupo</label></div>'
        + d.alumnos.map(a => `<div class="form-check"><input class="form-check-input rp-al" type="checkbox" value="${a.id}" id="rp-a${a.id}"><label class="form-check-label small" for="rp-a${a.id}">${esc(a.nombre.replace(/\s+/g, ' ').trim())}</label></div>`).join('');
    document.getElementById('rp-todos').addEventListener('change', e => document.querySelectorAll('.rp-al').forEach(c => c.checked = e.target.checked));
});
document.getElementById('rp-guardar').addEventListener('click', async function () {
    const ids = Array.from(document.querySelectorAll('.rp-al:checked')).map(c => c.value);
    const titulo = document.getElementById('rp-titulo').value.trim(), motivo = document.getElementById('rp-motivo').value.trim();
    if (!ids.length) return Swal.fire('Atención', 'Marca al menos un alumno.', 'warning');
    if (!titulo || !motivo) return Swal.fire('Atención', 'Escribe el título y el motivo.', 'warning');
    this.disabled = true;
    try {
        const d = await rpPost({ accion: 'crear', ids_alumnos: JSON.stringify(ids), titulo, motivo });
        if (d.status === 'success') { await Swal.fire({ icon: 'success', title: 'Listo', text: d.message, timer: 1400, showConfirmButton: false }); location.reload(); }
        else { this.disabled = false; Swal.fire('Error', d.message, 'error'); }
    } catch (e) { this.disabled = false; Swal.fire('Error', 'Problema de conexión', 'error'); }
});
async function eliminarRp(id) {
    const c = await Swal.fire({ title: '¿Eliminar reconocimiento?', text: 'El alumno ya no lo verá.', icon: 'warning', showCancelButton: true, confirmButtonText: 'Sí, eliminar', cancelButtonText: 'Cancelar' });
    if (!c.isConfirmed) return;
    const d = await rpPost({ accion: 'eliminar', id });
    if (d.status === 'success') document.getElementById('fila-rp-' + id).remove(); else Swal.fire('Error', d.message, 'error');
}
</script>

<?php include '../layouts/footer.php'; ?>
