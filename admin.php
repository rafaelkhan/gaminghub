<?php
require_once 'config.php';
requireAdmin();

$pdo = getDB();
$error = '';
$success = '';

// Handle admin actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'block_video') {
        $video_id = intval($_POST['video_id'] ?? 0);
        $pdo->prepare("UPDATE videos SET is_blocked = 1 WHERE id = ?")->execute([$video_id]);
        $success = 'Clip gesperrt.';
    } elseif ($action === 'unblock_video') {
        $video_id = intval($_POST['video_id'] ?? 0);
        $pdo->prepare("UPDATE videos SET is_blocked = 0 WHERE id = ?")->execute([$video_id]);
        $success = 'Clip entsperrt.';
    } elseif ($action === 'delete_video') {
        $video_id = intval($_POST['video_id'] ?? 0);
        $stmt = $pdo->prepare("SELECT video_path FROM videos WHERE id = ?");
        $stmt->execute([$video_id]);
        $video = $stmt->fetch();
        if ($video && file_exists($video['video_path'])) {
            unlink($video['video_path']);
        }
        $pdo->prepare("DELETE FROM videos WHERE id = ?")->execute([$video_id]);
        $success = 'Clip gelöscht.';
    } elseif ($action === 'block_review') {
        $review_id = intval($_POST['review_id'] ?? 0);
        $pdo->prepare("UPDATE reviews SET is_blocked = 1 WHERE id = ?")->execute([$review_id]);
        $success = 'Bewertung gesperrt.';
    } elseif ($action === 'unblock_review') {
        $review_id = intval($_POST['review_id'] ?? 0);
        $pdo->prepare("UPDATE reviews SET is_blocked = 0 WHERE id = ?")->execute([$review_id]);
        $success = 'Bewertung entsperrt.';
    } elseif ($action === 'delete_review') {
        $review_id = intval($_POST['review_id'] ?? 0);
        $pdo->prepare("DELETE FROM reviews WHERE id = ?")->execute([$review_id]);
        $success = 'Bewertung gelöscht.';
    } elseif ($action === 'add_game') {
        $name = trim($_POST['game_name'] ?? '');
        $description = trim($_POST['game_description'] ?? '');
        if ($name) {
            $pdo->prepare("INSERT INTO games (name, description) VALUES (?, ?)")->execute([$name, $description]);
            $success = 'Spiel hinzugefügt.';
        }
    } elseif ($action === 'edit_game') {
        $game_id = intval($_POST['game_id'] ?? 0);
        $name = trim($_POST['game_name'] ?? '');
        $description = trim($_POST['game_description'] ?? '');
        if ($game_id && $name) {
            $pdo->prepare("UPDATE games SET name = ?, description = ? WHERE id = ?")->execute([$name, $description, $game_id]);
            $success = 'Spiel aktualisiert.';
        }
    } elseif ($action === 'delete_game') {
        $game_id = intval($_POST['game_id'] ?? 0);
        $pdo->prepare("DELETE FROM games WHERE id = ?")->execute([$game_id]);
        $success = 'Spiel gelöscht.';
    } elseif ($action === 'change_user_role') {
        $user_id = intval($_POST['user_id'] ?? 0);
        $role = $_POST['role'] ?? 'user';
        if ($user_id && in_array($role, ['user', 'admin'])) {
            $pdo->prepare("UPDATE users SET role = ? WHERE id = ?")->execute([$role, $user_id]);
            $success = 'Benutzerrolle geändert.';
        }
    }
}

// Get statistics
$stats = [
    'total_users' => $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
    'total_videos' => $pdo->query("SELECT COUNT(*) FROM videos")->fetchColumn(),
    'total_reviews' => $pdo->query("SELECT COUNT(*) FROM reviews")->fetchColumn(),
    'blocked_videos' => $pdo->query("SELECT COUNT(*) FROM videos WHERE is_blocked = 1")->fetchColumn(),
    'blocked_reviews' => $pdo->query("SELECT COUNT(*) FROM reviews WHERE is_blocked = 1")->fetchColumn()
];

