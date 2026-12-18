<?php
// views/alumnos/materiales.php
// Material de consulta del alumno.
require_once '../../controller/AlumnoMaterialesController.php';
require_once '../../config/estilo_materia.php';

include '../layouts/header.php';
include '../layouts/sidebar.php';
include '../layouts/navbar.php';

/** Icono según la extensión del archivo */
function icono_archivo($nombre)
{
    $ext = strtolower(pathinfo((string)$nombre, PATHINFO_EXTENSION));
    $mapa = [
        'pdf' => ['fa-file-pdf', 'danger'], 'doc' => ['fa-file-word', 'primary'], 'docx' => ['fa-file-word', 'primary'],
        'xls' => ['fa-file-excel', 'success'], 'xlsx' => ['fa-file-excel', 'success'],
        'ppt' => ['fa-file-powerpoint', 'warning'], 'pptx' => ['fa-file-powerpoint', 'warning'],
        'jpg' => ['fa-file-image', 'info'], 'jpeg' => ['fa-file-image', 'info'], 'png' => ['fa-file-image', 'info'],
    ];
    return $mapa[$ext] ?? ['fa-file', 'secondary'];
}
?>

<style>
    .mat-card .mat-materia { font-size: .8rem; font-weight: 700; padding: .15rem .6rem; border-radius: 999px; }
    .mat-archivo { display: flex; align-items: center; gap: .75rem; padding: .6rem .8rem; border-radius: .75rem; background: var(--bs-tertiary-bg); text-decoration: none; color: inherit; transition: background .15s; }
    .mat-archivo:hover { background: var(--bs-secondary-bg); color: inherit; }
    .mat-archivo .nombre { font-weight: 600; word-break: break-word; line-height: 1.25; }
</style>

