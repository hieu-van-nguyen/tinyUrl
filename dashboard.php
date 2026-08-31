<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

session_start_once();
require_auth();

$user = current_user();

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $id = (int) $_POST['delete_id'];
    if (delete_url($id, $user['id'])) {
        flash('success', 'Link deleted.');
    }
    header('Location: dashboard.php');
    exit;
}

$page   = max(1, (int) ($_GET['page'] ?? 1));
$limit  = 20;
$offset = ($page - 1) * $limit;
$urls   = get_user_urls($user['id'], $limit + 1, $offset); // +1 to detect next page
$has_next = count($urls) > $limit;
if ($has_next) array_pop($urls);

$success_msg = flash('success');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — tinyUrl</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: system-ui, sans-serif; background: #f5f5f5; color: #222; min-height: 100vh; display: flex; flex-direction: column; }
        nav { background: #1a1a2e; padding: 0.8rem 1.5rem; display: flex; align-items: center; gap: 1rem; }
        nav a { color: #e0e0e0; text-decoration: none; font-size: 0.9rem; }
        nav a:hover { color: #fff; }
        nav .brand { font-weight: 700; font-size: 1.1rem; color: #7b68ee; margin-right: auto; }
        main { flex: 1; padding: 2rem 1rem; max-width: 900px; margin: 0 auto; width: 100%; }
        h1 { font-size: 1.5rem; margin-bottom: 0.3rem; }
        .subtitle { color: #666; margin-bottom: 1.5rem; font-size: 0.9rem; }
        .actions { margin-bottom: 1.5rem; }
        .btn { display: inline-block; padding: 0.6rem 1.2rem; background: #7b68ee; color: #fff; border: none; border-radius: 8px; font-size: 0.9rem; font-weight: 600; cursor: pointer; text-decoration: none; transition: background .2s; }
        .btn:hover { background: #6a57d4; }
        .btn-danger { background: #e74c3c; }
        .btn-danger:hover { background: #c0392b; }
        .btn-sm { padding: 0.35rem 0.75rem; font-size: 0.8rem; }
        .success { background: #f0fff4; border: 1px solid #a8e6cf; color: #27ae60; padding: 0.75rem 1rem; border-radius: 8px; margin-bottom: 1rem; font-size: 0.9rem; }
        table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 12px rgba(0,0,0,.06); }
        th { background: #f8f8f8; text-align: left; padding: 0.75rem 1rem; font-size: 0.8rem; color: #666; text-transform: uppercase; letter-spacing: .04em; border-bottom: 1px solid #eee; }
        td { padding: 0.8rem 1rem; border-bottom: 1px solid #f0f0f0; font-size: 0.88rem; vertical-align: middle; }
        tr:last-child td { border-bottom: none; }
        .code { font-family: monospace; font-size: 0.9rem; }
        .short-url { color: #7b68ee; text-decoration: none; font-family: monospace; font-size: 0.9rem; }
        .short-url:hover { text-decoration: underline; }
        .original { max-width: 260px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: #555; }
        .badge { display: inline-block; padding: 0.2rem 0.5rem; border-radius: 4px; font-size: 0.75rem; font-weight: 600; }
        .badge-active { background: #e8f5e9; color: #27ae60; }
        .badge-expired { background: #fce4ec; color: #c0392b; }
        .clicks { font-weight: 600; color: #1a1a2e; }
        .pagination { display: flex; gap: 0.5rem; margin-top: 1.5rem; justify-content: center; }
        .pagination a { padding: 0.5rem 1rem; background: #fff; border-radius: 8px; text-decoration: none; color: #7b68ee; font-size: 0.9rem; box-shadow: 0 1px 4px rgba(0,0,0,.08); }
        .pagination a:hover { background: #7b68ee; color: #fff; }
        .empty { text-align: center; padding: 3rem 1rem; color: #999; }
        .empty a { color: #7b68ee; }
    </style>
</head>
<body>
<nav>
    <span class="brand">tinyUrl</span>
    <a href="home.php">Shorten URL</a>
    <a href="logout.php">Sign out</a>
</nav>

<main>
    <h1>Welcome<?= $user['first_name'] ? ', ' . h($user['first_name']) : '' ?>!</h1>
    <p class="subtitle">Manage your shortened links below.</p>

    <?php if ($success_msg): ?>
        <div class="success"><?= h($success_msg) ?></div>
    <?php endif; ?>

    <div class="actions">
        <a href="home.php" class="btn">+ Shorten a URL</a>
    </div>

    <?php if (empty($urls)): ?>
        <div class="empty">
            <p>You haven't created any links yet.<br>
            <a href="home.php">Shorten your first URL</a></p>
        </div>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Short link</th>
                    <th>Original URL</th>
                    <th>Clicks</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($urls as $row):
                $is_expired = $row['expires_at'] && strtotime($row['expires_at']) < time();
            ?>
                <tr>
                    <td>
                        <a class="short-url" href="<?= h(short_link($row['short_code'])) ?>" target="_blank">
                            /r/<?= h($row['short_code']) ?>
                        </a>
                    </td>
                    <td>
                        <span class="original" title="<?= h($row['original_url']) ?>">
                            <?= h($row['original_url']) ?>
                        </span>
                    </td>
                    <td class="clicks"><?= (int) $row['click_count'] ?></td>
                    <td>
                        <?php if ($is_expired): ?>
                            <span class="badge badge-expired">Expired</span>
                        <?php else: ?>
                            <span class="badge badge-active">Active</span>
                        <?php endif; ?>
                    </td>
                    <td><?= h(date('M j, Y', strtotime($row['created_at']))) ?></td>
                    <td>
                        <form method="post" action="dashboard.php"
                              onsubmit="return confirm('Delete this link and all its analytics?')">
                            <input type="hidden" name="delete_id" value="<?= (int) $row['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="dashboard.php?page=<?= $page - 1 ?>">&larr; Previous</a>
            <?php endif; ?>
            <?php if ($has_next): ?>
                <a href="dashboard.php?page=<?= $page + 1 ?>">Next &rarr;</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</main>
</body>
</html>
