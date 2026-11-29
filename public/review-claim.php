<?php

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: received-claims.php');
    exit;
}

$claim_id = filter_input(
    INPUT_POST,
    'claim_id',
    FILTER_VALIDATE_INT
);

$action = filter_input(INPUT_POST, 'action');

// Validation

if (!$claim_id || $claim_id < 1
    || !in_array($action, ['approve', 'reject'], true)) {

    header('Location: received-claims.php?error=invalid');
    exit;
}

try {

    $stmt = $pdo->prepare(
        "SELECT c.listing_id
         FROM claims c
         JOIN listings l
            ON c.listing_id = l.listing_id
         WHERE c.claim_id = ?
         AND l.reporter_id = ?"
    );

    $stmt->execute([$claim_id, $user_id]);

    $claim = $stmt->fetch();

    if (!$claim) {

        header('Location: received-claims.php?error=not_found');
        exit;
    }

    $listing_id = $claim['listing_id'];

    $stmt = $pdo->prepare(
        "SELECT * FROM listings
         WHERE listing_id = ?
         AND reporter_id = ?
         AND type = 'found'
         AND status = 'open'"
    );

    $stmt->execute([$listing_id, $user_id]);

    $listing = $stmt->fetch();

    if (!$listing) {

        header('Location: received-claims.php?error=unavailable');
        exit;
    }

    $status = $action === 'approve'
        ? 'approved'
        : 'rejected';

    $stmt = $pdo->prepare(
        "UPDATE claims
         SET status = ?,
             reviewed_by = ?,
             reviewed_at = NOW()
         WHERE claim_id = ?
         AND listing_id = ?
         AND status = 'pending'"
    );

    $stmt->execute([
        $status,
        $user_id,
        $claim_id,
        $listing_id
    ]);

    if ($stmt->rowCount() === 0) {

        header('Location: received-claims.php?error=unavailable');
        exit;
    }

    if ($action === 'approve') {

        $stmt = $pdo->prepare(
            "UPDATE claims
             SET status = 'rejected',
                 reviewed_by = ?,
                 reviewed_at = NOW()
             WHERE listing_id = ?
             AND claim_id != ?
             AND status = 'pending'"
        );

        $stmt->execute([
            $user_id,
            $listing_id,
            $claim_id
        ]);

        $stmt = $pdo->prepare(
            "UPDATE listings
             SET status = 'claimed'
             WHERE listing_id = ?"
        );

        $stmt->execute([$listing_id]);
    }

    header('Location: received-claims.php?success=' . $status);
    exit;

} catch (PDOException $e) {

    error_log($e->getMessage());

    header('Location: received-claims.php?error=failed');
    exit;
}
