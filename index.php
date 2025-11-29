<?php
require_once 'config.php';

$pdo = getDB();
$search = $_GET['search'] ?? '';
$game_filter = $_GET['game'] ?? '';
$sort = $_GET['sort'] ?? 'newest'; // newest, popular

// Build query
$query = "SELECT v.*, u.username, u.avatar_path, g.name as game_name 
          FROM videos v 
          JOIN users u ON v.user_id = u.id 
          JOIN games g ON v.game_id = g.id 
          WHERE v.is_public = 1 AND v.is_blocked = 0";
$params = [];

if ($search) {
    $query .= " AND (v.title LIKE ? OR v.description LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
}

if ($game_filter) {
    $query .= " AND v.game_id = ?";
    $params[] = $game_filter;
}

if ($sort === 'popular') {
    $query .= " ORDER BY v.likes_count DESC, v.created_at DESC";
} else {
    $query .= " ORDER BY v.created_at DESC";
}

$query .= " LIMIT 20";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$videos = $stmt->fetchAll();

// Get all games for filter
$games = $pdo->query("SELECT id, name FROM games ORDER BY name")->fetchAll();

$pageTitle = 'Home - Gaming Highlight & Review Hub';
include 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <h1 class="mb-4">Gaming Highlights</h1>
        
        <!-- Search and Filter -->
        <form method="GET" class="row g-3 mb-4">
            <div class="col-md-4">
                <input type="text" class="form-control" name="search" placeholder="Suche nach Clips..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-3">
                <select class="form-select" name="game">
                    <option value="">Alle Spiele</option>
                    <?php foreach ($games as $game): ?>
                        <option value="<?php echo $game['id']; ?>" <?php echo $game_filter == $game['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($game['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <select class="form-select" name="sort">
                    <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Neueste zuerst</option>
                    <option value="popular" <?php echo $sort === 'popular' ? 'selected' : ''; ?>>Beliebteste zuerst</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">Filtern</button>
            </div>
        </form>
    </div>
</div>

<!-- Video Grid -->
<?php if (empty($videos)): ?>
    <div class="alert alert-info">
        <i class="bi bi-info-circle"></i> Keine Clips gefunden. 
        <?php if (!isLoggedIn()): ?>
            <a href="register.php">Registrieren Sie sich</a>, um den ersten Clip hochzuladen!
        <?php else: ?>
            <a href="upload.php">Laden Sie jetzt einen Clip hoch</a>!
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($videos as $video): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card h-100">
                    <a href="video.php?id=<?php echo $video['id']; ?>">
                        <video class="card-img-top video-thumbnail" preload="metadata">
                            <source src="<?php echo htmlspecialchars($video['video_path']); ?>" type="video/mp4">
                        </video>
                    </a>
                    <div class="card-body">
                        <h5 class="card-title">
                            <a href="video.php?id=<?php echo $video['id']; ?>" class="text-decoration-none">
                                <?php echo htmlspecialchars($video['title']); ?>
                            </a>
                        </h5>
                        <p class="card-text text-muted small">
                            <i class="bi bi-controller"></i> <?php echo htmlspecialchars($video['game_name']); ?>
                        </p>
                        <p class="card-text small"><?php echo htmlspecialchars(substr($video['description'], 0, 100)); ?><?php echo strlen($video['description']) > 100 ? '...' : ''; ?></p>
                    </div>
                    <div class="card-footer bg-white d-flex justify-content-between align-items-center">
                        <div class="d-flex align-items-center">
                            <?php if ($video['avatar_path']): ?>
                                <img src="<?php echo htmlspecialchars($video['avatar_path']); ?>" class="avatar-small me-2" alt="Avatar">
                            <?php endif; ?>
                            <small class="text-muted"><?php echo htmlspecialchars($video['username']); ?></small>
                        </div>
                        <div>
                            <i class="bi bi-heart-fill text-danger"></i> <small><?php echo $video['likes_count']; ?></small>
                            <small class="text-muted ms-2">
                                <i class="bi bi-clock"></i> <?php echo date('d.m.Y', strtotime($video['created_at'])); ?>
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>

