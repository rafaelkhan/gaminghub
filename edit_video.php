<?php
require_once 'config.php';
requireLogin();

$pdo = getDB();
$video_id = intval($_GET['id'] ?? 0);
$user_id = getCurrentUserId();

if (!$video_id) {
    header('Location: dashboard.php');
    exit;
}

// Get video and verify ownership
$stmt = $pdo->prepare("SELECT * FROM videos WHERE id = ? AND user_id = ?");
$stmt->execute([$video_id, $user_id]);
$video = $stmt->fetch();

if (!$video) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $game_id = intval($_POST['game_id'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    
    if (empty($title) || empty($game_id) || empty($description)) {
        $error = 'Bitte füllen Sie alle Felder aus.';
    } else {
        $stmt = $pdo->prepare("UPDATE videos SET title = ?, game_id = ?, description = ? WHERE id = ? AND user_id = ?");
        if ($stmt->execute([$title, $game_id, $description, $video_id, $user_id])) {
            $success = 'Clip erfolgreich aktualisiert!';
            $video['title'] = $title;
            $video['game_id'] = $game_id;
            $video['description'] = $description;
        } else {
            $error = 'Fehler beim Aktualisieren.';
        }
    }
}

// Get all games
$games = $pdo->query("SELECT id, name FROM games ORDER BY name")->fetchAll();

$pageTitle = 'Clip bearbeiten';
include 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-body">
                <h2 class="card-title mb-4">Clip bearbeiten</h2>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="mb-3">
                        <label for="title" class="form-label">Titel *</label>
                        <input type="text" class="form-control" id="title" name="title" required value="<?php echo htmlspecialchars($video['title']); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="game_id" class="form-label">Spiel *</label>
                        <select class="form-select" id="game_id" name="game_id" required>
                            <option value="">Bitte wählen...</option>
                            <?php foreach ($games as $game): ?>
                                <option value="<?php echo $game['id']; ?>" <?php echo $video['game_id'] == $game['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($game['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Beschreibung *</label>
                        <textarea class="form-control" id="description" name="description" rows="4" required><?php echo htmlspecialchars($video['description']); ?></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Speichern</button>
                    <a href="dashboard.php" class="btn btn-secondary">Abbrechen</a>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

