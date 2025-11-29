<?php
require_once 'config.php';
requireLogin();

$pdo = getDB();
$user_id = getCurrentUserId();

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_video'])) {
    $video_id = intval($_POST['video_id']);
    
    // Verify ownership
    $stmt = $pdo->prepare("SELECT video_path FROM videos WHERE id = ? AND user_id = ?");
    $stmt->execute([$video_id, $user_id]);
    $video = $stmt->fetch();
    
    if ($video) {
        // Delete file
        if (file_exists($video['video_path'])) {
            unlink($video['video_path']);
        }
        
        // Delete from database (cascade will handle likes)
        $stmt = $pdo->prepare("DELETE FROM videos WHERE id = ? AND user_id = ?");
        $stmt->execute([$video_id, $user_id]);
    }
}

// Get user's videos
$stmt = $pdo->prepare("SELECT v.*, g.name as game_name 
                       FROM videos v 
                       JOIN games g ON v.game_id = g.id 
                       WHERE v.user_id = ? 
                       ORDER BY v.created_at DESC");
$stmt->execute([$user_id]);
$videos = $stmt->fetchAll();

$pageTitle = 'Meine Clips';
include 'includes/header.php';
?>

<h1 class="mb-4">Meine Clips</h1>

<?php if (empty($videos)): ?>
    <div class="alert alert-info">
        <i class="bi bi-info-circle"></i> Sie haben noch keine Clips hochgeladen. 
        <a href="upload.php">Jetzt den ersten Clip hochladen</a>!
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
                        
                        <?php if ($video['is_blocked']): ?>
                            <span class="badge bg-warning">Gesperrt</span>
                        <?php elseif (!$video['is_public']): ?>
                            <span class="badge bg-secondary">Privat</span>
                        <?php endif; ?>
                    </div>
                    <div class="card-footer bg-white d-flex justify-content-between align-items-center">
                        <div>
                            <i class="bi bi-heart-fill text-danger"></i> <small><?php echo $video['likes_count']; ?></small>
                            <small class="text-muted ms-2">
                                <i class="bi bi-clock"></i> <?php echo date('d.m.Y', strtotime($video['created_at'])); ?>
                            </small>
                        </div>
                        <div>
                            <a href="edit_video.php?id=<?php echo $video['id']; ?>" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <form method="POST" class="d-inline" onsubmit="return confirm('Clip wirklich löschen?');">
                                <input type="hidden" name="video_id" value="<?php echo $video['id']; ?>">
                                <input type="hidden" name="delete_video" value="1">
                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>

