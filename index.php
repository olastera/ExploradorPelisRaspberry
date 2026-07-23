<?php
require_once __DIR__ . '/security.php';

// Si es usuario normal, redirigir a la vista de usuario
if ($currentUser['role'] !== 'admin') {
    header("Location: index_usuaris.php" . (!empty($_GET['path']) ? '?path=' . urlencode($_GET['path']) : ''));
    exit;
}
$isAdmin = true;
$showAdminUI = true;

// Configuración básica
$root = __DIR__;
$protocol = (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ? 'https' : (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http");
$baseUrl = $protocol . "://" . $_SERVER['HTTP_HOST'];
$basePath = '';
$requestPath = isset($_GET['path']) ? $_GET['path'] : '';

// Validar y sanitizar la ruta usando el módulo de seguridad
$validatedPath = validatePath($root, $requestPath);
$targetPath = $validatedPath['path'];
$requestPath = $validatedPath['relativePath'];
$realBase = $validatedPath['realBase'];

// Extensiones de vídeo soportadas
$videoExtensions = ['mp4', 'mkv', 'avi', 'mov', 'webm', 'ogg', 'wmv', 'flv', 'm4v', 'ts', 'vob'];

// Lógica de operaciones
$msg = '';
$msgType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$isAdmin) {
        $msg = "Error: Solo los administradores pueden realizar cambios en el sistema de archivos.";
        $msgType = "danger";
    } elseif (!isset($_POST['csrf_token']) || !csrfVerify($_POST['csrf_token'])) {
        $msg = "Error: Token CSRF inválido. Recarga la página.";
        $msgType = "danger";
    } elseif (!empty($_POST['delete_items']) && is_array($_POST['delete_items'])) {
        $successCount = 0;
        $errorCount = 0;
        foreach ($_POST['delete_items'] as $itemToDelete) {
            $fullPathToDelete = realpath($targetPath . DIRECTORY_SEPARATOR . $itemToDelete);
            if ($fullPathToDelete && strpos($fullPathToDelete, $realBase) === 0) {
                if (is_dir($fullPathToDelete)) {
                    if (deleteDirectory($fullPathToDelete)) $successCount++;
                    else $errorCount++;
                } else {
                    if (unlink($fullPathToDelete)) $successCount++;
                    else $errorCount++;
                }
            } else {
                $errorCount++;
            }
        }
        if ($errorCount === 0) {
            $msg = "$successCount elemento(s) eliminado(s) correctamente.";
            $msgType = "success";
        } else {
            $msg = "Se eliminaron $successCount elemento(s), pero hubo error en $errorCount.";
            $msgType = "warning";
        }
    } elseif (isset($_POST['delete_item'])) {
        $itemToDelete = $_POST['delete_item'];
        $fullPathToDelete = realpath($targetPath . DIRECTORY_SEPARATOR . $itemToDelete);

        if ($fullPathToDelete && strpos($fullPathToDelete, $realBase) === 0) {
            if (is_dir($fullPathToDelete)) {
                if (deleteDirectory($fullPathToDelete)) {
                    $msg = "Carpeta eliminada correctamente.";
                    $msgType = "success";
                } else {
                    $msg = "Error al eliminar la carpeta.";
                    $msgType = "danger";
                }
            } else {
                if (unlink($fullPathToDelete)) {
                    $msg = "Archivo eliminado correctamente.";
                    $msgType = "success";
                } else {
                    $msg = "Error al eliminar el archivo.";
                    $msgType = "danger";
                }
            }
        }
    } elseif (!empty($_POST['extract_videos']) && !empty($_POST['extract_folders']) && is_array($_POST['extract_folders'])) {
        // --- EXTRACCIÓN DE VÍDEOS ---
        $destName = basename(trim($_POST['extract_videos']));
        $destPath = $targetPath . DIRECTORY_SEPARATOR . $destName;

        if (empty($destName)) {
            $msg = "El nombre de carpeta destino no puede estar vacío.";
            $msgType = "danger";
        } elseif (file_exists($destPath) && !is_dir($destPath)) {
            $msg = "Ya existe un archivo con ese nombre.";
            $msgType = "danger";
        } else {
            if (!file_exists($destPath)) {
                mkdir($destPath, 0755, true);
            }
            $movedCount = 0;
            $errorCount = 0;
            $foldersToCheck = [];

            foreach ($_POST['extract_folders'] as $srcFolder) {
                $srcFolderPath = realpath($targetPath . DIRECTORY_SEPARATOR . $srcFolder);
                if (!$srcFolderPath || strpos($srcFolderPath, $realBase) !== 0 || !is_dir($srcFolderPath)) {
                    $errorCount++;
                    continue;
                }
                $foldersToCheck[] = $srcFolderPath;
                // Recorrer todos los archivos del directorio (recursivo)
                $iterator = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator($srcFolderPath, RecursiveDirectoryIterator::SKIP_DOTS),
                    RecursiveIteratorIterator::LEAVES_ONLY
                );
                foreach ($iterator as $file) {
                    $ext = strtolower(pathinfo($file->getFilename(), PATHINFO_EXTENSION));
                    if (in_array($ext, $videoExtensions)) {
                        $destFile = $destPath . DIRECTORY_SEPARATOR . $file->getFilename();
                        // Evitar colisiones de nombre
                        if (file_exists($destFile)) {
                            $base = pathinfo($file->getFilename(), PATHINFO_FILENAME);
                            $extPart = pathinfo($file->getFilename(), PATHINFO_EXTENSION);
                            $i = 1;
                            while (file_exists($destFile)) {
                                $destFile = $destPath . DIRECTORY_SEPARATOR . $base . '_' . $i . '.' . $extPart;
                                $i++;
                            }
                        }
                        if (rename($file->getPathname(), $destFile)) {
                            $movedCount++;
                        } else {
                            $errorCount++;
                        }
                    }
                }
            }

            // Borrar carpetas origen que ya no contengan vídeo
            $deletedFolders = 0;
            foreach ($foldersToCheck as $folderPath) {
                if (is_dir($folderPath) && !folderHasVideos($folderPath, $videoExtensions)) {
                    if (deleteDirectory($folderPath)) $deletedFolders++;
                }
            }

            if ($errorCount === 0) {
                $msg = "$movedCount vídeo(s) movido(s) a '$destName'. $deletedFolders carpeta(s) origen borrada(s).";
                $msgType = "success";
            } else {
                $msg = "$movedCount vídeo(s) movido(s). $errorCount error(es). $deletedFolders carpeta(s) borrada(s).";
                $msgType = "warning";
            }
        }
    } elseif (!empty($_POST['rename_item']) && !empty($_POST['new_name'])) {
        // --- RENOMBRAR ---
        $oldName = $_POST['rename_item'];
        $newName = basename(trim($_POST['new_name']));
        $oldPath = realpath($targetPath . DIRECTORY_SEPARATOR . $oldName);
        $newPath = $targetPath . DIRECTORY_SEPARATOR . $newName;

        if ($oldPath && strpos($oldPath, $realBase) === 0 && !empty($newName)) {
            if ($oldPath === realpath($newPath)) {
                $msg = "El nombre es idéntico.";
                $msgType = "info";
            } elseif (file_exists($newPath)) {
                $msg = "Ya existe un elemento con ese nombre.";
                $msgType = "danger";
            } else {
                if (@rename($oldPath, $newPath)) {
                    $msg = "Renombrado correctamente a: " . htmlspecialchars($newName);
                    $msgType = "success";
                } else {
                    $msg = "Error al renombrar.";
                    $msgType = "danger";
                }
            }
        }
    } elseif (!empty($_POST['clean_item'])) {
        $itemToClean = $_POST['clean_item'];
        $originalPath = realpath($targetPath . DIRECTORY_SEPARATOR . $itemToClean);

        if ($originalPath && strpos($originalPath, $targetPath) === 0 && is_writable($originalPath)) {
            $info = pathinfo($itemToClean);
            $ext = isset($info['extension']) ? '.' . $info['extension'] : '';
            $nameOnly = $info['filename'];

            // Si viene un nombre manual, usar ese
            if (!empty($_POST['new_name'])) {
                $finalName = trim($_POST['new_name']);
                // Validacion básica anti-injection de paths
                $finalName = basename($finalName);
            } else {
                // Lógica de limpieza AUTOMÁTICA
                $newName = preg_replace('/\[.*?\]/', '', $nameOnly);
                $newName = preg_replace('/\(.*?\)/', '', $newName);
                $newName = str_replace(['.', '_'], ' ', $newName);
                $newName = preg_replace('/[^\p{L}\p{N}\s-]/u', '', $newName);
                $newName = trim(preg_replace('/\s+/', ' ', $newName));
                $finalName = $newName . $ext;
            }

            if ($finalName !== $itemToClean && !empty($finalName)) {
                // Evitar colisiones
                $newFullPath = $targetPath . DIRECTORY_SEPARATOR . $finalName;
                if ($originalPath !== $newFullPath && !file_exists($newFullPath)) {
                    // CORTEX: Cambiado a COPY en vez de RENAME por peticion usuario
                    if (@copy($originalPath, $newFullPath)) {
                        $msg = "Duplicado como: " . htmlspecialchars($finalName);
                        $msgType = "success";
                    } else {
                        $error = error_get_last();
                        $msg = "Error al duplicar: " . ($error['message'] ?? 'Desconocido');
                        $msgType = "danger";
                    }
                } elseif ($originalPath === $newFullPath) {
                    $msg = "El nombre es idéntico, no se han hecho cambios.";
                    $msgType = "info";
                } else {
                    $msg = "El archivo destino ya existe: " . htmlspecialchars($finalName);
                    $msgType = "warning";
                }
            } else {
                $msg = "No se requirieron cambios o el nombre resultante estaba vacío.";
                $msgType = "info";
            }
        } else {
            $msg = "Archivo no encontrado o protegido.";
            $msgType = "warning";
        }
    } elseif (isset($_POST['clipboard_set'])) {
        // --- GUARDAR EN PORTAPAPELES ---
        $op = $_POST['clipboard_op'] ?? 'copy';
        $items = isset($_POST['clipboard_items']) && is_array($_POST['clipboard_items'])
            ? array_map('basename', $_POST['clipboard_items'])
            : [];
        if (!empty($items) && in_array($op, ['copy', 'cut'])) {
            $_SESSION['clipboard'] = [
                'items' => $items,
                'op' => $op,
                'srcPath' => $targetPath,
                'srcRelative' => $requestPath,
            ];
            $label = $op === 'cut' ? 'Cortado(s)' : 'Copiado(s)';
            $msg = count($items) . " elemento(s) $label al portapapeles.";
            $msgType = "info";
        }
    } elseif (isset($_POST['clipboard_paste'])) {
        // --- PEGAR DESDE PORTAPAPELES ---
        $cb = $_SESSION['clipboard'] ?? null;
        if (!$cb || empty($cb['items'])) {
            $msg = "El portapapeles está vacío.";
            $msgType = "warning";
        } else {
            $srcBase = $cb['srcPath'];
            $op = $cb['op'];
            $pasteOk = 0;
            $pasteErr = 0;
            foreach ($cb['items'] as $itemName) {
                $srcFull = realpath($srcBase . DIRECTORY_SEPARATOR . $itemName);
                if (!$srcFull || strpos($srcFull, $realBase) !== 0) {
                    $pasteErr++;
                    continue;
                }
                // Destino
                $destName = $itemName;
                $destFull = $targetPath . DIRECTORY_SEPARATOR . $destName;
                // Gestión de colisiones
                if (file_exists($destFull) && $srcFull !== realpath($destFull)) {
                    $info = pathinfo($itemName);
                    $base = $info['filename'];
                    $ext = isset($info['extension']) ? '.' . $info['extension'] : '';
                    $i = 1;
                    while (file_exists($destFull)) {
                        $destName = $base . '_' . $i . $ext;
                        $destFull = $targetPath . DIRECTORY_SEPARATOR . $destName;
                        $i++;
                    }
                }
                if ($op === 'cut') {
                    if (@rename($srcFull, $destFull)) $pasteOk++;
                    else $pasteErr++;
                } else {
                    // copy
                    if (is_dir($srcFull)) {
                        if (copyDirectory($srcFull, $destFull)) $pasteOk++;
                        else $pasteErr++;
                    } else {
                        if (@copy($srcFull, $destFull)) $pasteOk++;
                        else $pasteErr++;
                    }
                }
            }
            if ($op === 'cut' && $pasteErr === 0) {
                unset($_SESSION['clipboard']);
            }
            $opLabel = $op === 'cut' ? 'movido(s)' : 'copiado(s)';
            if ($pasteErr === 0) {
                $msg = "$pasteOk elemento(s) $opLabel correctamente.";
                $msgType = "success";
            } else {
                $msg = "$pasteOk elemento(s) $opLabel. $pasteErr error(es).";
                $msgType = "warning";
            }
        }
    } elseif (isset($_POST['clipboard_clear'])) {
        unset($_SESSION['clipboard']);
        $msg = "Portapapeles limpiado.";
        $msgType = "info";
    } elseif (isset($_POST['user_create'])) {
        $created = usersCreate($_POST['user_username'], $_POST['user_password'], $_POST['user_role']);
        if ($created) {
            $msg = "Usuario creado correctamente.";
            $msgType = "success";
        } else {
            $msg = "El nombre de usuario ya existe.";
            $msgType = "danger";
        }
    } elseif (isset($_POST['user_update'])) {
        usersUpdate($_POST['user_oldname'], $_POST['user_username'], $_POST['user_password'], $_POST['user_role']);
        $msg = "Usuario actualizado correctamente.";
        $msgType = "success";
    } elseif (isset($_POST['user_delete'])) {
        $deleted = usersDelete($_POST['user_delete_name']);
        if ($deleted) {
            $msg = "Usuario eliminado correctamente.";
            $msgType = "success";
        } else {
            $msg = "No se puede eliminar el último administrador.";
            $msgType = "danger";
        }
    } else {
        $msg = "Operación no permitida.";
        $msgType = "danger";
    }
}

