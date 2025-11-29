<?php
require_once 'config.php';

$pdo = getDB();
$video_id = intval($_GET['id'] ?? 0);

if (!$video_id) {
    header('Location: index.php');
    exit;
}

// Get video details
$stmt = $pdo->prepare("SELECT v.*, u.username, u.avatar_path, g.name as game_name 
                       FROM videos v 
                       JOIN users u ON v.user_id = u.id 
                       JOIN games g ON v.game_id = g.id 
                       WHERE v.id = ?");
$stmt->execute([$video_id]);
$video = $stmt->fetch();

if (!$video || (!$video['is_public'] && (!isLoggedIn() || getCurrentUserId() != $video['user_id'] && !isAdmin())) || $video['is_blocked']) {
    header('Location: index.php');
    exit;
}

// Check if current user has liked this video
$is_liked = false;
if (isLoggedIn()) {
    $stmt = $pdo->prepare("SELECT id FROM likes WHERE user_id = ? AND video_id = ?");
    $stmt->execute([getCurrentUserId(), $video_id]);
    $is_liked = $stmt->fetch() !== false;
}

// Handle like/unlike
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isLoggedIn() && isset($_POST['action'])) {
    if ($_POST['action'] === 'like') {
        $stmt = $pdo->prepare("INSERT INTO likes (user_id, video_id) VALUES (?, ?)");
        if ($stmt->execute([getCurrentUserId(), $video_id])) {
            $pdo->prepare("UPDATE videos SET likes_count = likes_count + 1 WHERE id = ?")->execute([$video_id]);
            $video['likes_count']++;
            $is_liked = true;
        }
    } elseif ($_POST['action'] === 'unlike') {
        $stmt = $pdo->prepare("DELETE FROM likes WHERE user_id = ? AND video_id = ?");
        if ($stmt->execute([getCurrentUserId(), $video_id])) {
            $pdo->prepare("UPDATE videos SET likes_count = GREATEST(likes_count - 1, 0) WHERE id = ?")->execute([$video_id]);
            $video['likes_count'] = max(0, $video['likes_count'] - 1);
            $is_liked = false;
        }
    }
    header('Location: video.php?id=' . $video_id);
    exit;
}

$pageTitle = htmlspecialchars($video['title']);
include 'includes/header.php';
?>

<div class="row">
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-body">
                <video class="w-100" controls>
                    <source src="<?php echo htmlspecialchars($video['video_path']); ?>" type="video/mp4">
                    Ihr Browser unterstützt das Video-Tag nicht.
                </video>
            </div>
        </div>
        
        <div class="card">
            <div class="card-body">
                <h1 class="card-title"><?php echo htmlspecialchars($video['title']); ?></h1>
                
                <div class="d-flex align-items-center mb-3">
                    <?php if ($video['avatar_path']): ?>
                        <img src="<?php echo htmlspecialchars($video['avatar_path']); ?>" class="avatar-small me-2" alt="Avatar">
                    <?php endif; ?>
                    <div>
                        <strong><?php echo htmlspecialchars($video['username']); ?></strong>
                        <br>
                        <small class="text-muted">
                            <i class="bi bi-controller"></i> <?php echo htmlspecialchars($video['game_name']); ?>
                            <span class="ms-2"><i class="bi bi-clock"></i> <?php echo date('d.m.Y H:i', strtotime($video['created_at'])); ?></span>
                        </small>
                    </div>
                </div>
                
                <p class="card-text"><?php echo nl2br(htmlspecialchars($video['description'])); ?></p>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-body">
                <h5 class="card-title">Aktionen</h5>
                
                <?php if (isLoggedIn()): ?>
                    <form method="POST" class="d-inline">
                        <input type="hidden" name="action" value="<?php echo $is_liked ? 'unlike' : 'like'; ?>">
                        <button type="submit" class="btn <?php echo $is_liked ? 'btn-danger' : 'btn-outline-danger'; ?> w-100 mb-2">
                            <i class="bi bi-heart<?php echo $is_liked ? '-fill' : ''; ?>"></i> 
                            <?php echo $is_liked ? 'Gefällt mir nicht' : 'Gefällt mir'; ?>
                        </button>
                    </form>
                <?php else: ?>
                    <p class="text-muted small">Melden Sie sich an, um Clips zu liken.</p>
                <?php endif; ?>
                
                <div class="mt-3">
                    <strong><i class="bi bi-heart-fill text-danger"></i> <?php echo $video['likes_count']; ?> Likes</strong>
                </div>
            </div>
        </div>
        
        <?php if (isLoggedIn() && (getCurrentUserId() == $video['user_id'] || isAdmin())): ?>
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Verwaltung</h5>
                    <?php if (getCurrentUserId() == $video['user_id']): ?>
                        <a href="edit_video.php?id=<?php echo $video['id']; ?>" class="btn btn-sm btn-outline-primary w-100 mb-2">Bearbeiten</a>
                    <?php endif; ?>
                    <?php if (isAdmin()): ?>
                        <form method="POST" action="admin.php" class="d-inline w-100">
                            <input type="hidden" name="action" value="block_video">
                            <input type="hidden" name="video_id" value="<?php echo $video['id']; ?>">
                            <button type="submit" class="btn btn-sm btn-outline-warning w-100 mb-2" onclick="return confirm('Clip wirklich sperren?');">
                                Clip sperren
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

