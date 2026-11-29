<?php

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();

$page_title = 'Claim Item - ReFind';

$errors = [];
$explanation = '';

$user_id = $_SESSION['user_id'];

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header('Location: listings.php');
    exit;
}

$stmt = $pdo->prepare(
    "SELECT l.*,
            loc.name AS location_name,
            u.full_name AS reporter_name
     FROM listings l

     JOIN locations loc
        ON l.location_id = loc.location_id

     JOIN users u
        ON l.reporter_id = u.user_id

     WHERE l.listing_id = ?"
);

$stmt->execute([$id]);

$listing = $stmt->fetch();

if (!$listing) {
    http_response_code(404);
    exit('Listing not found.');
}

$can_claim = $listing['type'] === 'found'
    && $listing['status'] === 'open'
    && (int) $listing['reporter_id'] !== (int) $user_id;

$stmt = $pdo->prepare(
    "SELECT claim_id FROM claims
     WHERE listing_id = ? AND claimant_id = ?"
);

$stmt->execute([$id, $user_id]);

$existing_claim = $stmt->fetch();

if ($existing_claim) {
    $can_claim = false;
    $errors['general'] = 'You have already claimed this item.';
} elseif (!$can_claim) {
    $errors['general'] = 'You cannot claim this item.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $can_claim) {

    $explanation = trim(
        (string) filter_input(INPUT_POST, 'explanation')
    );

    // Validation

    $errors = [

        'explanation' => mb_strlen($explanation) >= 20
                         && mb_strlen($explanation) <= 2000
            ? ''
            : 'Explanation must contain 20-2000 characters.'

    ];

    $errors = array_filter($errors);

    if (empty($errors)) {

        try {

            $stmt = $pdo->prepare(
                "SELECT listing_id FROM listings
                 WHERE listing_id = ?
                 AND type = 'found'
                 AND status = 'open'
                 AND reporter_id != ?"
            );

            $stmt->execute([$id, $user_id]);

            if (!$stmt->fetch()) {

                $can_claim = false;

                $errors['general'] =
                    'This item is no longer available for claims.';

            } else {

                $stmt = $pdo->prepare(
                    "INSERT INTO claims
                     (listing_id, claimant_id, explanation)
                     VALUES (?, ?, ?)"
                );

                $stmt->execute([
                    $id,
                    $user_id,
                    $explanation
                ]);

                header('Location: my-claims.php?success=created');
                exit;
            }

        } catch (PDOException $e) {

            error_log($e->getMessage());

            $errors['general'] = ($e->errorInfo[1] ?? 0) == 1062
                ? 'You have already claimed this item.'
                : 'Could not submit the claim. Please try again.';
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<main class="site-main">

    <section class="auth-container report-container">

        <h1>Claim This Item</h1>

        <!-- Listing information -->

        <div class="claim-item">

            <?php if (!empty($listing['image_path'])): ?>

                <img class="claim-item-image"
                     src="<?= sanitize($listing['image_path']) ?>"
                     alt="<?= sanitize($listing['title']) ?>">

            <?php else: ?>

                <div class="claim-item-image no-image">
                    No Image
                </div>

            <?php endif; ?>

            <div class="claim-item-info">

                <span class="listing-type <?= sanitize($listing['type']) ?>">
                    <?= ucfirst($listing['type']) ?>
                </span>

                <h2><?= sanitize($listing['title']) ?></h2>

                <p>
                    <?= sanitize($listing['location_name']) ?>
                </p>

                <p>
                    Reported by:
                    <?= sanitize($listing['reporter_name']) ?>
                </p>

            </div>

        </div>

        <!-- General error -->

        <?= isset($errors['general'])
            ? '<p class="error-message">'
                . sanitize($errors['general']) . '</p>'
            : '' ?>

        <!-- Claim form -->

        <?php if ($can_claim): ?>

            <form method="POST"
                  action="create-claim.php?id=<?= $id ?>"
                  novalidate>

                <label for="explanation">
                    Why does this item belong to you?
                </label>

                <textarea name="explanation"
                          id="explanation"
                          rows="6"
                          minlength="20"
                          maxlength="2000"
                          placeholder="Describe details that prove this item belongs to you..."
                          class="<?= isset($errors['explanation'])
                              ? 'input-error' : '' ?>"
                          required><?= sanitize($explanation) ?></textarea>

                <span class="field-error">
                    <?= sanitize($errors['explanation'] ?? '') ?>
                </span>

                <p class="claim-hint">
                    Provide specific details that prove your ownership.
                </p>

                <button type="submit" class="btn btn-primary">
                    Submit Claim
                </button>

            </form>

        <?php endif; ?>

        <p>
            <a href="view-listing.php?id=<?= $id ?>">
                Back to Listing
            </a>
        </p>

    </section>

</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>