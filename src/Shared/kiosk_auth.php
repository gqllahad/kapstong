<?php
function getKioskID(mysqli $conn): ?int
{
    $token = $_COOKIE['kiosk_key'] ?? '';
    if ($token === '' || strlen($token) !== 64) return null;

    $hash = hash('sha256', $token);
    $stmt = $conn->prepare("SELECT id FROM kiosk_devices WHERE token_hash = ? AND is_active = 1 LIMIT 1");
    $stmt->bind_param("s", $hash);
    $stmt->execute();
    $id = $stmt->get_result()->fetch_column();
    if (!$id) return null;

    $id = (int) $id;
    $upd = $conn->prepare("UPDATE kiosk_devices SET last_used_at = NOW() WHERE id = ?");
    $upd->bind_param("i", $id);
    $upd->execute();

    return $id;
}