<?php
require_once 'config.php';
requireLogin();

$pdo = getDB();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $game_id = intval($_POST['game_id'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $video_file = $_FILES['video'] ?? null;
    
    if (empty($title) || empty($game_id) || empty($description) || !$video_file || $video_file['error'] !== UPLOAD_ERR_OK) {
        $error = 'Bitte füllen Sie alle Felder aus und wählen Sie eine Videodatei.';
    } elseif (!in_array($video_file['type'], ALLOWED_VIDEO_TYPES)) {
        $error = 'Nur MP4 und WebM Dateien sind erlaubt.';
    } elseif ($video_file['size'] > MAX_VIDEO_SIZE) {
        $error = 'Die Videodatei ist zu groß (max. 50 MB).';
    } else {
        // Generate secure filename
        $extension = pathinfo($video_file['name'], PATHINFO_EXTENSION);
        $filename = getCurrentUserId() . '_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
        $target_path = UPLOAD_VIDEO_DIR . $filename;
        
        if (move_uploaded_file($video_file['tmp_name'], $target_path)) {
            $video_path = 'uploads/videos/' . $filename;
            $stmt = $pdo->prepare("INSERT INTO videos (user_id, game_id, title, description, video_path) VALUES (?, ?, ?, ?, ?)");
            
            if ($stmt->execute([getCurrentUserId(), $game_id, $title, $description, $video_path])) {
                $success = 'Clip erfolgreich hochgeladen!';
                // Reset form
                $title = $description = '';
            } else {
                $error = 'Fehler beim Speichern in der Datenbank.';
                unlink($target_path); // Clean up uploaded file
            }
        } else {
            $error = 'Fehler beim Hochladen der Datei.';
        }
    }
}

// Get all games
$games = $pdo->query("SELECT id, name FROM games ORDER BY name")->fetchAll();

$pageTitle = 'Clip hochladen';
include 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-body">
                <h2 class="card-title mb-4">Clip hochladen</h2>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>
                
                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label for="title" class="form-label">Titel *</label>
                        <input type="text" class="form-control" id="title" name="title" required value="<?php echo htmlspecialchars($title ?? ''); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="game_id" class="form-label">Spiel *</label>
                        <select class="form-select" id="game_id" name="game_id" required>
                            <option value="">Bitte wählen...</option>
                            <?php foreach ($games as $game): ?>
                                <option value="<?php echo $game['id']; ?>" <?php echo (isset($game_id) && $game_id == $game['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($game['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Beschreibung *</label>
                        <textarea class="form-control" id="description" name="description" rows="4" required><?php echo htmlspecialchars($description ?? ''); ?></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="video" class="form-label">Videodatei (MP4, WebM, max. 50 MB) *</label>
                        <input type="file" class="form-control" id="video" name="video" accept="video/mp4,video/webm" required>
                        <small class="form-text text-muted">Nur MP4 und WebM Dateien werden akzeptiert.</small>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Hochladen</button>
                    <a href="dashboard.php" class="btn btn-secondary">Abbrechen</a>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