<div class="container-fluid p-4 fade-in-anim">
    <div class="row justify-content-center">
        <div class="col-lg-10">

            <div class="mb-4">
                <h2 class="fw-bold mb-0 text-primary">
                    <i class="fa-solid fa-book-bookmark me-2"></i> Material de consulta
                </h2>
                <p class="text-muted mb-0">Libros, documentos y enlaces que tus profesores dejan para que estudies.</p>
            </div>

            <!-- Filtros: una materia (lista) + búsqueda -->
            <div class="row g-2 mb-4">
                <div class="col-md-5">
                    <select class="form-select" id="filtro-materia" aria-label="Filtrar por materia"
                        onchange="location.href = this.value ? 'materiales.php?id_clase=' + this.value : 'materiales.php'">
                        <option value="">Todas mis materias</option>
                        <?php foreach ($clases_alumno as $cl): ?>
                            <option value="<?php echo (int)$cl['id_clase']; ?>" <?php echo $id_clase_filtro === (int)$cl['id_clase'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cl['nombre_materia']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-7">
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                        <input type="search" class="form-control border-start-0" id="buscar-material" placeholder="Buscar por título, archivo o profesor..." autocomplete="off">
                    </div>
                </div>
            </div>

            <?php if (empty($materiales)): ?>
                <div class="card border-0 shadow-sm p-5 text-center">
                    <i class="fa-regular fa-folder-open fa-3x text-muted opacity-50 mb-3"></i>
                    <h5 class="text-muted fw-bold">Sin material por ahora</h5>
                    <p class="text-muted small mb-0">Cuando tus profesores suban material aparecerá aquí.</p>
                </div>
            <?php else: ?>
                <div class="row g-3" id="lista-material">
                    <?php foreach ($materiales as $m):
                        $e = EstiloMateria::resolver($m['nombre_materia'] ?? '', $m['color'] ?? null, $m['icono'] ?? null);
                        $c = $e['color'];
                        $es_enlace = ($m['tipo'] === 'enlace');
                        $href = $es_enlace
                            ? $m['url']
                            : '../../controller/ArchivoController.php?t=' . rawurlencode($m['origen']) . '&id=' . (int)$m['id'];
                        $nombre_arch = $m['archivo_nombre'] ?: 'Archivo';
                        [$ico_arch, $col_arch] = $es_enlace ? ['fa-link', 'primary'] : icono_archivo($nombre_arch);
                        $profe = trim(($m['profesor_nombre'] ?? '') . ' ' . ($m['profesor_apellido'] ?? ''));
                        $texto_busqueda = mb_strtolower(($m['titulo'] ?? '') . ' ' . ($m['descripcion'] ?? '') . ' ' . ($es_enlace ? '' : $nombre_arch) . ' ' . ($m['nombre_materia'] ?? '') . ' ' . $profe, 'UTF-8');
                    ?>
                        <div class="col-12 col-md-6 mat-item" data-texto="<?php echo htmlspecialchars($texto_busqueda, ENT_QUOTES, 'UTF-8'); ?>">
                            <div class="card mat-card border-0 shadow-sm h-100 border-top border-3 border-<?php echo $c; ?>">
                                <div class="card-body p-4 d-flex flex-column">
                                    <div class="d-flex align-items-center flex-wrap gap-2 mb-2">
                                        <span class="mat-materia bg-<?php echo $c; ?>-subtle text-<?php echo $c; ?>-emphasis">
                                            <i class="fa-solid <?php echo htmlspecialchars($e['icono']); ?> me-1"></i><?php echo htmlspecialchars($m['nombre_materia'] ?? ''); ?>
                                        </span>
                                        <small class="text-muted ms-auto"><?php echo date('d M Y', strtotime($m['fecha_publicacion'])); ?></small>
                                    </div>
                                    <h5 class="fw-bold mb-1 text-dark"><?php echo htmlspecialchars($m['titulo']); ?></h5>
                                    <small class="text-muted d-block mb-2">Prof. <strong class="text-dark"><?php echo htmlspecialchars($profe); ?></strong></small>
                                    <?php if (!empty($m['descripcion'])): ?>
                                        <p class="text-secondary small mb-3" style="white-space: pre-line;"><?php echo htmlspecialchars($m['descripcion']); ?></p>
                                    <?php endif; ?>

                                    <a href="<?php echo htmlspecialchars($href, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" class="mat-archivo mt-auto">
                                        <i class="fa-solid <?php echo $ico_arch; ?> fa-xl text-<?php echo $col_arch; ?>"></i>
                                        <div class="flex-grow-1">
                                            <?php if ($es_enlace): ?>
                                                <div class="nombre">Abrir enlace</div>
                                                <div class="small text-muted text-break"><?php echo htmlspecialchars(parse_url($m['url'], PHP_URL_HOST) ?: $m['url']); ?></div>
                                            <?php else: ?>
                                                <div class="nombre"><?php echo htmlspecialchars($nombre_arch); ?></div>
                                                <?php if (!empty($m['archivo_tamano'])): ?>
                                                    <div class="small text-muted"><?php echo Archivos::formatoTamano($m['archivo_tamano']); ?></div>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </div>
                                        <i class="fa-solid <?php echo $es_enlace ? 'fa-arrow-up-right-from-square' : 'fa-eye'; ?> text-muted"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="d-none text-center text-muted py-5" id="sin-resultados">
                    <i class="fa-solid fa-magnifying-glass fa-2x opacity-50 mb-2"></i>
                    <div>No hay material que coincida con tu búsqueda.</div>
                </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<script>
    // Búsqueda instantánea sobre el material que ya se cargó
    (function () {
        const caja = document.getElementById('buscar-material');
        if (!caja) return;
        const quitarAcentos = t => t.normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        caja.addEventListener('input', function () {
            const q = quitarAcentos(caja.value.trim().toLowerCase());
            let visibles = 0;
            document.querySelectorAll('#lista-material .mat-item').forEach(el => {
                const ok = q === '' || quitarAcentos(el.dataset.texto).includes(q);
                el.classList.toggle('d-none', !ok);
                if (ok) visibles++;
            });
            const vacio = document.getElementById('sin-resultados');
            if (vacio) vacio.classList.toggle('d-none', visibles > 0);
        });
    })();
</script>

<?php include '../layouts/footer.php'; ?>
