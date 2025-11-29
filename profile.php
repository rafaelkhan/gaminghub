<?php
require_once 'config.php';
requireLogin();

$pdo = getDB();
$user_id = getCurrentUserId();
$error = '';
$success = '';

// Get current user data
$stmt = $pdo->prepare("SELECT username, email, avatar_path FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $avatar_file = $_FILES['avatar'] ?? null;
    
    if (empty($username) || empty($email)) {
        $error = 'Bitte füllen Sie alle Pflichtfelder aus.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Ungültige E-Mail-Adresse.';
    } else {
        // Check if username or email is already taken by another user
        $stmt = $pdo->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?");
        $stmt->execute([$username, $email, $user_id]);
        if ($stmt->fetch()) {
            $error = 'Benutzername oder E-Mail bereits vergeben.';
        } else {
            $avatar_path = $user['avatar_path'];
            
            // Handle avatar upload
            if ($avatar_file && $avatar_file['error'] === UPLOAD_ERR_OK) {
                if (!in_array($avatar_file['type'], ALLOWED_IMAGE_TYPES)) {
                    $error = 'Nur JPEG und PNG Bilder sind erlaubt.';
                } elseif ($avatar_file['size'] > MAX_AVATAR_SIZE) {
                    $error = 'Das Bild ist zu groß (max. 2 MB).';
                } else {
                    // Delete old avatar if exists
                    if ($avatar_path && file_exists($avatar_path)) {
                        unlink($avatar_path);
                    }
                    
                    // Generate secure filename
                    $extension = pathinfo($avatar_file['name'], PATHINFO_EXTENSION);
                    $filename = $user_id . '_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
                    $target_path = UPLOAD_AVATAR_DIR . $filename;
                    
                    if (move_uploaded_file($avatar_file['tmp_name'], $target_path)) {
                        $avatar_path = 'uploads/avatars/' . $filename;
                    } else {
                        $error = 'Fehler beim Hochladen des Avatars.';
                    }
                }
            }
            
            if (empty($error)) {
                // Update user
                $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, avatar_path = ? WHERE id = ?");
                if ($stmt->execute([$username, $email, $avatar_path, $user_id])) {
                    $_SESSION['username'] = $username;
                    $_SESSION['email'] = $email;
                    $_SESSION['avatar_path'] = $avatar_path;
                    $user['username'] = $username;
                    $user['email'] = $email;
                    $user['avatar_path'] = $avatar_path;
                    $success = 'Profil erfolgreich aktualisiert!';
                } else {
                    $error = 'Fehler beim Aktualisieren des Profils.';
                }
            }
        }
    }
}

// Get user statistics
$stmt = $pdo->prepare("SELECT COUNT(*) FROM videos WHERE user_id = ?");
$stmt->execute([$user_id]);
$videos_count = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM reviews WHERE user_id = ?");
$stmt->execute([$user_id]);
$reviews_count = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT SUM(likes_count) FROM videos WHERE user_id = ?");
$stmt->execute([$user_id]);
$likes_received = $stmt->fetchColumn() ?: 0;

$stats = [
    'videos' => $videos_count,
    'reviews' => $reviews_count,
    'likes_received' => $likes_received
];

$pageTitle = 'Profil';
include 'includes/header.php';
?>

<div class="row">
    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-body text-center">
                <?php if ($user['avatar_path']): ?>
                    <img src="<?php echo htmlspecialchars($user['avatar_path']); ?>" class="avatar-medium mb-3" alt="Avatar">
                <?php else: ?>
                    <div class="avatar-medium bg-secondary rounded-circle d-inline-flex align-items-center justify-content-center mb-3">
                        <i class="bi bi-person-fill text-white" style="font-size: 3rem;"></i>
                    </div>
                <?php endif; ?>
                <h4><?php echo htmlspecialchars($user['username']); ?></h4>
                <p class="text-muted"><?php echo htmlspecialchars($user['email']); ?></p>
            </div>
        </div>
        
        <div class="card">
            <div class="card-body">
                <h5 class="card-title">Statistiken</h5>
                <ul class="list-unstyled">
                    <li><i class="bi bi-film"></i> Clips: <strong><?php echo $stats['videos']; ?></strong></li>
                    <li><i class="bi bi-star"></i> Bewertungen: <strong><?php echo $stats['reviews']; ?></strong></li>
                    <li><i class="bi bi-heart"></i> Likes erhalten: <strong><?php echo $stats['likes_received']; ?></strong></li>
                </ul>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card">
            <div class="card-body">
                <h2 class="card-title mb-4">Profil bearbeiten</h2>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>
                
                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label for="username" class="form-label">Benutzername *</label>
                        <input type="text" class="form-control" id="username" name="username" required value="<?php echo htmlspecialchars($user['username']); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="email" class="form-label">E-Mail *</label>
                        <input type="email" class="form-control" id="email" name="email" required value="<?php echo htmlspecialchars($user['email']); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="avatar" class="form-label">Avatar (JPEG, PNG, max. 2 MB)</label>
                        <input type="file" class="form-control" id="avatar" name="avatar" accept="image/jpeg,image/png">
                        <small class="form-text text-muted">Lassen Sie das Feld leer, um den aktuellen Avatar beizubehalten.</small>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Speichern</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

