<?php
require_once __DIR__ . '/security.php';

$isAdmin = $currentUser['role'] === 'admin';
$showAdminUI = false;

$root = __DIR__;
$protocol = (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ? 'https' : (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http");
$baseUrl = $protocol . "://" . $_SERVER['HTTP_HOST']; // sin path, se añade via JS
$requestPath = isset($_GET['path']) ? $_GET['path'] : '';

$validatedPath = validatePath($root, $requestPath);
$targetPath = $validatedPath['path'];
$requestPath = $validatedPath['relativePath'];
$realBase = $validatedPath['realBase'];

$videoExtensions = ['mp4', 'mkv', 'avi', 'mov', 'webm', 'ogg', 'wmv', 'flv', 'm4v', 'ts', 'vob'];

$items = scandir($targetPath);
$directories = [];
$files = [];

foreach ($items as $item) {
    if ($item == '.' || ($item == '..' && $requestPath == '')) continue;
    if ($item[0] === '.') continue;
    if (pathinfo($item, PATHINFO_EXTENSION) === 'php') continue;
    $fullPath = $targetPath . DIRECTORY_SEPARATOR . $item;
    if (is_dir($fullPath)) {
        $directories[] = $item;
    } else {
        $files[] = $item;
    }
}

sort($directories, SORT_NATURAL | SORT_FLAG_CASE);
sort($files, SORT_NATURAL | SORT_FLAG_CASE);

function formatSize($bytes) {
    if ($bytes >= 1073741824) $bytes = number_format($bytes / 1073741824, 2) . ' GB';
    elseif ($bytes >= 1048576) $bytes = number_format($bytes / 1048576, 2) . ' MB';
    elseif ($bytes >= 1024) $bytes = number_format($bytes / 1024, 2) . ' KB';
    elseif ($bytes > 1) $bytes = $bytes . ' bytes';
    elseif ($bytes == 1) $bytes = $bytes . ' byte';
    else $bytes = '0 bytes';
    return $bytes;
}

$parentPath = '';
if ($requestPath !== '') {
    $parentPath = dirname($requestPath);
    if ($parentPath == '.') $parentPath = '';
}

function countItems($dirPath) {
    if (!is_dir($dirPath)) return 0;
    $items = scandir($dirPath);
    $count = 0;
    foreach ($items as $item) {
        if ($item !== '.' && $item !== '..' && $item[0] !== '.') $count++;
    }
    return $count;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Explorador de Archivos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; }
        .poster-placeholder {
            width: 100%; height: 200px;
            background: #e9ecef;
            display: flex; align-items: center; justify-content: center;
            color: #adb5bd; font-size: 3rem;
        }
        .poster-loading {
            width: 100%; height: 200px;
            background: linear-gradient(110deg, #e9ecef 30%, #f8f9fa 50%, #e9ecef 70%);
            background-size: 200% 100%;
            animation: shimmer 1.5s infinite;
        }
        @keyframes shimmer {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }
        .card-img-top {
            width: 100%; height: 200px;
            object-fit: cover; cursor: pointer;
        }
        .movie-card { transition: transform 0.15s, box-shadow 0.15s; }
        .movie-card:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .folder-card { cursor: pointer; }
        .card-body { min-height: 0; }
        .card-footer .btn { padding: 0.2rem 0.4rem; font-size: 0.8rem; }
        .page-link { cursor: pointer; }
        .pagination-info { font-size: 0.85rem; }
        .per-page-select { width: auto; display: inline-block; }
    </style>
</head>
<body>
    <div class="container mt-4">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center py-3">
                <h3 class="card-title mb-0"><i class="bi bi-folder2-open me-2"></i> Explorador de Archivos</h3>
                <div class="d-flex align-items-center gap-2">
                    <div class="small bg-white bg-opacity-10 px-2 py-1 rounded d-flex align-items-center gap-2">
                        <span><i class="bi bi-person-circle me-1"></i> <strong><?php echo htmlspecialchars($currentUser['user']); ?></strong></span>
                        <a href="?logout=1" class="btn btn-outline-light py-0 px-1" style="font-size:0.75rem;"><i class="bi bi-box-arrow-right"></i> Salir</a>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="p-3 bg-light border-bottom d-flex align-items-center gap-2 flex-wrap">
                    <?php if ($requestPath !== ''): ?>
                        <a href="?path=<?php echo urlencode($parentPath); ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-up-short"></i> Subir nivel</a>
                    <?php else: ?>
                        <button class="btn btn-outline-secondary btn-sm" disabled><i class="bi bi-house-door"></i> Inicio</button>
                    <?php endif; ?>
                    <input type="text" id="searchInput" class="form-control form-control-sm" placeholder="🔍 Buscar..." style="width:220px;">
                    <span class="text-muted small ms-auto" id="itemCount"><?php echo count($directories) . ' carpetas, ' . count($files) . ' archivos'; ?></span>
                </div>
            </div>
        </div>

        <div class="row g-3" id="cardGrid">
            <?php $cardIndex = 0; ?>
            <?php foreach ($directories as $dir): ?>
                <?php
                $link = '?path=' . urlencode(($requestPath ? $requestPath . '/' : '') . $dir);
                $itemCount = countItems($targetPath . DIRECTORY_SEPARATOR . $dir);
                $cardIndex++;
                ?>
                <div class="col-6 col-md-4 col-lg-3 col-xl-2 card-wrapper" data-index="<?php echo $cardIndex; ?>">
                    <div class="card movie-card folder-card h-100" data-nav="<?php echo htmlspecialchars($link); ?>">
                        <div class="poster-cell" data-folder="<?php echo htmlspecialchars($dir); ?>">
                            <div class="poster-loading"></div>
                        </div>
                        <div class="card-body text-center py-2 d-flex flex-column align-items-center justify-content-center">
                            <i class="bi bi-folder-fill" style="font-size:1.5rem;color:#ffc107;"></i>
                            <p class="card-title small text-truncate w-100 mb-0 mt-1"><?php echo htmlspecialchars($dir); ?></p>
                            <small class="text-muted"><?php echo $itemCount; ?> archivos</small>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php foreach ($files as $file): ?>
                <?php
                $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                $relativePath = ($requestPath ? $requestPath . '/' : '') . $file;
                $fileUrl = 'serve.php?file=' . urlencode($relativePath) . '&token=' . tokenGenerate($relativePath);
                $fsize = filesize($targetPath . DIRECTORY_SEPARATOR . $file);
                $icon = 'bi-file-earmark';
                if (in_array($ext, ['jpg','jpeg','png','gif'])) $icon = 'bi-file-earmark-image text-primary';
                elseif (in_array($ext, ['pdf'])) $icon = 'bi-file-earmark-pdf text-danger';
                elseif (in_array($ext, ['zip','rar','7z'])) $icon = 'bi-file-earmark-zip text-warning';
                $cardIndex++;
                ?>
                <div class="col-6 col-md-4 col-lg-3 col-xl-2 card-wrapper" data-index="<?php echo $cardIndex; ?>">
                    <div class="card movie-card h-100">
                        <?php if (in_array($ext, ['mp4', 'mkv', 'avi', 'mov', 'webm', 'ogg'])): ?>
                            <div class="poster-cell" data-folder="<?php echo htmlspecialchars(pathinfo($file, PATHINFO_FILENAME)); ?>">
                                <div class="poster-loading"></div>
                            </div>
                        <?php else: ?>
                            <div class="d-flex align-items-center justify-content-center bg-light" style="height:200px;">
                                <i class="bi <?php echo $icon; ?>" style="font-size:4rem;"></i>
                            </div>
                        <?php endif; ?>
                        <div class="card-body py-2">
                            <p class="card-title small text-truncate mb-1"><?php echo htmlspecialchars($file); ?></p>
                            <small class="text-muted"><?php echo formatSize($fsize); ?></small>
                        </div>
                        <div class="card-footer bg-transparent border-top-0 pt-0 pb-2 d-flex gap-1 justify-content-center">
                            <?php if (in_array($ext, ['mp4', 'webm', 'ogg', 'mov', 'mkv', 'avi'])): ?>
                                <button onclick='playVideo(<?php echo htmlspecialchars(json_encode($fileUrl), ENT_QUOTES); ?>, <?php echo htmlspecialchars(json_encode($file), ENT_QUOTES); ?>)' class="btn btn-sm btn-outline-success" title="Reproducir">
                                    <i class="bi bi-play-circle-fill"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-danger" title="Ver Trailer (YouTube)"
                                    onclick='searchTrailer(<?php echo htmlspecialchars(json_encode($file), ENT_QUOTES); ?>)'>
                                    <i class="bi bi-youtube"></i>
                                </button>
                            <?php endif; ?>
                            <button onclick='copyToClipboard(<?php echo htmlspecialchars(json_encode($fileUrl), ENT_QUOTES); ?>)' class="btn btn-sm btn-outline-primary" title="Copiar enlace">
                                <i class="bi bi-clipboard"></i>
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if (empty($directories) && empty($files)): ?>
                <div class="col-12">
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-folder-x display-4 d-block mb-2"></i>
                        Carpeta vacía
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <nav class="mt-3 d-flex justify-content-between align-items-center flex-wrap gap-2" id="paginationNav">
            <div class="pagination-info text-muted small">
                <span id="paginationInfo">Pàgina 1 de 1</span>
            </div>
            <ul class="pagination pagination-sm mb-0" id="paginationControls">
                <li class="page-item" id="prevPage"><span class="page-link"><i class="bi bi-chevron-left"></i></span></li>
                <li class="page-item" id="nextPage"><span class="page-link"><i class="bi bi-chevron-right"></i></span></li>
            </ul>
            <div class="d-flex align-items-center gap-2">
                <label class="small text-muted">Per pàgina:</label>
                <select id="perPageSelect" class="form-select form-select-sm per-page-select">
                    <option value="10">10</option>
                    <option value="15">15</option>
                    <option value="25" selected>25</option>
                    <option value="30">30</option>
                </select>
            </div>
        </nav>
    </div>

    <div class="modal fade" id="videoModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content bg-dark text-white">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title" id="videoTitle">Reproductor</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0 text-center bg-black d-flex align-items-center justify-content-center" style="min-height:50vh;">
                    <video id="videoPlayer" controls class="w-100" style="height:auto;max-height:85vh;object-fit:contain;">
                        Tu navegador no soporta la reproducción de video.
                    </video>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="posterModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="posterModalTitle">Póster</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-5 text-center mb-3 mb-md-0">
                            <div class="poster-modal-loader" id="posterModalLoader">
                                <div class="spinner-border text-primary" role="status">
                                    <span class="visually-hidden">Cargando...</span>
                                </div>
                            </div>
                            <img id="posterModalImage" src="" alt="" class="img-fluid d-none" style="border-radius:8px;box-shadow:0 4px 12px rgba(0,0,0,0.3);">
                        </div>
                        <div class="col-md-7">
                            <div id="posterModalMeta" class="mb-2">
                                <span class="badge bg-warning text-dark" id="posterModalRating"></span>
                                <span class="ms-2 text-muted small" id="posterModalGenre"></span>
                                <span class="ms-2 text-muted small" id="posterModalRuntime"></span>
                            </div>
                            <p id="posterModalPlot" class="mt-3" style="text-align:justify;line-height:1.6;"></p>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <a id="posterModalLink" href="#" target="_blank" rel="noopener" class="btn btn-primary">
                        <i class="bi bi-box-arrow-up-right"></i> Ver en IMDb
                    </a>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (function() {
            var wrappers = Array.from(document.querySelectorAll('.card-wrapper'));
            var perPageSelect = document.getElementById('perPageSelect');
            var paginationInfo = document.getElementById('paginationInfo');
            var prevBtn = document.getElementById('prevPage');
            var nextBtn = document.getElementById('nextPage');
            var searchInput = document.getElementById('searchInput');

            var currentPage = 1;

            function getFiltered() {
                var term = searchInput.value.toLowerCase().trim();
                return wrappers.filter(function(w) {
                    if (!term) return true;
                    var title = w.querySelector('.card-title');
                    return title && title.textContent.toLowerCase().includes(term);
                });
            }

            function getPerPage() {
                var v = parseInt(perPageSelect.value, 10);
                return v > 0 ? v : Infinity;
            }

            function render() {
                var filtered = getFiltered();
                var perPage = getPerPage();
                var totalPages = Math.max(1, Math.ceil(filtered.length / perPage));
                if (currentPage > totalPages) currentPage = totalPages;

                var start = (currentPage - 1) * perPage;
                var end = start + perPage;

                wrappers.forEach(function(w) { w.style.display = 'none'; });
                filtered.slice(start, end).forEach(function(w) { w.style.display = ''; });

                var showing = Math.min(perPage, filtered.length - start);
                if (perPage === Infinity) showing = filtered.length;
                paginationInfo.textContent = 'Pàgina ' + currentPage + ' de ' + totalPages + ' (' + filtered.length + ' elements)';

                prevBtn.classList.toggle('disabled', currentPage <= 1);
                nextBtn.classList.toggle('disabled', currentPage >= totalPages);

                var existing = document.querySelectorAll('.page-number');
                existing.forEach(function(e) { e.remove(); });

                var maxVisible = 7;
                var half = Math.floor(maxVisible / 2);
                var from = Math.max(1, currentPage - half);
                var to = Math.min(totalPages, currentPage + half);
                if (to - from + 1 < maxVisible) {
                    if (from === 1) to = Math.min(totalPages, from + maxVisible - 1);
                    else from = Math.max(1, to - maxVisible + 1);
                }

                var refNode = nextBtn;
                for (var p = from; p <= to; p++) {
                    var li = document.createElement('li');
                    li.className = 'page-item page-number' + (p === currentPage ? ' active' : '');
                    var a = document.createElement('span');
                    a.className = 'page-link';
                    a.textContent = p;
                    a.addEventListener('click', function(page) { return function() { currentPage = page; render(); }; }(p));
                    li.appendChild(a);
                    refNode.parentNode.insertBefore(li, refNode);
                }

                document.getElementById('itemCount').textContent = filtered.length + ' elements';
            }

            searchInput.addEventListener('keyup', function() {
                currentPage = 1;
                render();
            });

            perPageSelect.addEventListener('change', function() {
                currentPage = 1;
                render();
            });

            prevBtn.addEventListener('click', function() {
                if (currentPage > 1) { currentPage--; render(); }
            });

            nextBtn.addEventListener('click', function() {
                var perPage = getPerPage();
                var totalPages = Math.ceil(getFiltered().length / perPage);
                if (currentPage < totalPages) { currentPage++; render(); }
            });

            render();
        })();

        document.addEventListener('click', function(e) {
            var card = e.target.closest('.folder-card');
            if (card && card.dataset.nav) {
                window.location.href = card.dataset.nav;
            }
        });

        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('videoModal').addEventListener('hidden.bs.modal', function() {
                var p = document.getElementById('videoPlayer');
                p.pause();
                p.src = "";
            });
        });

        function playVideo(url, title) {
            var videoPlayer = document.getElementById('videoPlayer');
            document.getElementById('videoTitle').textContent = title;
            new bootstrap.Modal(document.getElementById('videoModal')).show();
            var alerts = document.getElementById('videoModal').querySelector('.modal-body').querySelectorAll('.alert');
            alerts.forEach(function(a) { a.remove(); });
            videoPlayer.style.display = 'block';
            videoPlayer.onerror = function() {
                videoPlayer.style.display = 'none';
                var msg = document.createElement('div');
                msg.className = 'alert alert-warning m-4';
                msg.innerHTML = '<h4 class="alert-heading"><i class="bi bi-exclamation-triangle"></i> No se puede reproducir</h4><p>Tu navegador no soporta este formato. Usa <strong><i class="bi bi-clipboard"></i> Copiar enlace</strong> y ábrelo en VLC.</p>';
                document.getElementById('videoModal').querySelector('.modal-body').appendChild(msg);
            };
            videoPlayer.src = url;
            var p = videoPlayer.play();
            if (p !== undefined) p.catch(function(e) { console.log('Autoplay: ' + e); });
        }

        function fullUrl(path) {
            var base = window.location.origin + window.location.pathname.replace(/\/[^/]+$/, '');
            if (base.charAt(base.length - 1) !== '/') base += '/';
            return base + path;
        }

        function copyToClipboard(text) {
            var absUrl = fullUrl(text);
            function showAlert() {
                var d = document.createElement('div');
                d.className = 'alert alert-success position-fixed start-50 translate-middle-x shadow';
                d.style.bottom = '20px'; d.style.zIndex = '9999';
                d.innerHTML = '<i class="bi bi-check-circle me-2"></i>Enlace copiat al portapapeles';
                document.body.appendChild(d);
                setTimeout(function() { d.style.transition = 'opacity 0.5s'; d.style.opacity = '0'; setTimeout(function() { d.remove(); }, 500); }, 2000);
            }
            function fallback(t) {
                var ta = document.createElement('textarea');
                ta.value = t; ta.style.position = 'fixed'; ta.style.left = '-9999px'; ta.style.top = '0';
                document.body.appendChild(ta); ta.focus(); ta.select();
                try { if (document.execCommand('copy')) showAlert(); else alert('Error al copiar.'); } catch (e) { alert('Error al copiar.'); }
                document.body.removeChild(ta);
            }
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(absUrl).then(showAlert).catch(function() { fallback(absUrl); });
            } else { fallback(absUrl); }
        }

        function searchTrailer(name) {
            var clean = name.includes('.') ? name.substring(0, name.lastIndexOf('.')) : name;
            clean = clean.replace(/\[.*?\]/g, '').replace(/\(.*?\)/g, '').replace(/[._\-]/g, ' ').replace(/\s+/g, ' ').trim();
            window.open('https://www.youtube.com/results?search_query=' + encodeURIComponent('trailer ESPAÑOL ' + clean), '_blank');
        }

        (function() {
            var cells = document.querySelectorAll('.poster-cell');
            if (cells.length === 0) return;
            var BATCH_SIZE = 5;
            var queue = Array.from(cells);
            function processNext() {
                if (queue.length === 0) return;
                var batch = queue.splice(0, BATCH_SIZE);
                Promise.all(batch.map(function(cell) {
                    var folder = cell.getAttribute('data-folder');
                    if (!folder) return Promise.resolve();
                    return fetch('imdb_search.php?q=' + encodeURIComponent(folder))
                        .then(function(r) { return r.json(); })
                        .then(function(data) {
                            if (data.found && data.poster) {
                                var img = document.createElement('img');
                                img.src = data.poster;
                                img.alt = data.title + (data.year ? ' (' + data.year + ')' : '');
                                img.className = 'card-img-top';
                                img.title = data.title + (data.year ? ' (' + data.year + ')' : '') + '\nHaz clic para ver el póster';
                                img.loading = 'lazy';
                                if (data.imdb_url) {
                                    img.style.cursor = 'pointer';
                                    img.onclick = function() {
                                        document.getElementById('posterModalTitle').textContent = data.title + (data.year ? ' (' + data.year + ')' : '');
                                        document.getElementById('posterModalLink').href = data.imdb_url;
                                        document.getElementById('posterModalRating').textContent = data.rating ? '★ ' + data.rating : '';
                                        document.getElementById('posterModalGenre').textContent = data.genre || '';
                                        document.getElementById('posterModalRuntime').textContent = data.runtime || '';
                                        document.getElementById('posterModalPlot').textContent = data.plot || '';
                                        document.getElementById('posterModalLoader').classList.remove('d-none');
                                        var modalImg = document.getElementById('posterModalImage');
                                        modalImg.classList.add('d-none');
                                        modalImg.src = '';
                                        var large = data.poster.replace(/SX\d+/i, 'SX600').replace(/UY\d+/i, 'UY900');
                                        modalImg.src = large;
                                        modalImg.onload = function() {
                                            document.getElementById('posterModalLoader').classList.add('d-none');
                                            modalImg.classList.remove('d-none');
                                        };
                                        modalImg.onerror = function() { modalImg.src = data.poster; modalImg.onerror = null; };
                                        new bootstrap.Modal(document.getElementById('posterModal')).show();
                                    };
                                }
                                cell.innerHTML = '';
                                cell.appendChild(img);
                            } else {
                                cell.innerHTML = '<div class="poster-placeholder"><i class="bi bi-film"></i></div>';
                            }
                        })
                        .catch(function() {
                            cell.innerHTML = '<div class="poster-placeholder"><i class="bi bi-film"></i></div>';
                        });
                })).then(function() {
                    if (queue.length > 0) setTimeout(processNext, 300);
                });
            }
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', processNext);
            } else {
                processNext();
            }
        })();
    </script>
</body>
</html>