function deleteDirectory($dir)
{
    if (!file_exists($dir)) return true;
    if (!is_dir($dir)) return unlink($dir);
    foreach (scandir($dir) as $item) {
        if ($item == '.' || $item == '..') continue;
        if (!deleteDirectory($dir . DIRECTORY_SEPARATOR . $item)) return false;
    }
    return rmdir($dir);
}

function folderHasVideos($dir, $videoExtensions)
{
    if (!is_dir($dir)) return false;
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::LEAVES_ONLY
    );
    foreach ($iterator as $file) {
        $ext = strtolower(pathinfo($file->getFilename(), PATHINFO_EXTENSION));
        if (in_array($ext, $videoExtensions)) return true;
    }
    return false;
}

function copyDirectory($src, $dest)
{
    if (!is_dir($src)) return false;
    if (!file_exists($dest)) mkdir($dest, 0755, true);
    foreach (scandir($src) as $item) {
        if ($item === '.' || $item === '..') continue;
        $s = $src . DIRECTORY_SEPARATOR . $item;
        $d = $dest . DIRECTORY_SEPARATOR . $item;
        if (is_dir($s)) {
            if (!copyDirectory($s, $d)) return false;
        } else {
            if (!copy($s, $d)) return false;
        }
    }
    return true;
}

// Obtener contenido del directorio
$items = scandir($targetPath);
$directories = [];
$files = [];

foreach ($items as $item) {
    if ($item == '.' || ($item == '..' && $requestPath == '')) continue;
    if ($item[0] === '.') continue;

    // Ocultar archivos PHP
    if (pathinfo($item, PATHINFO_EXTENSION) === 'php') continue;

    $fullPath = $targetPath . DIRECTORY_SEPARATOR . $item;

    if (is_dir($fullPath)) {
        $directories[] = $item;
    } else {
        $files[] = $item;
    }
}

// Ordenar alfabéticamente
sort($directories, SORT_NATURAL | SORT_FLAG_CASE);
sort($files, SORT_NATURAL | SORT_FLAG_CASE);