// Get all videos for moderation
$all_videos = $pdo->query("
    SELECT v.*, u.username, g.name as game_name 
    FROM videos v 
    JOIN users u ON v.user_id = u.id 
    JOIN games g ON v.game_id = g.id 
    ORDER BY v.created_at DESC
    LIMIT 100
")->fetchAll();

// Get blocked videos
$blocked_videos = $pdo->query("
    SELECT v.*, u.username, g.name as game_name 
    FROM videos v 
    JOIN users u ON v.user_id = u.id 
    JOIN games g ON v.game_id = g.id 
    WHERE v.is_blocked = 1 
    ORDER BY v.created_at DESC
")->fetchAll();

// Get all reviews for moderation
$all_reviews = $pdo->query("
    SELECT r.*, u.username, g.name as game_name 
    FROM reviews r 
    JOIN users u ON r.user_id = u.id 
    JOIN games g ON r.game_id = g.id 
    ORDER BY r.created_at DESC
    LIMIT 100
")->fetchAll();

// Get blocked reviews
$blocked_reviews = $pdo->query("
    SELECT r.*, u.username, g.name as game_name 
    FROM reviews r 
    JOIN users u ON r.user_id = u.id 
    JOIN games g ON r.game_id = g.id 
    WHERE r.is_blocked = 1 
    ORDER BY r.created_at DESC
")->fetchAll();

// Get all users
$users = $pdo->query("SELECT id, username, email, role, created_at FROM users ORDER BY created_at DESC")->fetchAll();

// Get all games
$games = $pdo->query("SELECT * FROM games ORDER BY name")->fetchAll();

$pageTitle = 'Admin Panel';
include 'includes/header.php';
?>

<h1 class="mb-4">Admin Panel</h1>

<?php if ($error): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>

<!-- Statistics -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card text-center">
            <div class="card-body">
                <h3><?php echo $stats['total_users']; ?></h3>
                <p class="text-muted mb-0">Benutzer</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center">
            <div class="card-body">
                <h3><?php echo $stats['total_videos']; ?></h3>
                <p class="text-muted mb-0">Clips</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center">
            <div class="card-body">
                <h3><?php echo $stats['total_reviews']; ?></h3>
                <p class="text-muted mb-0">Bewertungen</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center">
            <div class="card-body">
                <h3><?php echo $stats['blocked_videos'] + $stats['blocked_reviews']; ?></h3>
                <p class="text-muted mb-0">Gesperrte Inhalte</p>
            </div>
        </div>
    </div>
</div>

<!-- Tabs -->
<ul class="nav nav-tabs mb-4" id="adminTabs" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active" id="all-videos-tab" data-bs-toggle="tab" data-bs-target="#all-videos" type="button">Alle Clips</button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="videos-tab" data-bs-toggle="tab" data-bs-target="#videos" type="button">Gesperrte Clips</button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="all-reviews-tab" data-bs-toggle="tab" data-bs-target="#all-reviews" type="button">Alle Reviews</button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="reviews-tab" data-bs-toggle="tab" data-bs-target="#reviews" type="button">Gesperrte Reviews</button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="games-tab" data-bs-toggle="tab" data-bs-target="#games" type="button">Spiele verwalten</button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="users-tab" data-bs-toggle="tab" data-bs-target="#users" type="button">Benutzer verwalten</button>
    </li>
</ul>

<div class="tab-content" id="adminTabContent">
    <!-- All Videos -->
    <div class="tab-pane fade show active" id="all-videos" role="tabpanel">
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Titel</th>
                        <th>Spiel</th>
                        <th>Uploader</th>
                        <th>Likes</th>
                        <th>Status</th>
                        <th>Datum</th>
                        <th>Aktionen</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($all_videos as $video): ?>
                        <tr>
                            <td>
                                <a href="video.php?id=<?php echo $video['id']; ?>" target="_blank">
                                    <?php echo htmlspecialchars($video['title']); ?>
                                </a>
                            </td>
                            <td><?php echo htmlspecialchars($video['game_name']); ?></td>
                            <td><?php echo htmlspecialchars($video['username']); ?></td>
                            <td><?php echo $video['likes_count']; ?></td>
                            <td>
                                <?php if ($video['is_blocked']): ?>
                                    <span class="badge bg-warning">Gesperrt</span>
                                <?php elseif (!$video['is_public']): ?>
                                    <span class="badge bg-secondary">Privat</span>
                                <?php else: ?>
                                    <span class="badge bg-success">Öffentlich</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo date('d.m.Y H:i', strtotime($video['created_at'])); ?></td>
                            <td>
                                <?php if (!$video['is_blocked']): ?>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="action" value="block_video">
                                        <input type="hidden" name="video_id" value="<?php echo $video['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-warning" onclick="return confirm('Clip wirklich sperren?');">Sperren</button>
                                    </form>
                                <?php else: ?>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="action" value="unblock_video">
                                        <input type="hidden" name="video_id" value="<?php echo $video['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-success">Entsperren</button>
                                    </form>
                                <?php endif; ?>
                                <form method="POST" class="d-inline" onsubmit="return confirm('Clip wirklich löschen?');">
                                    <input type="hidden" name="action" value="delete_video">
                                    <input type="hidden" name="video_id" value="<?php echo $video['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Löschen</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Blocked Videos -->
    <div class="tab-pane fade" id="videos" role="tabpanel">
        <?php if (empty($blocked_videos)): ?>
            <div class="alert alert-info">Keine gesperrten Clips.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Titel</th>
                            <th>Spiel</th>
                            <th>Uploader</th>
                            <th>Datum</th>
                            <th>Aktionen</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($blocked_videos as $video): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($video['title']); ?></td>
                                <td><?php echo htmlspecialchars($video['game_name']); ?></td>
                                <td><?php echo htmlspecialchars($video['username']); ?></td>
                                <td><?php echo date('d.m.Y H:i', strtotime($video['created_at'])); ?></td>
                                <td>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="action" value="unblock_video">
                                        <input type="hidden" name="video_id" value="<?php echo $video['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-success">Entsperren</button>
                                    </form>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Clip wirklich löschen?');">
                                        <input type="hidden" name="action" value="delete_video">
                                        <input type="hidden" name="video_id" value="<?php echo $video['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Löschen</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- All Reviews -->
    <div class="tab-pane fade" id="all-reviews" role="tabpanel">
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Spiel</th>
                        <th>Benutzer</th>
                        <th>Bewertung</th>
                        <th>Text</th>
                        <th>Status</th>
                        <th>Datum</th>
                        <th>Aktionen</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($all_reviews as $review): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($review['game_name']); ?></td>
                            <td><?php echo htmlspecialchars($review['username']); ?></td>
                            <td><?php echo $review['rating']; ?> ⭐</td>
                            <td><?php echo htmlspecialchars(substr($review['review_text'], 0, 50)); ?>...</td>
                            <td>
                                <?php if ($review['is_blocked']): ?>
                                    <span class="badge bg-warning">Gesperrt</span>
                                <?php else: ?>
                                    <span class="badge bg-success">Aktiv</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo date('d.m.Y', strtotime($review['created_at'])); ?></td>
                            <td>
                                <?php if (!$review['is_blocked']): ?>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="action" value="block_review">
                                        <input type="hidden" name="review_id" value="<?php echo $review['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-warning" onclick="return confirm('Bewertung wirklich sperren?');">Sperren</button>
                                    </form>
                                <?php else: ?>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="action" value="unblock_review">
                                        <input type="hidden" name="review_id" value="<?php echo $review['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-success">Entsperren</button>
                                    </form>
                                <?php endif; ?>
                                <form method="POST" class="d-inline" onsubmit="return confirm('Bewertung wirklich löschen?');">
                                    <input type="hidden" name="action" value="delete_review">
                                    <input type="hidden" name="review_id" value="<?php echo $review['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Löschen</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Blocked Reviews -->
    <div class="tab-pane fade" id="reviews" role="tabpanel">
        <?php if (empty($blocked_reviews)): ?>
            <div class="alert alert-info">Keine gesperrten Bewertungen.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Spiel</th>
                            <th>Benutzer</th>
                            <th>Bewertung</th>
                            <th>Text</th>
                            <th>Datum</th>
                            <th>Aktionen</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($blocked_reviews as $review): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($review['game_name']); ?></td>
                                <td><?php echo htmlspecialchars($review['username']); ?></td>
                                <td><?php echo $review['rating']; ?> ⭐</td>
                                <td><?php echo htmlspecialchars(substr($review['review_text'], 0, 50)); ?>...</td>
                                <td><?php echo date('d.m.Y', strtotime($review['created_at'])); ?></td>
                                <td>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="action" value="unblock_review">
                                        <input type="hidden" name="review_id" value="<?php echo $review['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-success">Entsperren</button>
                                    </form>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Bewertung wirklich löschen?');">
                                        <input type="hidden" name="action" value="delete_review">
                                        <input type="hidden" name="review_id" value="<?php echo $review['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Löschen</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Games Management -->
    <div class="tab-pane fade" id="games" role="tabpanel">
        <div class="card mb-4">
            <div class="card-body">
                <h5 class="card-title">Neues Spiel hinzufügen</h5>
                <form method="POST">
                    <input type="hidden" name="action" value="add_game">
                    <div class="row">
                        <div class="col-md-4">
                            <input type="text" class="form-control" name="game_name" placeholder="Spielname" required>
                        </div>
                        <div class="col-md-6">
                            <input type="text" class="form-control" name="game_description" placeholder="Beschreibung">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100">Hinzufügen</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Beschreibung</th>
                        <th>Aktionen</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($games as $game): ?>
                        <tr>
                            <td><?php echo $game['id']; ?></td>
                            <td>
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="action" value="edit_game">
                                    <input type="hidden" name="game_id" value="<?php echo $game['id']; ?>">
                                    <input type="text" class="form-control form-control-sm" name="game_name" value="<?php echo htmlspecialchars($game['name']); ?>" required>
                            </td>
                            <td>
                                    <input type="text" class="form-control form-control-sm" name="game_description" value="<?php echo htmlspecialchars($game['description'] ?? ''); ?>">
                            </td>
                            <td>
                                    <button type="submit" class="btn btn-sm btn-primary">Speichern</button>
                                </form>
                                <form method="POST" class="d-inline" onsubmit="return confirm('Spiel wirklich löschen?');">
                                    <input type="hidden" name="action" value="delete_game">
                                    <input type="hidden" name="game_id" value="<?php echo $game['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Löschen</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Users Management -->
    <div class="tab-pane fade" id="users" role="tabpanel">
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Benutzername</th>
                        <th>E-Mail</th>
                        <th>Rolle</th>
                        <th>Registriert</th>
                        <th>Aktionen</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo $user['id']; ?></td>
                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td>
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="action" value="change_user_role">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <select name="role" class="form-select form-select-sm d-inline-block" style="width: auto;" onchange="this.form.submit()">
                                        <option value="user" <?php echo $user['role'] === 'user' ? 'selected' : ''; ?>>User</option>
                                        <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                    </select>
                                </form>
                            </td>
                            <td><?php echo date('d.m.Y', strtotime($user['created_at'])); ?></td>
                            <td>-</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

