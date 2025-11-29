<?php
require_once 'config.php';

$pdo = getDB();
$error = '';
$success = '';

// Handle review submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isLoggedIn() && isset($_POST['submit_review'])) {
    $game_id = intval($_POST['game_id'] ?? 0);
    $rating = intval($_POST['rating'] ?? 0);
    $review_text = trim($_POST['review_text'] ?? '');
    
    if ($game_id && $rating >= 1 && $rating <= 5 && !empty($review_text)) {
        // Check if user already reviewed this game
        $stmt = $pdo->prepare("SELECT id FROM reviews WHERE user_id = ? AND game_id = ?");
        $stmt->execute([getCurrentUserId(), $game_id]);
        
        if ($stmt->fetch()) {
            // Update existing review
            $stmt = $pdo->prepare("UPDATE reviews SET rating = ?, review_text = ? WHERE user_id = ? AND game_id = ?");
            $stmt->execute([$rating, $review_text, getCurrentUserId(), $game_id]);
            $success = 'Bewertung aktualisiert!';
        } else {
            // Insert new review
            $stmt = $pdo->prepare("INSERT INTO reviews (user_id, game_id, rating, review_text) VALUES (?, ?, ?, ?)");
            $stmt->execute([getCurrentUserId(), $game_id, $rating, $review_text]);
            $success = 'Bewertung erfolgreich abgegeben!';
        }
    } else {
        $error = 'Bitte füllen Sie alle Felder korrekt aus.';
    }
}

// Get all games with average ratings
$games = $pdo->query("
    SELECT g.*, 
           AVG(r.rating) as avg_rating,
           COUNT(r.id) as review_count
    FROM games g
    LEFT JOIN reviews r ON g.id = r.game_id AND r.is_blocked = 0
    GROUP BY g.id
    ORDER BY g.name
")->fetchAll();

// Get user's reviews if logged in
$user_reviews = [];
if (isLoggedIn()) {
    $stmt = $pdo->prepare("SELECT game_id, rating, review_text FROM reviews WHERE user_id = ?");
    $stmt->execute([getCurrentUserId()]);
    $user_reviews = [];
    while ($row = $stmt->fetch()) {
        $user_reviews[$row['game_id']] = $row;
    }
}

$pageTitle = 'Spiele & Reviews';
include 'includes/header.php';
?>

<h1 class="mb-4">Spiele & Reviews</h1>

<?php if ($error): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>

<div class="row g-4">
    <?php foreach ($games as $game): ?>
        <div class="col-md-6 col-lg-4">
            <div class="card h-100">
                <div class="card-body">
                    <h5 class="card-title"><?php echo htmlspecialchars($game['name']); ?></h5>
                    
                    <?php if ($game['description']): ?>
                        <p class="card-text text-muted small"><?php echo htmlspecialchars($game['description']); ?></p>
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <?php if ($game['avg_rating']): ?>
                            <div class="star-rating">
                                <?php 
                                $avg = round($game['avg_rating'], 1);
                                $full_stars = floor($avg);
                                $has_half = ($avg - $full_stars) >= 0.5;
                                ?>
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <?php if ($i <= $full_stars): ?>
                                        <i class="bi bi-star-fill"></i>
                                    <?php elseif ($i == $full_stars + 1 && $has_half): ?>
                                        <i class="bi bi-star-half"></i>
                                    <?php else: ?>
                                        <i class="bi bi-star"></i>
                                    <?php endif; ?>
                                <?php endfor; ?>
                                <strong class="ms-2"><?php echo number_format($avg, 1); ?></strong>
                            </div>
                            <small class="text-muted">(<?php echo $game['review_count']; ?> Bewertungen)</small>
                        <?php else: ?>
                            <small class="text-muted">Noch keine Bewertungen</small>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (isLoggedIn()): ?>
                        <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#reviewModal<?php echo $game['id']; ?>">
                            <?php echo isset($user_reviews[$game['id']]) ? 'Bewertung bearbeiten' : 'Bewerten'; ?>
                        </button>
                    <?php else: ?>
                        <p class="text-muted small mb-0">Melden Sie sich an, um zu bewerten.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Review Modal -->
        <?php if (isLoggedIn()): ?>
            <div class="modal fade" id="reviewModal<?php echo $game['id']; ?>" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title"><?php echo htmlspecialchars($game['name']); ?> bewerten</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <form method="POST">
                            <div class="modal-body">
                                <input type="hidden" name="game_id" value="<?php echo $game['id']; ?>">
                                
                                <div class="mb-3">
                                    <label class="form-label">Sterne (1-5)</label>
                                    <div class="star-rating-input">
                                        <?php 
                                        $current_rating = isset($user_reviews[$game['id']]) ? $user_reviews[$game['id']]['rating'] : 0;
                                        for ($i = 1; $i <= 5; $i++): 
                                        ?>
                                            <input type="radio" name="rating" id="rating<?php echo $game['id']; ?>_<?php echo $i; ?>" value="<?php echo $i; ?>" 
                                                   <?php echo $current_rating == $i ? 'checked' : ''; ?> required>
                                            <label for="rating<?php echo $game['id']; ?>_<?php echo $i; ?>" class="star-label">
                                                <i class="bi bi-star<?php echo $i <= $current_rating ? '-fill' : ''; ?>"></i>
                                            </label>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="review_text<?php echo $game['id']; ?>" class="form-label">Bewertungstext</label>
                                    <textarea class="form-control" id="review_text<?php echo $game['id']; ?>" name="review_text" rows="4" required><?php echo isset($user_reviews[$game['id']]) ? htmlspecialchars($user_reviews[$game['id']]['review_text']) : ''; ?></textarea>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Abbrechen</button>
                                <button type="submit" name="submit_review" class="btn btn-primary">Speichern</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>
</div>

<style>
.star-rating-input {
    display: flex;
    gap: 5px;
    font-size: 2rem;
}
.star-rating-input input[type="radio"] {
    display: none;
}
.star-rating-input label {
    cursor: pointer;
    color: #ddd;
    transition: color 0.2s;
}
.star-rating-input input[type="radio"]:checked ~ label,
.star-rating-input label:hover,
.star-rating-input label:hover ~ label {
    color: #ffc107;
}
.star-rating-input input[type="radio"]:checked + label {
    color: #ffc107;
}
</style>

<script>
// Star rating interaction
document.querySelectorAll('.star-rating-input').forEach(function(container) {
    const labels = container.querySelectorAll('label');
    const inputs = container.querySelectorAll('input[type="radio"]');
    
    labels.forEach(function(label, index) {
        label.addEventListener('mouseenter', function() {
            for (let i = 0; i <= index; i++) {
                labels[i].querySelector('i').className = 'bi bi-star-fill';
            }
        });
    });
    
    container.addEventListener('mouseleave', function() {
        inputs.forEach(function(input, index) {
            if (input.checked) {
                for (let i = 0; i <= index; i++) {
                    labels[i].querySelector('i').className = 'bi bi-star-fill';
                }
                for (let i = index + 1; i < labels.length; i++) {
                    labels[i].querySelector('i').className = 'bi bi-star';
                }
            }
        });
    });
    
    inputs.forEach(function(input, index) {
        input.addEventListener('change', function() {
            for (let i = 0; i <= index; i++) {
                labels[i].querySelector('i').className = 'bi bi-star-fill';
            }
            for (let i = index + 1; i < labels.length; i++) {
                labels[i].querySelector('i').className = 'bi bi-star';
            }
        });
    });
});
</script>

<?php include 'includes/footer.php'; ?>