// Función para formatear tamaño de archivo
function formatSize($bytes)
{
    if ($bytes >= 1073741824) $bytes = number_format($bytes / 1073741824, 2) . ' GB';
    elseif ($bytes >= 1048576) $bytes = number_format($bytes / 1048576, 2) . ' MB';
    elseif ($bytes >= 1024) $bytes = number_format($bytes / 1024, 2) . ' KB';
    elseif ($bytes > 1) $bytes = $bytes . ' bytes';
    elseif ($bytes == 1) $bytes = $bytes . ' byte';
    else $bytes = '0 bytes';
    return $bytes;
}

$protocol = (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ? 'https' : (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http");
$baseUrl = $protocol . "://" . $_SERVER['HTTP_HOST'];

// Ruta padre para el botón "Subir"
$parentPath = '';
if ($requestPath !== '') {
    $parentPath = dirname($requestPath);
    if ($parentPath == '.') $parentPath = '';
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Explorador de Archivos</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body {
            background-color: #f8f9fa;
        }

        .file-icon {
            font-size: 1.2rem;
            margin-right: 10px;
        }

        .folder-icon {
            color: #ffc107;
        }

        .sortable {
            cursor: pointer;
            user-select: none;
            position: relative;
        }

        .sortable:hover {
            background-color: #e9ecef !important;
        }

        .sort-icon {
            font-size: 0.8rem;
            margin-left: 5px;
            opacity: 0.5;
        }

        .sort-active {
            opacity: 1;
            color: #0d6efd;
        }

        .file-generic {
            color: #6c757d;
        }

        .table-hover tbody tr:hover {
            background-color: #e9ecef;
        }

        a.row-link {
            text-decoration: none;
            color: inherit;
            display: block;
        }

        .action-btn {
            opacity: 0.5;
            transition: opacity 0.2s;
        }

        tr:hover .action-btn {
            opacity: 1;
        }

        .poster-thumb {
            width: 45px;
            height: 67px;
            object-fit: cover;
            border-radius: 4px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.2);
            cursor: pointer;
            transition: transform 0.2s;
        }
        .poster-thumb:hover {
            transform: scale(1.5);
            z-index: 10;
            position: relative;
        }
        .poster-placeholder {
            width: 45px;
            height: 67px;
            background: #e9ecef;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #adb5bd;
            font-size: 1.2rem;
        }
        .poster-loading {
            width: 45px;
            height: 67px;
            background: linear-gradient(110deg, #e9ecef 30%, #f8f9fa 50%, #e9ecef 70%);
            background-size: 200% 100%;
            border-radius: 4px;
            animation: shimmer 1.5s infinite;
        }
        @keyframes shimmer {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }
    </style>
</head>

<body>
    <div class="container mt-4">
        <?php if ($msg): ?>
            <div class="alert alert-<?php echo $msgType; ?> alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($msg); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center py-3">
                <h3 class="card-title mb-0">
                    <i class="bi bi-folder2-open me-2"></i> Explorador de Archivos
                </h3>
                <div class="d-flex align-items-center gap-3">
                    <div class="small bg-white bg-opacity-10 px-2 py-1 rounded d-flex align-items-center gap-2">
                        <span>
                            <i class="bi bi-person-circle me-1"></i>
                            Usuario: <strong><?php echo htmlspecialchars($currentUser['user']); ?></strong>
                            <span class="badge bg-<?php echo ($showAdminUI ? 'light text-primary' : 'secondary'); ?> ms-1">
                                <?php echo strtoupper($currentUser['role']); ?>
                            </span>
                        </span>
                        <a href="?logout=1" class="btn btn-xs btn-outline-light py-0 px-1 ms-2" title="Cerrar sesión" style="font-size: 0.75rem;">
                            <i class="bi bi-box-arrow-right"></i> Salir
                        </a>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="p-3 bg-light border-bottom">
                    <?php if ($requestPath !== ''): ?>
                        <a href="?path=<?php echo urlencode($parentPath); ?>" class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-arrow-up-short"></i> Subir nivel
                        </a>
                    <?php else: ?>
                        <button class="btn btn-outline-secondary btn-sm" disabled>
                            <i class="bi bi-house-door"></i> Inicio
                        </button>
                    <?php endif; ?>


                    <?php if ($showAdminUI): ?>
                        <button class="btn btn-danger btn-sm ms-2" id="deleteSelectedBtn" style="display: none;" onclick="confirmDeleteSelected()">
                            <i class="bi bi-trash"></i> Eliminar Selección (<span id="selectedCount">0</span>)
                        </button>

                        <button class="btn btn-warning btn-sm ms-2" id="extractVideosBtn" style="display: none;" onclick="openExtractModal()">
                            <i class="bi bi-film"></i> Extraer Vídeos (<span id="selectedFoldersCount">0</span>)
                        </button>

                        <button class="btn btn-secondary btn-sm ms-2" id="copyBtn" style="display: none;" onclick="clipboardAction('copy')">
                            <i class="bi bi-files"></i> Copiar (<span class="clipCount">0</span>)
                        </button>

                        <button class="btn btn-secondary btn-sm ms-2" id="cutBtn" style="display: none;" onclick="clipboardAction('cut')">
                            <i class="bi bi-scissors"></i> Cortar (<span class="clipCount">0</span>)
                        </button>

                        <button class="btn btn-outline-primary btn-sm ms-2" onclick="openUserModal()">
                            <i class="bi bi-people"></i> Usuaris
                        </button>
                        <a href="index_usuaris.php<?php echo $requestPath ? '?path=' . urlencode($requestPath) : ''; ?>" class="btn btn-success btn-sm ms-2">
                            <i class="bi bi-grid"></i> Vista Usuaris
                        </a>
                        <a href="conversiones.php" class="btn btn-info btn-sm ms-2">
                            <i class="bi bi-arrow-repeat"></i> Conversiones
                        </a>
                    <?php endif; ?>

                    <div class="d-inline-block ms-3">
                        <input type="text" id="searchInput" class="form-control form-control-sm" placeholder="🔍 Buscar archivos..." style="width: 250px; display: inline-block;">
                    </div>
                </div>

                <?php if ($showAdminUI && !empty($_SESSION['clipboard'])): ?>
                    <?php $cb = $_SESSION['clipboard'];
                    $cbOp = $cb['op'] === 'cut' ? 'CORTAR' : 'COPIAR';
                    $cbCount = count($cb['items']); ?>
                    <div class="p-2 px-3 d-flex align-items-center gap-2 border-bottom bg-info-subtle">
                        <i class="bi bi-clipboard-check text-primary"></i>
                        <span class="small me-auto">
                            <strong>Portapapeles:</strong> <?php echo $cbCount; ?> elemento(s) &mdash; operación: <strong><?php echo $cbOp; ?></strong>
                            <?php if (!empty($cb['srcRelative'])): ?>(desde: <em><?php echo htmlspecialchars($cb['srcRelative']); ?></em>)<?php endif; ?>
                        </span>
                        <form method="POST" style="display:inline">
                            <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
                            <input type="hidden" name="clipboard_paste" value="1">
                            <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-clipboard-check"></i> Pegar aquí</button>
                        </form>
                        <form method="POST" style="display:inline">
                            <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
                            <input type="hidden" name="clipboard_clear" value="1">
                            <button type="submit" class="btn btn-sm btn-outline-secondary"><i class="bi bi-x"></i> Limpiar</button>
                        </form>
                    </div>
                <?php endif; ?>

                <?php if ($showAdminUI): ?>

                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <?php if ($showAdminUI): ?>
                                    <th style="width: 5%">
                                        <input class="form-check-input" type="checkbox" id="selectAll" title="Seleccionar todo">
                                    </th>
                                <?php endif; ?>
                                <th style="width: <?php echo $showAdminUI ? '35%' : '40%'; ?>" class="sortable" onclick="sortTable(1, 'text')">
                                    Nombre <i class="bi bi-arrow-down-up sort-icon" id="sort-icon-1"></i>
                                </th>
                                <th style="width: 5%">Póster</th>
                                <th style="width: 15%" class="sortable" onclick="sortTable(3, 'number')">
                                    Tamaño <i class="bi bi-arrow-down-up sort-icon" id="sort-icon-3"></i>
                                </th>
                                <th style="width: 25%" class="sortable" onclick="sortTable(4, 'number')">
                                    Modificado <i class="bi bi-arrow-down-up sort-icon" id="sort-icon-4"></i>
                                </th>
                                <th style="width: 10%" class="text-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Directorios -->
                            <?php foreach ($directories as $dir): ?>
                                <?php
                                $link = '?path=' . urlencode(($requestPath ? $requestPath . '/' : '') . $dir);
                                if ($dir == '..') {
                                    $link = '?path=' . urlencode($parentPath);
                                    $displayName = '.. (Subir)';
                                    $icon = 'bi-arrow-90deg-up';
                                    $isParent = true;
                                } else {
                                    $displayName = $dir;
                                    $icon = 'bi-folder-fill folder-icon';
                                    $isParent = false;
                                }

                                // Contar elementos si es directorio (y no es subir nivel)
                                $itemCountStr = '-';
                                if (!$isParent) {
                                    $fullDirPath = $targetPath . DIRECTORY_SEPARATOR . $dir;
                                    if (is_readable($fullDirPath)) {
                                        // Contar archivos y directorios, excluyendo . y ..
                                        $dirItems = scandir($fullDirPath);
                                        $count = 0;
                                        foreach ($dirItems as $dItem) {
                                            if ($dItem !== '.' && $dItem !== '..') {
                                                $count++;
                                            }
                                        }
                                        $itemCountStr = $count . ' archivos';
                                    }
                                }
                                $mtime = filemtime($targetPath . DIRECTORY_SEPARATOR . $dir);
                                ?>
                                <tr data-name="<?php echo htmlspecialchars(strtolower($displayName)); ?>" data-size="0" data-time="<?php echo $mtime; ?>">
                                    <?php if ($showAdminUI): ?>
                                        <td>
                                            <?php if (!$isParent): ?>
                                                <input class="form-check-input item-checkbox" type="checkbox" value="<?php echo htmlspecialchars($dir); ?>">
                                            <?php endif; ?>
                                        </td>
                                    <?php endif; ?>
                                    <td>
                                        <a href="<?php echo $link; ?>" class="row-link">
                                            <i class="bi <?php echo $icon; ?> file-icon"></i>
                                            <?php echo htmlspecialchars($displayName); ?>
                                        </a>
                                    </td>
                                    <?php if (!$isParent): ?>
                                        <td class="poster-cell" data-folder="<?php echo htmlspecialchars($dir); ?>">
                                            <div class="poster-loading"></div>
                                        </td>
                                    <?php else: ?>
                                        <td></td>
                                    <?php endif; ?>
                                    <td class="text-secondary small"><?php echo $itemCountStr; ?></td>
                                    <td><?php echo date("d/m/Y H:i", filemtime($targetPath . DIRECTORY_SEPARATOR . $dir)); ?></td>
                                    <td class="text-end">
                                        <?php if (!$isParent): ?>
                                            <button class="btn btn-sm btn-outline-danger action-btn me-1" title="Ver Trailer (YouTube)"
                                                onclick='searchTrailer(<?php echo htmlspecialchars(json_encode($dir), ENT_QUOTES); ?>)'>
                                                <i class="bi bi-youtube"></i>
                                            </button>
                                            <?php if ($showAdminUI): ?>
                                                <button class="btn btn-sm btn-outline-primary action-btn me-1" title="Renombrar"
                                                    onclick='openRenameModal(<?php echo htmlspecialchars(json_encode($dir), ENT_QUOTES); ?>)'>
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <button class="btn btn-sm btn-outline-danger action-btn"
                                                    onclick='confirmDelete(<?php echo htmlspecialchars(json_encode($dir), ENT_QUOTES); ?>, "folder")'>
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                            <!-- Archivos -->
                            <?php foreach ($files as $file): ?>
                                <?php
                                $filePath = $targetPath . DIRECTORY_SEPARATOR . $file;
                                $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                                $icon = 'bi-file-earmark file-generic';

                                // Iconos simples basados en extensión
                                if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) $icon = 'bi-file-earmark-image text-primary';
                                elseif (in_array($ext, ['pdf'])) $icon = 'bi-file-earmark-pdf text-danger';
                                elseif (in_array($ext, ['zip', 'rar', '7z'])) $icon = 'bi-file-earmark-zip text-warning';
                                elseif (in_array($ext, ['php', 'html', 'js', 'css'])) $icon = 'bi-file-earmark-code text-success';
                                elseif (in_array($ext, ['mp4', 'mkv', 'avi', 'mov'])) $icon = 'bi-film text-info';

                                // Construir URLs (via serve.php per autenticació)
                                $relativePath = ($requestPath ? $requestPath . '/' : '') . $file;
                                $fileUrl = 'serve.php?file=' . urlencode($relativePath) . '&token=' . tokenGenerate($relativePath);
                                $fsize = filesize($filePath);
                                $mtime = filemtime($filePath);
                                $isWebFile = (substr(pathinfo($file, PATHINFO_FILENAME), -4) === '_web');
                                ?>
                                <tr data-name="<?php echo htmlspecialchars(strtolower($file)); ?>" data-size="<?php echo $fsize; ?>" data-time="<?php echo $mtime; ?>">
                                    <?php if ($showAdminUI): ?>
                                        <td>
                                            <input class="form-check-input item-checkbox" type="checkbox" value="<?php echo htmlspecialchars($file); ?>">
                                        </td>
                                    <?php endif; ?>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <i class="bi <?php echo $icon; ?> file-icon text-secondary"></i>
                                            <span class="ms-2"><?php echo htmlspecialchars($file); ?></span>
                                        </div>
                                    </td>
                                    <?php if (in_array($ext, ['mp4', 'mkv', 'avi', 'mov', 'webm', 'ogg'])): ?>
                                        <td class="poster-cell" data-folder="<?php echo htmlspecialchars(pathinfo($file, PATHINFO_FILENAME)); ?>">
                                            <div class="poster-loading"></div>
                                        </td>
                                    <?php else: ?>
                                        <td></td>
                                    <?php endif; ?>
                                    <td><?php echo formatSize(filesize($filePath)); ?></td>
                                    <td><?php echo date("d/m/Y H:i", filemtime($filePath)); ?></td>
                                    <td class="text-end text-nowrap">
                                        <?php if (in_array($ext, ['mp4', 'webm', 'ogg', 'mov', 'mkv', 'avi'])): ?>
                                            <button onclick='playVideo(<?php echo htmlspecialchars(json_encode($fileUrl), ENT_QUOTES); ?>, <?php echo htmlspecialchars(json_encode($file), ENT_QUOTES); ?>)' class="btn btn-sm btn-outline-success action-btn me-1" title="Reproducir">
                                                <i class="bi bi-play-circle-fill"></i>
                                            </button>
                                            <button class="btn btn-sm btn-outline-danger action-btn me-1" title="Ver Trailer (YouTube)"
                                                onclick='searchTrailer(<?php echo htmlspecialchars(json_encode($file), ENT_QUOTES); ?>)'>
                                                <i class="bi bi-youtube"></i>
                                            </button>
                                        <?php endif; ?>
                                        <button onclick='copyToClipboard(<?php echo htmlspecialchars(json_encode($fileUrl), ENT_QUOTES); ?>)' class="btn btn-sm btn-outline-primary action-btn me-1" title="Copiar enlace">
                                            <i class="bi bi-clipboard"></i>
                                        </button>
                                        <?php if ($showAdminUI): ?>
                                            <button class="btn btn-sm btn-outline-primary action-btn me-1" title="Renombrar"
                                                onclick='openRenameModal(<?php echo htmlspecialchars(json_encode($file), ENT_QUOTES); ?>)'>
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <button class="btn btn-sm btn-outline-danger action-btn"
                                                onclick='confirmDelete(<?php echo htmlspecialchars(json_encode($file), ENT_QUOTES); ?>, "file")'>
                                                <i class="bi bi-trash"></i>
                                            </button>
                                            <?php if (!$isWebFile): ?>
                                                <button class="btn btn-sm btn-outline-warning action-btn me-1 convert-btn"
                                                    data-file="<?php echo htmlspecialchars($relativePath); ?>"
                                                    data-file-name="<?php echo htmlspecialchars($file); ?>"
                                                    title="Convertir a MP4 web" style="display:none;">
                                                    <i class="bi bi-arrow-repeat"></i>
                                                </button>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                            <?php if (empty($directories) && empty($files)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">
                                        <i class="bi bi-folder-x display-4 d-block mb-2"></i>
                                        Carpeta vacía
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer text-muted small">
                <?php echo count($directories) . ' carpetas, ' . count($files) . ' archivos'; ?>
            </div>
        </div>
    </div>

    <!-- Modal de Confirmación -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirmar Acción</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p id="modalMessage"></p>

                    <!-- Campo para nuevo nombre (solo visible en renombrado) -->
                    <div id="renameInputContainer" style="display:none;" class="mb-3">
                        <label for="newItemName" class="form-label">Nuevo Nombre:</label>
                        <input type="text" class="form-control" id="newItemName" placeholder="Nombre limpio...">
                    </div>

                    <p class="text-danger small" id="deleteWarning" style="display:none;">¡Esta acción eliminará todo el contenido de la carpeta!</p>
                </div>
                <div class="modal-footer">
                    <form method="POST" id="actionForm">
                        <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
                        <div id="deleteItemsContainer"></div>
                        <input type="hidden" name="delete_item" id="deleteItemInput">
                        <input type="hidden" name="clean_item" id="cleanItemInput">
                        <input type="hidden" name="new_name" id="newNameInputHidden">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary" id="modalSubmitBtn">Confirmar</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de Video -->
    <div class="modal fade" id="videoModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content bg-dark text-white">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title" id="videoTitle">Reproductor</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0 text-center bg-black">
                    <video id="videoPlayer" controls class="w-100" style="max-height: 80vh;">
                        Tu navegador no soporta la reproducción de video.
                    </video>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de Extracción de Vídeos -->
    <div class="modal fade" id="extractModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-film me-2"></i>Extraer Vídeos</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" id="extractForm">
                    <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
                    <div class="modal-body">
                        <p id="extractMessage"></p>
                        <div id="extractFoldersContainer"></div>
                        <div class="mb-3">
                            <label for="extractDestName" class="form-label fw-bold">Nombre de la carpeta destino:</label>
                            <input type="text" class="form-control" id="extractDestName" name="extract_videos" placeholder="Ej: Películas" required>
                            <div class="form-text">Se creará en el directorio actual. Los vídeos de las carpetas marcadas se moverán aquí. Las carpetas sin vídeo se borrarán.</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-warning"><i class="bi bi-box-arrow-in-right"></i> Extraer y Organizar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal de Usuarios -->
    <div class="modal fade" id="userModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-people me-2"></i>Gestió d'Usuaris</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <?php $allUsers = usersLoad(); ?>
                    <table class="table table-sm mb-3">
                        <thead>
                            <tr>
                                <th>Usuari</th>
                                <th>Rol</th>
                                <th class="text-end">Accions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($allUsers as $u): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($u['user']); ?></td>
                                <td><span class="badge bg-<?php echo $u['role'] === 'admin' ? 'primary' : 'secondary'; ?>"><?php echo $u['role']; ?></span></td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-outline-primary" onclick='editUser(<?php echo htmlspecialchars(json_encode($u), ENT_QUOTES); ?>)'>
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form method="POST" style="display:inline" onsubmit="return confirm('Eliminar usuari <?php echo htmlspecialchars(addslashes($u['user'])); ?>?')">
                                        <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
                                        <input type="hidden" name="user_delete_name" value="<?php echo htmlspecialchars($u['user']); ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <hr>
                    <h6 id="userFormTitle">Nou usuari</h6>
                    <form method="POST" id="userForm">
                        <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
                        <input type="hidden" name="user_oldname" id="userOldname" value="">
                        <input type="hidden" name="user_create" id="userCreateField" value="1">
                        <input type="hidden" name="user_update" id="userUpdateField" value="">

                        <div class="mb-2">
                            <input type="text" class="form-control form-control-sm" name="user_username" id="userUsername" placeholder="Nom d'usuari" required>
                        </div>
                        <div class="mb-2">
                            <input type="password" class="form-control form-control-sm" name="user_password" id="userPassword" placeholder="Contrasenya (deixa buit per no canviar)">
                        </div>
                        <div class="mb-2">
                            <select class="form-select form-select-sm" name="user_role" id="userRole">
                                <option value="user">Visualitzador</option>
                                <option value="admin">Administrador</option>
                            </select>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary btn-sm flex-fill">
                                <i class="bi bi-check-lg"></i> <span id="userSubmitText">Crear</span>
                            </button>
                            <button type="button" class="btn btn-secondary btn-sm" id="userCancelEdit" style="display:none" onclick="resetUserForm()">
                                Cancel·lar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de Póster -->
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

                            <img id="posterModalImage" src="" alt="" class="img-fluid d-none" style="border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.3);">
                        </div>
                        <div class="col-md-7">
                            <div id="posterModalMeta" class="mb-2">
                                <span class="badge bg-warning text-dark" id="posterModalRating"></span>
                                <span class="ms-2 text-muted small" id="posterModalGenre"></span>
                                <span class="ms-2 text-muted small" id="posterModalRuntime"></span>
                            </div>
                            <p id="posterModalPlot" class="mt-3" style="text-align: justify; line-height: 1.6;"></p>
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

    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Copiar valor del input visual al hidden del form al enviar
        document.getElementById('actionForm').addEventListener('submit', function() {
            var visualInput = document.getElementById('newItemName');
            if (visualInput.offsetParent !== null) { // Si es visible
                document.getElementById('newNameInputHidden').value = visualInput.value;
            } else {
                document.getElementById('newNameInputHidden').value = '';
            }
        });

        // Funcionalidad de búsqueda
        document.getElementById('searchInput').addEventListener('keyup', function() {
            var searchTerm = this.value.toLowerCase();
            var hasAdmin = document.getElementById('selectAll') !== null;

            // Buscar en tabla (admin)
            var tableRows = document.querySelectorAll('tbody tr');
            if (tableRows.length > 0) {
                var nameColIndex = hasAdmin ? 2 : 1;
                tableRows.forEach(function(row) {
                    var fileName = row.querySelector('td:nth-child(' + nameColIndex + ')');
                    if (fileName) {
                        var text = fileName.textContent.toLowerCase();
                        row.style.display = text.includes(searchTerm) ? '' : 'none';
                    }
                });
                return;
            }


        });

        // Inicializar modal de video
        document.addEventListener('DOMContentLoaded', function() {
            var videoModal = document.getElementById('videoModal');
            var videoPlayer = document.getElementById('videoPlayer');

            videoModal.addEventListener('hidden.bs.modal', function() {
                videoPlayer.pause();
                videoPlayer.src = "";
            });
        });

        function playVideo(url, title) {
            var videoPlayer = document.getElementById('videoPlayer');
            var videoTitle = document.getElementById('videoTitle');

            var modal = new bootstrap.Modal(document.getElementById('videoModal'));
            modal.show();

            // Resetear estado de error
            var errorMsg = document.getElementById('videoError');
            if (errorMsg) errorMsg.remove();
            videoPlayer.style.display = 'block';

            // Manejar errores de reproducción (codecs no soportados)
            videoPlayer.onerror = function() {
                videoPlayer.style.display = 'none';

                var msg = document.createElement('div');
                msg.id = 'videoError';
                msg.className = 'alert alert-warning m-4';
                msg.innerHTML = `
                    <h4 class="alert-heading"><i class="bi bi-exclamation-triangle"></i> No se puede reproducir</h4>
                    <p>Tu navegador no soporta este formato de video o audio (probablemente AVI o codec AC3).</p>
                    <hr>
                    <p class="mb-0">Por favor, usa el botón <strong><i class="bi bi-clipboard"></i> Copiar enlace</strong> y ábrelo en VLC.</p>
                `;
                document.querySelector('.modal-body').appendChild(msg);
            };

            // Asignar source después del error handler
            videoPlayer.src = url;
            videoTitle.textContent = title;

            // Intentar reproducir automáticamente
            var playPromise = videoPlayer.play();
            if (playPromise !== undefined) {
                playPromise.catch(function(error) {
                    console.log("Autoplay prevented or failed: " + error);
                    // No mostrar error aquí, ya que a veces es solo bloqueo de autoplay
                });
            }
        }

        function fullUrl(path) {
            var base = window.location.origin + window.location.pathname.replace(/\/[^/]+$/, '');
            if (base.charAt(base.length - 1) !== '/') base += '/';
            return base + path;
        }

        function copyToClipboard(text) {
            var absUrl = fullUrl(text);
            function showSuccessAlert() {
                const alertDiv = document.createElement('div');
                alertDiv.className = 'alert alert-success position-fixed start-50 translate-middle-x shadow';
                alertDiv.style.bottom = '20px';
                alertDiv.style.zIndex = '9999';
                alertDiv.innerHTML = '<i class="bi bi-check-circle me-2"></i>Enlace copiado al portapapeles';
                document.body.appendChild(alertDiv);

                setTimeout(() => {
                    alertDiv.style.transition = 'opacity 0.5s ease';
                    alertDiv.style.opacity = '0';
                    setTimeout(() => alertDiv.remove(), 500);
                }, 2000);
            }

            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(absUrl).then(showSuccessAlert).catch(function(err) {
                    console.error('Async: Could not copy text: ', err);
                    fallbackCopyTextToClipboard(absUrl);
                });
            } else {
                fallbackCopyTextToClipboard(absUrl);
            }

            function fallbackCopyTextToClipboard(t) {
                var textArea = document.createElement("textarea");
                textArea.value = t;
                textArea.style.position = "fixed";
                textArea.style.left = "-9999px";
                textArea.style.top = "0";
                document.body.appendChild(textArea);
                textArea.focus();
                textArea.select();

                try {
                    var successful = document.execCommand('copy');
                    if (successful) {
                        showSuccessAlert();
                    } else {
                        alert('Error: No se pudo copiar el enlace automáticamente.');
                    }
                } catch (err) {
                    console.error('Fallback: Oops, unable to copy', err);
                    alert('Error: Tu navegador no soporta copiar al portapapeles.');
                }

                document.body.removeChild(textArea);
            }
        }


        function confirmDeleteSelected() {
            const selected = Array.from(document.querySelectorAll('.item-checkbox:checked')).map(cb => cb.value);
            if (selected.length === 0) return;

            document.getElementById('modalMessage').innerHTML = '¿Eliminar <strong class="text-danger">' + selected.length + '</strong> elementos seleccionados?';

            const container = document.getElementById('deleteItemsContainer');
            container.innerHTML = '';
            selected.forEach(item => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'delete_items[]';
                input.value = item;
                container.appendChild(input);
            });

            document.getElementById('deleteItemInput').disabled = true;
            document.getElementById('cleanItemInput').disabled = true;
            if (document.getElementById('renameItemInput')) document.getElementById('renameItemInput').disabled = true;
            document.getElementById('renameInputContainer').style.display = 'none';
            document.getElementById('modalSubmitBtn').className = 'btn btn-danger';
            document.getElementById('modalSubmitBtn').textContent = 'Eliminar';
            document.getElementById('deleteWarning').style.display = 'block';

            var modal = new bootstrap.Modal(document.getElementById('deleteModal'));
            modal.show();
        }

        // Checkboxes logic
        document.addEventListener('DOMContentLoaded', function() {
            const selectAll = document.getElementById('selectAll');
            const itemCheckboxes = document.querySelectorAll('.item-checkbox');
            const deleteSelectedBtn = document.getElementById('deleteSelectedBtn');
            const extractVideosBtn = document.getElementById('extractVideosBtn');
            const selectedCountSpan = document.getElementById('selectedCount');
            const selectedFoldersCountSpan = document.getElementById('selectedFoldersCount');

            function updateSelectedCount() {
                const count = document.querySelectorAll('.item-checkbox:checked').length;
                selectedCountSpan.textContent = count;
                deleteSelectedBtn.style.display = count > 0 ? 'inline-block' : 'none';

                // Copiar / Cortar
                const copyBtn = document.getElementById('copyBtn');
                const cutBtn = document.getElementById('cutBtn');
                document.querySelectorAll('.clipCount').forEach(s => s.textContent = count);
                if (copyBtn) copyBtn.style.display = count > 0 ? 'inline-block' : 'none';
                if (cutBtn) cutBtn.style.display = count > 0 ? 'inline-block' : 'none';

                // Contar solo carpetas marcadas (filas con icono bi-folder)
                const folderCount = Array.from(document.querySelectorAll('.item-checkbox:checked')).filter(cb => {
                    const row = cb.closest('tr');
                    return row && row.querySelector('.bi-folder-fill');
                }).length;
                selectedFoldersCountSpan.textContent = folderCount;
                extractVideosBtn.style.display = folderCount > 0 ? 'inline-block' : 'none';

                if (selectAll) {
                    const visibleCheckboxes = Array.from(itemCheckboxes).filter(cb => cb.closest('tr').style.display !== 'none');
                    selectAll.checked = visibleCheckboxes.length > 0 && Array.from(visibleCheckboxes).every(cb => cb.checked);
                }
            }

            if (selectAll) {
                selectAll.addEventListener('change', function() {
                    itemCheckboxes.forEach(cb => {
                        const row = cb.closest('tr');
                        if (row.style.display !== 'none') {
                            cb.checked = selectAll.checked;
                        } else if (!selectAll.checked) {
                            cb.checked = false;
                        }
                    });
                    updateSelectedCount();
                });
            }

            itemCheckboxes.forEach(cb => {
                cb.addEventListener('change', updateSelectedCount);
            });

            // Update on search as well
            document.getElementById('searchInput').addEventListener('keyup', updateSelectedCount);
        });

        function openExtractModal() {
            const selectedFolders = Array.from(document.querySelectorAll('.item-checkbox:checked')).filter(cb => {
                const row = cb.closest('tr');
                return row && row.querySelector('.bi-folder-fill');
            }).map(cb => cb.value);

            if (selectedFolders.length === 0) return;

            document.getElementById('extractMessage').innerHTML =
                'Se extraerán todos los vídeos de <strong>' + selectedFolders.length + '</strong> carpeta(s):';

            const container = document.getElementById('extractFoldersContainer');
            container.innerHTML = '<ul class="small text-muted mb-3">' +
                selectedFolders.map(f => '<li>' + f + '</li>').join('') + '</ul>';

            // Añadir inputs hidden con las carpetas
            selectedFolders.forEach(folder => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'extract_folders[]';
                input.value = folder;
                container.appendChild(input);
            });

            document.getElementById('extractDestName').value = '';

            var modal = new bootstrap.Modal(document.getElementById('extractModal'));
            modal.show();
        }

        function confirmDelete(name, type) {
            document.getElementById('deleteItemsContainer').innerHTML = ''; // Limpiar selecciones multiples
            document.getElementById('modalMessage').innerHTML = '¿Eliminar <strong class="text-danger">' + name + '</strong>?';
            document.getElementById('deleteItemInput').value = name;
            document.getElementById('cleanItemInput').disabled = true; // Desactivar el otro input
            document.getElementById('deleteItemInput').disabled = false;

            // UI Handling
            document.getElementById('renameInputContainer').style.display = 'none';
            document.getElementById('modalSubmitBtn').className = 'btn btn-danger';
            document.getElementById('modalSubmitBtn').textContent = 'Eliminar';

            const warning = document.getElementById('deleteWarning');
            if (type === 'folder') {
                warning.style.display = 'block';
            } else {
                warning.style.display = 'none';
            }

            var modal = new bootstrap.Modal(document.getElementById('deleteModal'));
            modal.show();
        }

        function confirmClean(name) {
            document.getElementById('modalMessage').innerHTML = 'Confirmar <strong>duplicación y limpieza</strong> para:<br><strong>' + name + '</strong>';
            document.getElementById('cleanItemInput').value = name;
            document.getElementById('deleteItemInput').disabled = true; // Desactivar el otro input
            document.getElementById('cleanItemInput').disabled = false;

            // Calcular nombre limpio en JS
            var ext = name.includes('.') ? name.split('.').pop() : '';
            var nameOnly = name.includes('.') ? name.substring(0, name.lastIndexOf('.')) : name;

            // 1. Tags
            var newName = nameOnly.replace(/\[.*?\]/g, '').replace(/\(.*?\)/g, '');
            // 2. Puntos/guiones bajos
            newName = newName.replace(/[._]/g, ' ');
            // 3. Simbolos (mantener unicode letras, nums, espacios, guiones)
            newName = newName.replace(/[^a-zA-Z0-9\s\-\u00C0-\u017F]/g, '');

            // 4. Espacios
            newName = newName.replace(/\s+/g, ' ').trim();

            var finalName = newName + (ext ? '.' + ext : '');

            // Mostrar input
            document.getElementById('newItemName').value = finalName;
            document.getElementById('renameInputContainer').style.display = 'block';

            document.getElementById('deleteWarning').style.display = 'none';

            document.getElementById('modalSubmitBtn').className = 'btn btn-success text-white';
            document.getElementById('modalSubmitBtn').textContent = 'Duplicar';

            var modal = new bootstrap.Modal(document.getElementById('deleteModal'));
            modal.show();
        }

        // Sincronizar campo de texto con input oculto antes de enviar
        document.getElementById('actionForm').addEventListener('submit', function() {
            document.getElementById('newNameInputHidden').value = document.getElementById('newItemName').value;
        });

        function openRenameModal(name) {
            document.getElementById('deleteItemsContainer').innerHTML = '';
            document.getElementById('modalMessage').innerHTML = 'Renombrar: <strong>' + name + '</strong>';

            // Reutilizar el formulario de acción
            const form = document.getElementById('actionForm');
            // Limpiar inputs antiguos
            document.getElementById('deleteItemInput').disabled = true;
            document.getElementById('cleanItemInput').disabled = true;

            // Crear o asegurar input de rename
            let renameInput = document.getElementById('renameItemInput');
            if (!renameInput) {
                renameInput = document.createElement('input');
                renameInput.type = 'hidden';
                renameInput.name = 'rename_item';
                renameInput.id = 'renameItemInput';
                form.appendChild(renameInput);
            }
            renameInput.disabled = false;
            renameInput.value = name;

            document.getElementById('newItemName').value = name;
            document.getElementById('renameInputContainer').style.display = 'block';
            document.getElementById('deleteWarning').style.display = 'none';

            document.getElementById('modalSubmitBtn').className = 'btn btn-primary';
            document.getElementById('modalSubmitBtn').textContent = 'Guardar Cambios';

            var modal = new bootstrap.Modal(document.getElementById('deleteModal'));
            modal.show();
        }

        // -------- PORTAPAPELES --------
        // Formulario oculto para acciones de portapapeles (copiar/cortar)
        const _clipForm = document.createElement('form');
        _clipForm.method = 'POST';
        _clipForm.style.display = 'none';
        _clipForm.innerHTML = `
            <input type="hidden" name="clipboard_set" value="1">
            <input type="hidden" name="clipboard_op" id="_clipOp" value="copy">
            <div id="_clipItemsContainer"></div>
        `;
        document.body.appendChild(_clipForm);

        function clipboardAction(op) {
            const checked = Array.from(document.querySelectorAll('.item-checkbox:checked'));
            if (checked.length === 0) return;

            document.getElementById('_clipOp').value = op;
            const container = document.getElementById('_clipItemsContainer');
            container.innerHTML = '';
            checked.forEach(cb => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'clipboard_items[]';
                input.value = cb.value;
                container.appendChild(input);
            });
            // Mantener la ruta actual en el POST redirect
            const currentPath = new URLSearchParams(window.location.search).get('path') || '';
            _clipForm.action = '?path=' + encodeURIComponent(currentPath);
            _clipForm.submit();
        }

        let currentSort = {
            column: -1,
            direction: 'asc'
        };

        function sortTable(columnIndex, type) {
            const table = document.querySelector('table');
            const tbody = table.querySelector('tbody');
            const rows = Array.from(tbody.querySelectorAll('tr:not(.empty-row)'));

            // Toggle direction
            if (currentSort.column === columnIndex) {
                currentSort.direction = currentSort.direction === 'asc' ? 'desc' : 'asc';
            } else {
                currentSort.column = columnIndex;
                currentSort.direction = 'asc';
            }

            // Update icons
            document.querySelectorAll('.sort-icon').forEach(icon => {
                icon.className = 'bi bi-arrow-down-up sort-icon';
                icon.classList.remove('sort-active');
            });
            const activeIcon = document.getElementById(`sort-icon-${columnIndex}`);
            if (activeIcon) {
                activeIcon.className = currentSort.direction === 'asc' ? 'bi bi-sort-down sort-icon sort-active' : 'bi bi-sort-up sort-icon sort-active';
            }

            const dataAttr = columnIndex === 1 ? 'data-name' : (columnIndex === 3 ? 'data-size' : 'data-time');

            rows.sort((a, b) => {
                let valA = a.getAttribute(dataAttr);
                let valB = b.getAttribute(dataAttr);

                if (type === 'number') {
                    valA = parseFloat(valA);
                    valB = parseFloat(valB);
                }

                if (valA < valB) return currentSort.direction === 'asc' ? -1 : 1;
                if (valA > valB) return currentSort.direction === 'asc' ? 1 : -1;
                return 0;
            });

            // Re-append rows
            rows.forEach(row => tbody.appendChild(row));
        }

        function searchTrailer(name) {
            // Limpiar nombre: quitar extensiones, tags [xxx], (xxx), puntos, etc.
            let cleanName = name;
            if (cleanName.includes('.')) {
                cleanName = cleanName.substring(0, cleanName.lastIndexOf('.'));
            }
            // Quitar tags comunes y limpiar basura
            cleanName = cleanName.replace(/\[.*?\]/g, '')
                .replace(/\(.*?\)/g, '')
                .replace(/[._\-]/g, ' ')
                .replace(/\s+/g, ' ')
                .trim();

            const query = encodeURIComponent(`trailer ESPAÑOL ${cleanName}`);
            const url = `https://www.youtube.com/results?search_query=${query}`;
            window.open(url, '_blank');
        }

        // -------- POSTERS DE IMDB --------
        (function() {
            const cells = document.querySelectorAll('.poster-cell');
            if (cells.length === 0) return;

            const BATCH_SIZE = 5;
            const queue = Array.from(cells);
            const isAdmin = document.getElementById('selectAll') !== null;

            function processNext() {
                if (queue.length === 0) return;
                const batch = queue.splice(0, BATCH_SIZE);
                const promises = batch.map(cell => {
                    const folder = cell.getAttribute('data-folder');
                    if (!folder) return Promise.resolve();
                    return fetch('imdb_search.php?q=' + encodeURIComponent(folder))
                        .then(r => r.json())
                        .then(data => {
                            if (data.found && data.poster) {
                                const img = document.createElement('img');
                                img.src = data.poster;
                                img.alt = data.title + (data.year ? ' (' + data.year + ')' : '');
                                if (cell.classList.contains('card-img-top')) {
                                    img.className = 'card-img-top';
                                } else {
                                    img.className = 'poster-thumb';
                                }
                                img.title = data.title + (data.year ? ' (' + data.year + ')' : '') + '\nHaz clic para ver el póster';
                                img.loading = 'lazy';
                                if (data.imdb_url) {
                                    img.style.cursor = 'pointer';
                                    if (!cell.closest('a') && !cell.closest('[data-nav]')) {
                                        img.onclick = function() {
                                            var modalImg = document.getElementById('posterModalImage');
                                            var modalTitle = document.getElementById('posterModalTitle');
                                            var modalLink = document.getElementById('posterModalLink');
                                            var loader = document.getElementById('posterModalLoader');

                                            modalTitle.textContent = data.title + (data.year ? ' (' + data.year + ')' : '');
                                            modalLink.href = data.imdb_url;

                                            document.getElementById('posterModalRating').textContent = data.rating ? '★ ' + data.rating : '';
                                            document.getElementById('posterModalGenre').textContent = data.genre || '';
                                            document.getElementById('posterModalRuntime').textContent = data.runtime || '';
                                            document.getElementById('posterModalPlot').textContent = data.plot || '';

                                            loader.classList.remove('d-none');
                                            modalImg.classList.add('d-none');
                                            modalImg.src = '';

                                            var largePoster = data.poster.replace(/SX\d+/i, 'SX600').replace(/UY\d+/i, 'UY900');
                                            modalImg.src = largePoster;
                                            modalImg.onload = function() {
                                                loader.classList.add('d-none');
                                                modalImg.classList.remove('d-none');
                                            };
                                            modalImg.onerror = function() {
                                                modalImg.src = data.poster;
                                                modalImg.onerror = null;
                                            };

                                            var modal = new bootstrap.Modal(document.getElementById('posterModal'));
                                            modal.show();
                                        };
                                    }
                                }
                                cell.innerHTML = '';
                                cell.appendChild(img);
                            } else {
                                cell.innerHTML = '<div class="poster-placeholder"><i class="bi bi-film"></i></div>';
                            }
                        })
                        .catch(() => {
                            cell.innerHTML = '<div class="poster-placeholder"><i class="bi bi-film"></i></div>';
                        });
                });

                Promise.all(promises).then(() => {
                    if (queue.length > 0) {
                        setTimeout(processNext, 300);
                    }
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', processNext);
            } else {
                processNext();
            }
        })();

        // -------- GESTIÓ D'USUARIS --------
        function openUserModal() {
            resetUserForm();
            var modal = new bootstrap.Modal(document.getElementById('userModal'));
            modal.show();
        }

        function editUser(user) {
            document.getElementById('userOldname').value = user.user;
            document.getElementById('userUsername').value = user.user;
            document.getElementById('userPassword').value = '';
            document.getElementById('userPassword').placeholder = 'Nova contrasenya (deixa buit)';
            document.getElementById('userRole').value = user.role;
            document.getElementById('userCreateField').value = '';
            document.getElementById('userUpdateField').value = '1';
            document.getElementById('userFormTitle').textContent = 'Editar usuari';
            document.getElementById('userSubmitText').textContent = 'Guardar';
            document.getElementById('userCancelEdit').style.display = '';
        }

        function resetUserForm() {
            document.getElementById('userOldname').value = '';
            document.getElementById('userUsername').value = '';
            document.getElementById('userPassword').value = '';
            document.getElementById('userPassword').placeholder = 'Contrasenya (deixa buit per no canviar)';
            document.getElementById('userRole').value = 'user';
            document.getElementById('userCreateField').value = '1';
            document.getElementById('userUpdateField').value = '';
            document.getElementById('userFormTitle').textContent = 'Nou usuari';
            document.getElementById('userSubmitText').textContent = 'Crear';
            document.getElementById('userCancelEdit').style.display = 'none';
        }

        // -------- CONVERSIÓN DE VÍDEO --------
        (function() {
            var convertBtns = document.querySelectorAll('.convert-btn');
            if (convertBtns.length === 0) return;

            var token = document.querySelector('input[name="csrf_token"]');
            var csrfToken = token ? token.value : '';

            var pollers = {};

            function getFileBaseName(file) {
                var dot = file.lastIndexOf('.');
                return dot > 0 ? file.substring(0, dot) : file;
            }

            function getExt(file) {
                var dot = file.lastIndexOf('.');
                return dot > 0 ? file.substring(dot) : '';
            }

            fetch('convert.php?action=list')
                .then(function(r) { return r.json(); })
                .then(function(conversions) {
                    convertBtns.forEach(function(btn) {
                        var file = btn.getAttribute('data-file');
                        var fileName = btn.getAttribute('data-file-name');
                        var baseName = getFileBaseName(fileName);
                        var webFileName = baseName + '_web.mp4';
                        var fileDir = file.substring(0, file.length - fileName.length);
                        var webRelative = fileDir + webFileName;

                        var conv = conversions.find(function(c) {
                            return c.inputRelative === file;
                        });

                        if (conv && conv.status === 'running') {
                            setConverting(btn);
                            pollConversion(conv.id, btn, file);
                        } else if (conv && conv.status === 'pending') {
                            setPending(btn);
                        } else if (conv && conv.status === 'completed') {
                            setCompleted(btn, webRelative);
                        } else if (conv && conv.status === 'failed') {
                            setFailed(btn, conv.error, file);
                        } else {
                            setReady(btn, file);
                        }
                    });
                })
                .catch(function() {
                    convertBtns.forEach(function(btn) {
                        setReady(btn, btn.getAttribute('data-file'));
                    });
                });

            function setReady(btn, file) {
                btn.innerHTML = '<i class="bi bi-arrow-repeat"></i>';
                btn.className = 'btn btn-sm btn-outline-warning action-btn me-1 convert-btn';
                btn.title = 'Convertir a MP4';
                btn.onclick = function() { startConversion(file, btn); };
                btn.style.display = '';
            }

            function setConverting(btn) {
                btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
                btn.className = 'btn btn-sm btn-outline-primary action-btn me-1 convert-btn';
                btn.title = 'Convirtiendo...';
                btn.onclick = function() { window.location.href = 'conversiones.php'; };
                btn.style.display = '';
            }

            function setPending(btn) {
                btn.innerHTML = '<i class="bi bi-clock"></i>';
                btn.className = 'btn btn-sm btn-outline-secondary action-btn me-1 convert-btn';
                btn.title = 'En cola...';
                btn.onclick = function() { window.location.href = 'conversiones.php'; };
                btn.style.display = '';
            }

            function setCompleted(btn, webRelative) {
                btn.innerHTML = '<i class="bi bi-play-circle-fill"></i>';
                btn.className = 'btn btn-sm btn-outline-success action-btn me-1 convert-btn';
                btn.title = 'Reproducir MP4 Web';
                btn.onclick = function() {
                    fetch('convert.php?action=gentoken&file=' + encodeURIComponent(webRelative))
                        .then(function(r) { return r.json(); })
                        .then(function(d) {
                            if (d.token) {
                                var url = 'serve.php?file=' + encodeURIComponent(webRelative) + '&token=' + d.token;
                                playVideo(url, btn.getAttribute('data-file-name').replace(/\.[^.]+$/, '') + '_web.mp4');
                            }
                        });
                };
                btn.style.display = '';
            }

            function setFailed(btn, error, file) {
                btn.innerHTML = '<i class="bi bi-exclamation-triangle"></i>';
                btn.className = 'btn btn-sm btn-outline-danger action-btn me-1 convert-btn';
                btn.title = 'Error: ' + (error || 'Desconocido') + ' (clic para reintentar)';
                btn.onclick = function() { startConversion(file, btn); };
                btn.style.display = '';
            }

            function startConversion(file, btn) {
                btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
                btn.title = 'Iniciando...';
                btn.onclick = null;

                var form = new FormData();
                form.append('csrf_token', csrfToken);
                form.append('file', file);

                fetch('convert.php?action=start', { method: 'POST', body: form })
                    .then(function(r) { return r.json(); })
                    .then(function(data) {
                        if (data.error) {
                            alert(data.error);
                            setFailed(btn, data.error, file);
                            return;
                        }
                        if (data.status === 'running') {
                            setConverting(btn);
                            pollConversion(data.id, btn, file);
                        } else {
                            setPending(btn);
                        }
                    })
                    .catch(function(err) {
                        alert('Error al iniciar la conversi\u00f3n: ' + err.message);
                        setReady(btn, file);
                    });
            }

            function pollConversion(id, btn, file) {
                if (pollers[id]) return;
                pollers[id] = setInterval(function() {
                    fetch('convert.php?action=status&id=' + id)
                        .then(function(r) { return r.json(); })
                        .then(function(data) {
                            if (data.status === 'completed') {
                                clearInterval(pollers[id]);
                                delete pollers[id];
                                var baseName = getFileBaseName(file);
                                var fileDir = file.substring(0, file.length - btn.getAttribute('data-file-name').length);
                                var webRelative = fileDir + baseName + '_web.mp4';
                                setCompleted(btn, webRelative);
                            } else if (data.status === 'failed') {
                                clearInterval(pollers[id]);
                                delete pollers[id];
                                setFailed(btn, data.error, file);
                            }
                        });
                }, 3000);
            }
        })();
    </script>
</body>

</html>