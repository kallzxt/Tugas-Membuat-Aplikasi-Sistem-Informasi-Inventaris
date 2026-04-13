<?php
// auth_helper.php - Middleware dan Helper Keamanan Terenkripsi

/**
 * Inisialisasi Session yang aman
 */
function secure_session_start() {
    if (session_status() === PHP_SESSION_NONE) {
        $session_lifetime = 86400; // 24 Jam
        session_set_cookie_params([
            'lifetime' => $session_lifetime,
            'path' => '/',
            'domain' => '', 
            'secure' => isset($_SERVER['HTTPS']) || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https'),
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
        
        session_start();
        
        // Anti Session Fixation: Regenerasi ID secara periodik
        if (!isset($_SESSION['created_at'])) {
            $_SESSION['created_at'] = time();
        } elseif (time() - $_SESSION['created_at'] > 1800) { // Setiap 30 menit
            session_regenerate_id(true);
            $_SESSION['created_at'] = time();
        }

        // Session Timeout Logic
        if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $session_lifetime)) {
            logout_user();
            header("Location: login.php?error=expired");
            exit();
        }
        $_SESSION['last_activity'] = time();
    }
}

/**
 * Middleware untuk proteksi halaman + Auto Login Remember Me
 */
function check_auth() {
    secure_session_start();
    
    // Jika tidak ada session, coba auto-login via cookie
    if (!isset($_SESSION['user_id'])) {
        if (isset($_COOKIE['remember_me'])) {
            handle_remember_me_login();
        }
    }

    // Cek ulang setelah percobaan auto-login
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }
}

/**
 * Logika Remember Me: Verifikasi & Token Rotation
 */
function handle_remember_me_login() {
    global $conn;
    $cookie = $_COOKIE['remember_me'] ?? '';
    if (empty($cookie)) return;

    $parts = explode(':', $cookie);
    if (count($parts) !== 2) return;

    list($selector, $validator) = $parts;

    $stmt = $conn->prepare("SELECT id, user_id, token_hash, expiry FROM user_tokens WHERE selector = ? AND expiry > NOW()");
    $stmt->bind_param("s", $selector);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $token_data = $result->fetch_assoc();
        
        // Verifikasi validator hash
        if (hash_equals($token_data['token_hash'], hash('sha256', $validator))) {
            // Login Berhasil - Ambil data user
            $user_stmt = $conn->prepare("SELECT id, username, nama_lengkap FROM users WHERE id = ? AND deleted_at IS NULL");
            $user_stmt->bind_param("i", $token_data['user_id']);
            $user_stmt->execute();
            $user = $user_stmt->get_result()->fetch_assoc();

            if ($user) {
                // Set Session
                $_SESSION["user_id"] = $user["id"];
                $_SESSION["username"] = $user["username"];
                $_SESSION["nama_lengkap"] = $user["nama_lengkap"];
                
                // TOKEN ROTATION: Hapus token lama, buat yang baru
                delete_remember_me_token($selector);
                create_remember_me_token($user['id']);
                
                log_audit("AUTO_LOGIN", "User login otomatis via Remember Me: " . $user['username']);
                return;
            }
        }
    }
    
    // Jika gagal atau token tidak valid, bersihkan cookie
    delete_remember_me_cookie();
}

/**
 * Buat Token Remember Me baru (Selector:Validator)
 */
function create_remember_me_token($user_id) {
    global $conn;
    $selector = bin2hex(random_bytes(6)); // 12 karakter
    $validator = bin2hex(random_bytes(32)); // 64 karakter
    $token_hash = hash('sha256', $validator);
    $expiry = date('Y-m-d H:i:s', time() + (30 * 86400)); // 30 Hari

    $stmt = $conn->prepare("INSERT INTO user_tokens (user_id, selector, token_hash, expiry) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $user_id, $selector, $token_hash, $expiry);
    
    if ($stmt->execute()) {
        setcookie('remember_me', "$selector:$validator", [
            'expires' => time() + (30 * 86400),
            'path' => '/',
            'domain' => '',
            'secure' => isset($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
    }
    $stmt->close();
}

function delete_remember_me_token($selector) {
    global $conn;
    $stmt = $conn->prepare("DELETE FROM user_tokens WHERE selector = ?");
    $stmt->bind_param("s", $selector);
    $stmt->execute();
    $stmt->close();
}

function delete_remember_me_cookie() {
    setcookie('remember_me', '', time() - 3600, '/');
}

function logout_user() {
    global $conn;
    secure_session_start();
    
    // Hapus Remember Me dari DB jika ada
    if (isset($_COOKIE['remember_me'])) {
        $parts = explode(':', $_COOKIE['remember_me']);
        if (count($parts) === 2) {
            delete_remember_me_token($parts[0]);
        }
        delete_remember_me_cookie();
    }

    $_SESSION = array();
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
    }
    session_destroy();
}

/**
 * Audit Logging & Security Helpers
 */
function log_audit($activity, $description = null) {
    global $conn;
    $user_id = $_SESSION['user_id'] ?? null;
    $ip = $_SERVER['REMOTE_ADDR'];
    $ua = $_SERVER['HTTP_USER_AGENT'];
    
    $stmt = $conn->prepare("INSERT INTO audit_logs (user_id, activity, description, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $user_id, $activity, $description, $ip, $ua);
    $stmt->execute();
    $stmt->close();
}

function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function check_rate_limit() {
    global $conn;
    $ip = $_SERVER['REMOTE_ADDR'];
    $limit_time = date('Y-m-d H:i:s', time() - 900);
    $stmt = $conn->prepare("SELECT COUNT(*) FROM login_attempts WHERE ip_address = ? AND attempt_time > ?");
    $stmt->bind_param("ss", $ip, $limit_time);
    $stmt->execute();
    $count = $stmt->get_result()->fetch_row()[0];
    if ($count >= 5) die("Terlalu banyak percobaan login. Silakan tunggu 15 menit.");
}

function record_login_attempt() {
    global $conn;
    $ip = $_SERVER['REMOTE_ADDR'];
    $stmt = $conn->prepare("INSERT INTO login_attempts (ip_address) VALUES (?)");
    $stmt->bind_param("s", $ip);
    $stmt->execute();
}
?>
