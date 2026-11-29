<?php

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();

$page_title = 'My Returns - ReFind';

$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare(
    "SELECT
        r.*,
        c.listing_id,
        l.title,
        l.image_path,
        sender.full_name AS returned_by_name,
        receiver.full_name AS received_by_name

    FROM returns r

    JOIN claims c
        ON r.claim_id = c.claim_id

    JOIN listings l
        ON c.listing_id = l.listing_id

    JOIN users sender
        ON r.returned_by = sender.user_id

    JOIN users receiver
        ON r.received_by = receiver.user_id

    WHERE r.returned_by = ?
    OR r.received_by = ?

    ORDER BY r.return_date DESC"
);

$stmt->execute([$user_id, $user_id]);

$returns = $stmt->fetchAll();

// statistics

$total = count($returns);

$returned = 0;
$received = 0;

foreach ($returns as $return) {

    $returned += (int) $return['returned_by'] === (int) $user_id
        ? 1 : 0;

    $received += (int) $return['received_by'] === (int) $user_id
        ? 1 : 0;
}

require_once __DIR__ . '/../includes/header.php';
?>

<main class="site-main">

    <section class="listings-container">

        <div class="listings-heading">

            <h1>My Returns</h1>

            <a href="listings.php" class="btn btn-primary">
                Browse Listings
            </a>

        </div>

        <!-- Statistics -->

        <div class="stats-grid return-stats">

            <div class="stat-card">
                <h2><?= $total ?></h2>
                <p>Total Returns</p>
            </div>

            <div class="stat-card stat-found">
                <h2><?= $returned ?></h2>
                <p>Items Returned</p>
            </div>

            <div class="stat-card stat-open">
                <h2><?= $received ?></h2>
                <p>Items Received</p>
            </div>

        </div>

        <!-- Empty message -->

        <?= empty($returns)
            ? '<p class="empty-message">You have no return history yet.</p>'
            : '' ?>

        <!-- Return history -->

        <div class="claims-grid">

            <?php foreach ($returns as $return): ?>

                <?php

                $is_sender = (int) $return['returned_by']
                    === (int) $user_id;

                ?>

                <article class="claim-card">

                    <div class="claim-item">

                        <?php if (!empty($return['image_path'])): ?>

                            <img class="claim-item-image"
                                 src="<?= sanitize($return['image_path']) ?>"
                                 alt="<?= sanitize($return['title']) ?>">

                        <?php else: ?>

                            <div class="claim-item-image no-image">
                                No Image
                            </div>

                        <?php endif; ?>

                        <div class="claim-item-info">

                            <span class="return-type <?= $is_sender
                                ? 'returned' : 'received' ?>">

                                <?= $is_sender ? 'Returned' : 'Received' ?>

                            </span>

                            <h2><?= sanitize($return['title']) ?></h2>

                            <span class="listing-status resolved">
                                Resolved
                            </span>

                        </div>

                    </div>

                    <!-- Return information -->

                    <div class="return-info">

                        <p>
                            <strong>Returned By:</strong>
                            <?= sanitize($return['returned_by_name']) ?>
                        </p>

                        <p>
                            <strong>Received By:</strong>
                            <?= sanitize($return['received_by_name']) ?>
                        </p>

                        <p>
                            <strong>Return Date:</strong>
                            <?= sanitize($return['return_date']) ?>
                        </p>

                    </div>

                    <!-- Notes -->

                    <div class="claim-explanation">

                        <h3>Return Notes</h3>

                        <p>
                            <?= nl2br(sanitize(
                                $return['notes'] ?: 'No additional notes.'
                            )) ?>
                        </p>

                    </div>

                    <div class="claim-message approved">

                        Item returned successfully!

                    </div>

                    <a href="view-listing.php?id=<?= (int) $return['listing_id'] ?>"
                       class="btn btn-secondary">

                        View Listing

                    </a>

                </article>

            <?php endforeach; ?>

        </div>

    </section>

</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>