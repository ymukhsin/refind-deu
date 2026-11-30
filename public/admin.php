<?php

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();

if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Access denied. Administrators only.');
}

$page_title = 'Admin Panel - ReFind';
$section = filter_input(INPUT_GET, 'section') ?? 'users';

$sections = [
    'users' => 'Users',
    'listings' => 'Listings',
    'claims' => 'Claims',
    'returns' => 'Returns'
];

$section = isset($sections[$section]) ? $section : 'users';

$total_users = $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$total_listings = $pdo->query('SELECT COUNT(*) FROM listings')->fetchColumn();
$total_claims = $pdo->query('SELECT COUNT(*) FROM claims')->fetchColumn();
$total_returns = $pdo->query('SELECT COUNT(*) FROM returns')->fetchColumn();

switch ($section) {
    case 'users':
        $rows = $pdo->query(
            "SELECT user_id, full_name, email, phone, student_id, role, created_at
             FROM users ORDER BY user_id DESC"
        )->fetchAll();
        $columns = ['user_id' => 'ID', 'full_name' => 'Name', 'email' => 'Email',
            'phone' => 'Phone', 'student_id' => 'Student ID', 'role' => 'Role',
            'created_at' => 'Registered'];
        break;

    case 'listings':
        $rows = $pdo->query(
            "SELECT l.listing_id, l.title, l.type, l.status,
                    u.full_name AS reporter, c.name AS category,
                    loc.name AS location, l.created_at
             FROM listings l
             JOIN users u ON l.reporter_id = u.user_id
             JOIN categories c ON l.category_id = c.category_id
             JOIN locations loc ON l.location_id = loc.location_id
             ORDER BY l.created_at DESC"
        )->fetchAll();
        $columns = ['listing_id' => 'ID', 'title' => 'Item', 'type' => 'Type',
            'status' => 'Status', 'reporter' => 'Reporter', 'category' => 'Category',
            'location' => 'Location', 'created_at' => 'Created'];
        break;

    case 'claims':
        $rows = $pdo->query(
            "SELECT c.claim_id, c.listing_id, l.title, u.full_name AS claimant,
                    c.explanation, c.status, reviewer.full_name AS reviewer,
                    c.created_at, c.reviewed_at
             FROM claims c
             JOIN listings l ON c.listing_id = l.listing_id
             JOIN users u ON c.claimant_id = u.user_id
             LEFT JOIN users reviewer ON c.reviewed_by = reviewer.user_id
             ORDER BY c.created_at DESC"
        )->fetchAll();
        $columns = ['claim_id' => 'ID', 'listing_id' => 'Listing ID', 'title' => 'Item',
            'claimant' => 'Claimant', 'explanation' => 'Explanation', 'status' => 'Status',
            'reviewer' => 'Reviewed by', 'created_at' => 'Submitted', 'reviewed_at' => 'Reviewed'];
        break;

    case 'returns':
        $rows = $pdo->query(
            "SELECT r.return_id, r.claim_id, l.title,
                    sender.full_name AS sender, receiver.full_name AS receiver,
                    r.return_date, r.notes
             FROM returns r
             JOIN claims c ON r.claim_id = c.claim_id
             JOIN listings l ON c.listing_id = l.listing_id
             JOIN users sender ON r.returned_by = sender.user_id
             JOIN users receiver ON r.received_by = receiver.user_id
             ORDER BY r.return_date DESC"
        )->fetchAll();
        $columns = ['return_id' => 'ID', 'claim_id' => 'Claim ID', 'title' => 'Item',
            'sender' => 'Returned by', 'receiver' => 'Received by',
            'return_date' => 'Return date', 'notes' => 'Notes'];
        break;
}

$success = ($_GET['success'] ?? '') === 'closed' ? 'Listing closed successfully.' : '';
$error = match ($_GET['error'] ?? '') {
    'invalid' => 'Invalid listing ID.',
    'unavailable' => 'Listing not found or no longer open.',
    'failed' => 'Could not close the listing. Please try again.',
    default => ''
};

require_once __DIR__ . '/../includes/header.php';
?>

<main class="site-main">
    <section class="listings-container admin-container">
        <h1>Admin Panel</h1>
        <p class="admin-intro">Monitor ReFind records and moderate open listings.</p>

        <div class="stats-grid">
            <div class="stat-card"><h2><?= (int) $total_users ?></h2><p>Users</p></div>
            <div class="stat-card"><h2><?= (int) $total_listings ?></h2><p>Listings</p></div>
            <div class="stat-card"><h2><?= (int) $total_claims ?></h2><p>Claims</p></div>
            <div class="stat-card"><h2><?= (int) $total_returns ?></h2><p>Returns</p></div>
        </div>

        <nav class="admin-tabs" aria-label="Admin sections">
            <?php foreach ($sections as $key => $label): ?>
                <a class="btn <?= $section === $key ? 'btn-primary' : 'btn-secondary' ?>"
                   href="admin.php?section=<?= sanitize($key) ?>"><?= sanitize($label) ?></a>
            <?php endforeach; ?>
        </nav>

        <?php if ($success !== ''): ?>
            <p class="admin-success"><?= sanitize($success) ?></p>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <p class="error-message"><?= sanitize($error) ?></p>
        <?php endif; ?>

        <h2 class="admin-section-title">All <?= sanitize($sections[$section]) ?></h2>
        <?php if (empty($rows)): ?>
            <p>No records found.</p>
        <?php else: ?>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr>
                        <?php foreach ($columns as $label): ?>
                            <th><?= sanitize($label) ?></th>
                        <?php endforeach; ?>
                        <?php if ($section === 'listings'): ?><th>Actions</th><?php endif; ?>
                    </tr></thead>
                    <tbody>
                        <?php foreach ($rows as $row): ?>
                            <tr>
                                <?php foreach ($columns as $key => $label): ?>
                                    <td><?= sanitize((string) ($row[$key] ?? '—')) ?></td>
                                <?php endforeach; ?>
                                <?php if ($section === 'listings'): ?>
                                    <td>
                                        <div class="admin-actions">
                                            <a class="btn btn-secondary" href="view-listing.php?id=<?= (int) $row['listing_id'] ?>">View</a>
                                            <?php if ($row['status'] === 'open'): ?>
                                                <form method="POST" action="admin-close-listing.php"
                                                      onsubmit="return confirm('Close this listing and reject pending claims?')">
                                                    <input type="hidden" name="id" value="<?= (int) $row['listing_id'] ?>">
                                                    <button class="btn btn-close" type="submit">Close</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
