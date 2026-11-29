<?php

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();

$page_title = 'Received Claims - ReFind';

$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare(
    "SELECT
        c.*,
        l.title,
        l.image_path,
        l.type AS listing_type,
        l.status AS listing_status,
        u.full_name AS claimant_name,
        u.email AS claimant_email,
        u.phone AS claimant_phone,
        r.return_date

    FROM claims c

    JOIN listings l
        ON c.listing_id = l.listing_id

    JOIN users u
        ON c.claimant_id = u.user_id

    LEFT JOIN returns r
        ON c.claim_id = r.claim_id

    WHERE l.reporter_id = ?

    ORDER BY c.created_at DESC"
);

$stmt->execute([$user_id]);

$claims = $stmt->fetchAll();

// statistics

$total = count($claims);

$pending = 0;
$approved = 0;
$rejected = 0;

foreach ($claims as $claim) {

    $pending += $claim['status'] === 'pending' ? 1 : 0;

    $approved += $claim['status'] === 'approved' ? 1 : 0;

    $rejected += $claim['status'] === 'rejected' ? 1 : 0;
}

$success = match ($_GET['success'] ?? '') {
    'approved' => 'Claim approved successfully!',
    'rejected' => 'Claim rejected successfully!',
    'returned' => 'Item returned successfully!',
    default => ''
};

$error = match ($_GET['error'] ?? '') {
    'invalid' => 'Invalid request.',
    'not_found' => 'Claim not found or access denied.',
    'unavailable' => 'This claim is no longer available for review.',
    'failed' => 'Operation failed. Please try again.',
    default => ''
};

require_once __DIR__ . '/../includes/header.php';
?>

<main class="site-main">

    <section class="listings-container">

        <div class="listings-heading">

            <h1>Received Claims</h1>

            <a href="my-listings.php" class="btn btn-primary">
                My Listings
            </a>

        </div>

        <!-- Messages -->

        <?= $success !== ''
            ? '<p class="success-message">' . sanitize($success) . '</p>'
            : '' ?>

        <?= $error !== ''
            ? '<p class="error-message">' . sanitize($error) . '</p>'
            : '' ?>

        <!-- Statistics -->

        <div class="stats-grid">

            <div class="stat-card">
                <h2><?= $total ?></h2>
                <p>Total Claims</p>
            </div>

            <div class="stat-card stat-pending">
                <h2><?= $pending ?></h2>
                <p>Pending</p>
            </div>

            <div class="stat-card stat-found">
                <h2><?= $approved ?></h2>
                <p>Approved</p>
            </div>

            <div class="stat-card stat-lost">
                <h2><?= $rejected ?></h2>
                <p>Rejected</p>
            </div>

        </div>

        <?= empty($claims)
            ? '<p class="empty-message">You have not received any claims yet.</p>'
            : '' ?>

        <!-- Received claims -->

        <div class="claims-grid">

            <?php foreach ($claims as $claim): ?>

                <article class="claim-card">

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

                            <p>
                                Claimed by:
                                <?= sanitize($claim['claimant_name']) ?>
                            </p>

                        </div>

                    </div>

                    <!-- Explanation -->

                    <div class="claim-explanation">

                        <h3>Claimant's Explanation</h3>

                        <p><?= nl2br(sanitize($claim['explanation'])) ?></p>

                    </div>

                    <p class="claim-date">
                        Submitted:
                        <?= sanitize($claim['created_at']) ?>
                    </p>

                    <!-- Pending claim -->

                    <?php if ($claim['status'] === 'pending'
                                  && $claim['listing_type'] === 'found'
                                  && $claim['listing_status'] === 'open'): ?>

                        <form method="POST"
                              action="review-claim.php"
                              class="review-actions">

                            <input type="hidden" name="claim_id"
                                   value="<?= (int) $claim['claim_id'] ?>">

                            <button type="submit"
                                    name="action"
                                    value="approve"
                                    class="btn btn-approve"
                                    onclick="return confirm('Approve this claim?')">

                                Approve

                            </button>

                            <button type="submit"
                                    name="action"
                                    value="reject"
                                    class="btn btn-danger"
                                    onclick="return confirm('Reject this claim?')">

                                Reject

                            </button>

                        </form>

                    <?php elseif ($claim['status'] === 'pending'): ?>

                        <div class="claim-message pending">
                            This listing is no longer available for review.
                        </div>

                    <!-- Approved claim -->

                    <?php elseif ($claim['status'] === 'approved'): ?>

                        <div class="claim-message approved">

                            <?php if (!empty($claim['return_date'])): ?>

                                <strong>Item returned successfully!</strong>

                                <p>
                                    Return date:
                                    <?= sanitize($claim['return_date']) ?>
                                </p>

                            <?php elseif ($claim['listing_status'] === 'claimed'): ?>

                                <strong>Claim approved.</strong>

                                <p>
                                    Contact the claimant to arrange the return.
                                </p>

                                <hr>

                                <p>
                                    <strong>Name:</strong>
                                    <?= sanitize($claim['claimant_name']) ?>
                                </p>

                                <p>
                                    <strong>Email:</strong>
                                    <?= sanitize($claim['claimant_email']) ?>
                                </p>

                                <p>
                                    <strong>Phone:</strong>
                                    <?= sanitize($claim['claimant_phone']) ?>
                                </p>

                                <a href="confirm-return.php?id=<?= (int) $claim['claim_id'] ?>"
                                   class="btn btn-approve">

                                    Confirm Return

                                </a>

                            <?php else: ?>

                                <p>This claim is no longer awaiting return.</p>

                            <?php endif; ?>

                        </div>

                    <!-- Rejected claim -->

                    <?php elseif ($claim['status'] === 'rejected'): ?>

                        <div class="claim-message rejected">
                            This claim has been rejected.
                        </div>

                    <?php endif; ?>

                    <a href="view-listing.php?id=<?= (int) $claim['listing_id'] ?>"
                       class="btn btn-secondary">

                        View Listing

                    </a>

                </article>

            <?php endforeach; ?>

        </div>

    </section>

</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>