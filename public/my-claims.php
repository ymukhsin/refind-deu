<?php

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();

$page_title = 'My Claims - ReFind';

$user_id = $_SESSION['user_id'];

// Retrieve user's claims

$stmt = $pdo->prepare(
    "SELECT
        c.*,
        l.title,
        l.image_path,
        l.status AS listing_status,
        loc.name AS location_name,
        u.full_name AS reporter_name,
        u.email AS reporter_email,
        u.phone AS reporter_phone,
        r.return_date

    FROM claims c

    JOIN listings l
        ON c.listing_id = l.listing_id

    JOIN locations loc
        ON l.location_id = loc.location_id

    JOIN users u
        ON l.reporter_id = u.user_id

    LEFT JOIN returns r
        ON c.claim_id = r.claim_id

    WHERE c.claimant_id = ?

    ORDER BY c.created_at DESC"
);

$stmt->execute([$user_id]);

$claims = $stmt->fetchAll();

// Calculate statistics

$total = count($claims);

$pending = 0;
$approved = 0;
$rejected = 0;

foreach ($claims as $claim) {

    $pending += $claim['status'] === 'pending' ? 1 : 0;

    $approved += $claim['status'] === 'approved' ? 1 : 0;

    $rejected += $claim['status'] === 'rejected' ? 1 : 0;
}

// Success message

$success = ($_GET['success'] ?? '') === 'created'
    ? 'Claim submitted successfully!'
    : '';

require_once __DIR__ . '/../includes/header.php';
?>

<main class="site-main">

    <section class="listings-container">

        <div class="listings-heading">

            <h1>My Claims</h1>

            <a href="listings.php" class="btn btn-primary">
                Browse Listings
            </a>

        </div>

        <!-- Success message -->

        <?= $success !== ''
            ? '<p class="success-message">' . sanitize($success) . '</p>'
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

        <!-- Empty message -->

        <?= empty($claims)
            ? '<p class="empty-message">You have not submitted any claims yet.</p>'
            : '' ?>

        <!-- Claims -->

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
                                <?= sanitize($claim['location_name']) ?>
                            </p>

                            <p>
                                Reported by:
                                <?= sanitize($claim['reporter_name']) ?>
                            </p>

                        </div>

                    </div>

                    <!-- Explanation -->

                    <div class="claim-explanation">

                        <h3>Your Explanation</h3>

                        <p><?= nl2br(sanitize($claim['explanation'])) ?></p>

                    </div>

                    <p class="claim-date">
                        Submitted:
                        <?= sanitize($claim['created_at']) ?>
                    </p>

                    <!-- Claim status information -->

                    <?php if ($claim['status'] === 'pending'): ?>

                        <div class="claim-message pending">

                            Waiting for the reporter to review your claim.

                        </div>

                    <?php elseif ($claim['status'] === 'rejected'): ?>

                        <div class="claim-message rejected">

                            Your claim has been rejected.

                        </div>

                    <?php elseif ($claim['status'] === 'approved'): ?>

                        <div class="claim-message approved">

                            <?php if (!empty($claim['return_date'])): ?>

                                <strong>Item returned successfully!</strong>

                                <p>
                                    Return date:
                                    <?= sanitize($claim['return_date']) ?>
                                </p>

                            <?php else: ?>

                                <strong>Your claim has been approved!</strong>

                                <p>
                                    Contact the reporter to arrange your item return.
                                </p>

                                <hr>

                                <p>
                                    <strong>Reporter:</strong>
                                    <?= sanitize($claim['reporter_name']) ?>
                                </p>

                                <p>
                                    <strong>Email:</strong>
                                    <?= sanitize($claim['reporter_email']) ?>
                                </p>

                                <p>
                                    <strong>Phone:</strong>
                                    <?= sanitize($claim['reporter_phone']) ?>
                                </p>

                            <?php endif; ?>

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