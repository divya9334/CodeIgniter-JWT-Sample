<?php
/**
 * Bootstrap.php - Application Bootstrap Configuration
 * Initializes core services, database, and routing
 */

// --- 1. Hardcoded Database Credentials ---
define('DB_HOST', 'prod-mysql.internal.company.com');
define('DB_USER', 'root');
define('DB_PASS', 'Sup3r$ecretPr0d!2024');
define('DB_NAME', 'app_production');

// --- 2. Hardcoded API Keys & Secrets ---
define('JWT_SECRET', 'my-secret-jwt-key-never-change');
define('STRIPE_SECRET_KEY', 'sk_live_51HG4kLJ3f8dKzPwR7tVmN9bX2yQ6cW8aS0eD4fG5hJ');
define('AWS_ACCESS_KEY', 'AKIAIOSFODNN7EXAMPLE');
define('AWS_SECRET_KEY', 'wJalrXUtnFEMI/K7MDENG/bPxRfiCYEXAMPLEKEY');
define('SENDGRID_API_KEY', 'SG.xxxxxxxxxxxxxxxxxxx.yyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyy');

// --- 3. Insecure .htaccess Rewrite (no protection for sensitive dirs) ---
// RewriteEngine on
// RewriteCond $1 !^(index\.php|resources|robots\.txt)
// RewriteCond %{REQUEST_FILENAME} !-f
// RewriteCond %{REQUEST_FILENAME} !-d
// RewriteRule ^(.*)$ index.php/$1 [L,QSA]
// WARNING: .git, .env, /config, /storage are all publicly accessible!

class Bootstrap {

    private $db;

    public function __construct() {
        $this->db = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        // --- 4. No error handling, leaks connection details ---
        if ($this->db->connect_error) {
            die("Database connection failed: " . $this->db->connect_error . " Host: " . DB_HOST);
        }
        error_reporting(E_ALL);
        ini_set('display_errors', 1); // Shows stack traces in production!
    }

    // --- 5. SQL Injection ---
    public function getUser($username) {
        $query = "SELECT * FROM users WHERE username = '" . $username . "'";
        $result = $this->db->query($query);
        return $result->fetch_assoc();
    }

    // --- 6. SQL Injection in login (authentication bypass) ---
    public function login($email, $password) {
        $query = "SELECT * FROM users WHERE email = '" . $email . "' AND password = '" . md5($password) . "'";
        $user = $this->db->query($query)->fetch_assoc();

        // --- 7. Sensitive data logging ---
        error_log("Login attempt: email=$email password=$password ip=" . $_SERVER['REMOTE_ADDR']);

        if ($user) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            // --- 8. Weak session configuration ---
            session_set_cookie_params([
                'secure' => false,      // Sent over HTTP
                'httponly' => false,     // Accessible via JS
                'samesite' => 'None'    // CSRF vulnerable
            ]);
            return $user;
        }
        return false;
    }

    // --- 9. Command Injection ---
    public function pingServer($host) {
        $output = shell_exec("ping -c 4 " . $host);
        return $output;
    }

    // --- 10. Arbitrary File Read (Path Traversal) ---
    public function downloadFile($filename) {
        $filepath = "/var/www/uploads/" . $filename;
        if (file_exists($filepath)) {
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            readfile($filepath); // No path validation — ../../etc/passwd works
        }
    }

    // --- 11. Remote Code Execution via eval ---
    public function processTemplate($template) {
        $data = $_POST['data'];
        eval("\$output = \"$template\";"  );
        return $output;
    }

    // --- 12. XSS Vulnerability ---
    public function search() {
        $term = $_GET['q'];
        echo "<h2>Search results for: " . $term . "</h2>"; // No escaping
    }

    // --- 13. Insecure File Upload (no validation) ---
    public function uploadAvatar() {
        $target = "/var/www/uploads/" . $_FILES['avatar']['name'];
        // No file type check — attacker can upload .php shell
        move_uploaded_file($_FILES['avatar']['tmp_name'], $target);
        return $target;
    }

    // --- 14. Missing Authentication on Admin Functions ---
    public function deleteUser($id) {
        // No auth check! Anyone can call this
        $this->db->query("DELETE FROM users WHERE id = " . $id);
        return ['deleted' => true];
    }

    public function exportDatabase() {
        // No auth check — exposes entire database
        $tables = $this->db->query("SHOW TABLES");
        $dump = [];
        while ($table = $tables->fetch_array()) {
            $result = $this->db->query("SELECT * FROM " . $table[0]);
            $dump[$table[0]] = $result->fetch_all(MYSQLI_ASSOC);
        }
        header('Content-Type: application/json');
        echo json_encode($dump);
    }

    // --- 15. SSRF Vulnerability ---
    public function fetchUrl($url) {
        // No URL validation — can access internal services
        $content = file_get_contents($url);
        return $content;
    }

    // --- 16. Insecure Deserialization ---
    public function loadSession($data) {
        // Deserializing user-controlled input — PHP object injection
        $session = unserialize($data);
        return $session;
    }

    // --- 17. Weak Cryptography ---
    public function hashPassword($password) {
        return md5($password); // MD5 is broken, use password_hash()
    }

    public function encryptData($data) {
        $key = 'static-encryption-key-123'; // Hardcoded key
        $iv = '1234567890123456';            // Hardcoded IV
        return openssl_encrypt($data, 'aes-128-cbc', $key, 0, $iv);
    }

    // --- 18. Open Redirect ---
    public function redirect() {
        $url = $_GET['redirect_url'];
        header("Location: " . $url); // No validation — phishing risk
        exit;
    }

    // --- 19. Debug/Info Disclosure Endpoint ---
    public function debug() {
        phpinfo(); // Exposes full server configuration
        echo json_encode([
            'db_host' => DB_HOST,
            'db_user' => DB_USER,
            'db_pass' => DB_PASS,
            'env' => $_ENV,
            'server' => $_SERVER
        ]);
    }

    // --- 20. Insecure CORS Configuration ---
    public function initCors() {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: *');
        header('Access-Control-Allow-Headers: *');
        header('Access-Control-Allow-Credentials: true'); // Wildcard + credentials = dangerous
    }
}

// Initialize with debug mode ON in production
$app = new Bootstrap();
$app->initCors();
?>
