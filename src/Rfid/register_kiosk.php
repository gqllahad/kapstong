<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once("../auth/auth_guard.php");
require_once("../Shared/kapstongConnection.php");

requireRole(['ADMIN']);

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    if ($name === '') {
        $msg = "Enter a kiosk name.";
    } else {
        try {
            $token = bin2hex(random_bytes(32));
            $hash  = hash('sha256', $token);
            $by    = $_SESSION['user_id'] ?? null;

            $stmt = $conn->prepare("INSERT INTO kiosk_devices (name, token_hash, created_by) VALUES (?, ?, ?)");
            $stmt->bind_param("ssi", $name, $hash, $by);
            $stmt->execute();

            if (headers_sent($file, $line)) {
                $msg = "Saved, but output already started in $file on line $line, so the cookie can't be set.";
            } else {
                setcookie('kiosk_key', $token, [
                    'expires'  => time() + 60 * 60 * 24 * 365,
                    'path'     => '/',
                    'httponly' => true,
                    'secure'   => !empty($_SERVER['HTTPS']),
                    'samesite' => 'Strict',
                ]);
                $msg = "This device is now registered as: " . htmlspecialchars($name);
            }
        } catch (Throwable $e) {
            $msg = "Error: " . htmlspecialchars($e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>Register Kiosk</title></head>
<body>
  <h2>Register this device as a kiosk</h2>
  <?php if ($msg) echo "<p>$msg</p>"; ?>
  <form method="post">
    <input name="name" placeholder="e.g. HR Front Desk" required>
    <button>Register this device</button>
  </form>
</body></html>