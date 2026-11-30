<?php

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();

if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Access denied. Administrators only.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: admin.php?section=listings');
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header('Location: admin.php?section=listings&error=invalid');
    exit;
}

try {
    $stmt = $pdo->prepare(
        "UPDATE listings l
         LEFT JOIN claims c ON l.listing_id = c.listing_id AND c.status = 'pending'
         SET l.status = 'closed', c.status = 'rejected',
             c.reviewed_by = ?, c.reviewed_at = NOW()
         WHERE l.listing_id = ? AND l.status = 'open'"
    );
    $stmt->execute([$_SESSION['user_id'], $id]);

    $result = $stmt->rowCount() > 0 ? 'success=closed' : 'error=unavailable';
    header('Location: admin.php?section=listings&' . $result);
    exit;

} catch (PDOException $e) {
    error_log($e->getMessage());
    header('Location: admin.php?section=listings&error=failed');
    exit;
}
