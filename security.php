<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$auth_enabled = true;
$usersFile = __DIR__ . '/.users.json';

function usersLoad() {
    global $usersFile;
    if (!file_exists($usersFile)) {
        return usersMigrate();
    }
    $data = file_get_contents($usersFile);
    $users = json_decode($data, true);
    return is_array($users) ? $users : [];
}

function usersSave($users) {
    global $usersFile;
    file_put_contents($usersFile, json_encode($users, JSON_PRETTY_PRINT), LOCK_EX);
}

function usersMigrate() {
    $defaults = [
        ['user' => 'PiOscar', 'pass' => password_hash('X89klt_2026', PASSWORD_DEFAULT), 'role' => 'admin'],
        ['user' => 'Familia!', 'pass' => password_hash('movi556', PASSWORD_DEFAULT), 'role' => 'user'],
    ];
    usersSave($defaults);
    return $defaults;
}

function usersCreate($username, $password, $role) {
    $users = usersLoad();
    foreach ($users as $u) {
        if ($u['user'] === $username) {
            return false;
        }
    }
    $users[] = ['user' => $username, 'pass' => password_hash($password, PASSWORD_DEFAULT), 'role' => $role];
    usersSave($users);
    return true;
}

function usersUpdate($oldUsername, $newUsername, $password, $role) {
    $users = usersLoad();
    foreach ($users as &$u) {
        if ($u['user'] === $oldUsername) {
            $u['user'] = $newUsername;
            if (!empty($password)) {
                $u['pass'] = password_hash($password, PASSWORD_DEFAULT);
            }
            $u['role'] = $role;
            usersSave($users);
            return true;
        }
    }
    return false;
}

function usersDelete($username) {
    $users = usersLoad();
    $adminCount = 0;
    foreach ($users as $u) {
        if ($u['role'] === 'admin') $adminCount++;
    }
    if ($adminCount <= 1) {
        foreach ($users as $u) {
            if ($u['user'] === $username && $u['role'] === 'admin') {
                return false;
            }
        }
    }
    $filtered = array_values(array_filter($users, function($u) use ($username) {
        return $u['user'] !== $username;
    }));
    if (count($filtered) === count($users)) return false;
    usersSave($filtered);
    return true;
}

function checkSessionTimeout() {
    $timeout = 7200;
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout) {
        $_SESSION = array();
        session_destroy();
        header('Location: index.php');
        exit;
    }
    $_SESSION['last_activity'] = time();
}

function csrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfVerify($token) {
    return !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function tokenGenerate($filePath) {
    $tokenDir = __DIR__ . '/.tokens';
    if (!is_dir($tokenDir)) {
        @mkdir($tokenDir, 0700, true);
    }
    $token = bin2hex(random_bytes(16));
    $data = json_encode([
        'file' => $filePath,
        'expires' => time() + 7200
    ]);
    file_put_contents("$tokenDir/$token.json", $data, LOCK_EX);
    return $token;
}

function tokenVerify($token) {
    $path = __DIR__ . '/.tokens/' . $token . '.json';
    if (!file_exists($path)) return null;
    $data = json_decode(file_get_contents($path), true);
    if (!$data || $data['expires'] < time()) {
        @unlink($path);
        return null;
    }
    return $data['file'];
}

function applySecurityHeaders() {
    header("X-Frame-Options: SAMEORIGIN");
    header("X-XSS-Protection: 1; mode=block");
    header("X-Content-Type-Options: nosniff");
    header("Referrer-Policy: strict-origin-when-cross-origin");
}

function requireAuth($enabled) {
    if (!$enabled) {
        return ['role' => 'admin', 'user' => 'invitado'];
    }

    // Token-based auth (per VLC/download sense sessió)
    $token = $_GET['token'] ?? '';
    if (!empty($token)) {
        $tokenFile = tokenVerify($token);
        if ($tokenFile !== null) {
            return ['role' => 'user', 'user' => 'token', 'token_file' => $tokenFile];
        }
    }

    if (isset($_GET['logout'])) {
        $_SESSION = array();
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
        }
        session_destroy();
        header("Location: index.php");
        exit;
    }

    $users = usersLoad();
    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_user']) && isset($_POST['login_pass'])) {
        foreach ($users as $u) {
            if ($_POST['login_user'] === $u['user'] && password_verify($_POST['login_pass'], $u['pass'])) {
                $_SESSION['auth_user'] = $u;
                $_SESSION['last_activity'] = time();
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                header("Location: index.php" . (isset($_GET['path']) ? "?path=" . urlencode($_GET['path']) : ""));
                exit;
            }
        }
        $error = "Usuario o contraseña incorrectos.";
    }

    if (isset($_SESSION['auth_user'])) {
        checkSessionTimeout();
        return $_SESSION['auth_user'];
    }

    showLoginForm($error);
    exit;
}

function showLoginForm($error = '') {
?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Login - Explorador de Archivos</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
        <style>
            body {
                background-color: #f8f9fa;
                display: flex;
                align-items: center;
                justify-content: center;
                height: 100vh;
                margin: 0;
            }
            .login-card {
                width: 100%;
                max-width: 400px;
                padding: 2rem;
                border-radius: 1rem;
                box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
                background: white;
            }
            .login-icon {
                font-size: 3rem;
                color: #0d6efd;
                margin-bottom: 1rem;
            }
        </style>
    </head>
    <body>
        <div class="login-card text-center">
            <i class="bi bi-shield-lock login-icon"></i>
            <h2 class="mb-4">Acceso al Sistema</h2>
            <?php if ($error): ?>
                <div class="alert alert-danger mb-3 py-2 small"><?php echo $error; ?></div>
            <?php endif; ?>
            <form method="POST">
                <div class="form-floating mb-3">
                    <input type="text" name="login_user" class="form-control" id="uInput" placeholder="Usuario" required autofocus>
                    <label for="uInput">Usuario</label>
                </div>
                <div class="form-floating mb-3">
                    <input type="password" name="login_pass" class="form-control" id="pInput" placeholder="Contraseña" required>
                    <label for="pInput">Contraseña</label>
                </div>
                <button class="btn btn-primary w-100 py-2" type="submit">Entrar</button>
            </form>
            <p class="mt-4 mb-0 text-muted small">&copy; 2026 Torrent-Complete</p>
        </div>
    </body>
    </html>
<?php
}

function validatePath($root, $requestPath = '') {
    $realBase = realpath($root);
    if ($realBase === false) {
        throw new Exception("El directorio raíz no existe: " . $root);
    }
    $targetPath = realpath($root . DIRECTORY_SEPARATOR . $requestPath);
    if ($targetPath === false || strpos($targetPath, $realBase) !== 0) {
        $targetPath = $realBase;
        $requestPath = '';
    }
    return ['path' => $targetPath, 'relativePath' => $requestPath, 'realBase' => $realBase];
}

function applySecurity() {
    applySecurityHeaders();
    global $auth_enabled;
    return requireAuth($auth_enabled);
}

$currentUser = applySecurity();
