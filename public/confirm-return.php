<?php

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();

$page_title = 'Confirm Return - ReFind';

$errors = [];
$notes = '';

$user_id = $_SESSION['user_id'];

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header('Location: received-claims.php?error=invalid');
    exit;
}

$stmt = $pdo->prepare(
    "SELECT
        c.*,
        l.title,
        l.image_path,
        l.reporter_id,
        l.type AS listing_type,
        l.status AS listing_status,
        loc.name AS location_name,
        reporter.full_name AS reporter_name,
        claimant.full_name AS claimant_name,
        r.return_id

    FROM claims c

    JOIN listings l
        ON c.listing_id = l.listing_id

    JOIN locations loc
        ON l.location_id = loc.location_id

    JOIN users reporter
        ON l.reporter_id = reporter.user_id

    JOIN users claimant
        ON c.claimant_id = claimant.user_id

    LEFT JOIN returns r
        ON c.claim_id = r.claim_id

    WHERE c.claim_id = ?
    AND l.reporter_id = ?"
);

$stmt->execute([$id, $user_id]);

$claim = $stmt->fetch();

if (!$claim) {
    header('Location: received-claims.php?error=not_found');
    exit;
}

$can_return = $claim['status'] === 'approved'
    && $claim['listing_type'] === 'found'
    && $claim['listing_status'] === 'claimed'
    && empty($claim['return_id']);

if (!$can_return) {
    $errors['general'] = 'This item is not available for return confirmation.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $can_return) {

    $notes = trim((string) filter_input(INPUT_POST, 'notes'));

    // Validation

    $errors = [

        'notes' => mb_strlen($notes) <= 1000
            ? ''
            : 'Notes must not exceed 1000 characters.'

    ];

    $errors = array_filter($errors);

    if (empty($errors)) {

        try {

            $stmt = $pdo->prepare(
                "SELECT listing_id FROM listings
                 WHERE listing_id = ?
                 AND reporter_id = ?
                 AND type = 'found'
                 AND status = 'claimed'"
            );

            $stmt->execute([
                $claim['listing_id'],
                $user_id
            ]);

            $listing = $stmt->fetch();

            if (!$listing) {

                header('Location: received-claims.php?error=unavailable');
                exit;
            }

            $stmt = $pdo->prepare(
                "SELECT claimant_id FROM claims
                 WHERE claim_id = ?
                 AND listing_id = ?
                 AND status = 'approved'"
            );

            $stmt->execute([
                $id,
                $claim['listing_id']
            ]);

            $approved_claim = $stmt->fetch();

            if (!$approved_claim) {

                header('Location: received-claims.php?error=unavailable');
                exit;
            }

            $stmt = $pdo->prepare(
                "INSERT INTO returns
                 (claim_id, returned_by, received_by, notes)
                 VALUES (?, ?, ?, ?)"
            );

            $stmt->execute([
                $id,
                $user_id,
                $approved_claim['claimant_id'],
                $notes !== '' ? $notes : null
            ]);

            $stmt = $pdo->prepare(
                "UPDATE listings
                 SET status = 'resolved'
                 WHERE listing_id = ?"
            );

            $stmt->execute([$claim['listing_id']]);

            header('Location: received-claims.php?success=returned');
            exit;

        } catch (PDOException $e) {

            error_log($e->getMessage());

            $errors['general'] = ($e->errorInfo[1] ?? 0) == 1062
                ? 'This return has already been recorded.'
                : 'Could not confirm the return. Please try again.';
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<main class="site-main">

    <section class="auth-container report-container">

        <h1>Confirm Item Return</h1>

        <!-- Item information -->

        <div class="claim-item">

            <?php if (!empty($claim['image_path'])): ?>

                <img class="claim-item-image"
                     src="<?= sanitize($claim['image_path']) ?>"
                     alt="<?= sanitize($claim['title']) ?>">

            <?php else: ?>

                <div class="claim-item-image no-image">
                    No Image
                </div>

            <?php endif; ?>

            <div class="claim-item-info">

                <span class="claim-status <?= sanitize($claim['status']) ?>">
                    <?= ucfirst($claim['status']) ?>
                </span>

                <h2><?= sanitize($claim['title']) ?></h2>

                <p><?= sanitize($claim['location_name']) ?></p>

            </div>

        </div>

        <!-- Return information -->

        <div class="return-info">

            <p>
                <strong>Returned By:</strong>
                <?= sanitize($claim['reporter_name']) ?>
            </p>

            <p>
                <strong>Received By:</strong>
                <?= sanitize($claim['claimant_name']) ?>
            </p>

            <p>
                <strong>Listing Status:</strong>
                <?= ucfirst($claim['listing_status']) ?>
            </p>

        </div>

        <!-- General error -->

        <?= isset($errors['general'])
            ? '<p class="error-message">'
                . sanitize($errors['general']) . '</p>'
            : '' ?>

        <!-- Return form -->

        <?php if ($can_return): ?>

            <form method="POST"
                  action="confirm-return.php?id=<?= $id ?>"
                  onsubmit="return confirm('Has the item been physically returned?')"
                  novalidate>

                <label for="notes">Return Notes (Optional)</label>

                <textarea name="notes"
                          id="notes"
                          rows="5"
                          maxlength="1000"
                          placeholder="Add any information about the item return..."
                          class="<?= isset($errors['notes'])
                              ? 'input-error' : '' ?>"><?= sanitize($notes) ?></textarea>

                <span class="field-error"><?= sanitize($errors['notes'] ?? '') ?></span>

                <p class="claim-hint">
                    Only confirm after physically returning the item.
                </p>

                <button type="submit" class="btn btn-approve">
                    Confirm Return
                </button>

            </form>

        <?php endif; ?>

        <p>
            <a href="received-claims.php">
                Back to Received Claims
            </a>
        </p>

    </section>

</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>