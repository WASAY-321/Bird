<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Get user stats
$query = "SELECT 
            u.username,
            u.avatar,
            COALESCE(us.high_score, 0) as high_score,
            COALESCE(us.total_games, 0) as total_games,
            COALESCE(us.total_distance, 0) as total_distance,
            COALESCE(us.total_play_time, 0) as total_play_time,
            COALESCE(us.best_combo, 0) as best_combo,
            us.last_played
          FROM users u
          LEFT JOIN user_stats us ON u.id = us.user_id
          WHERE u.id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user_stats = mysqli_fetch_assoc($result);

// Get recent games
$recent_query = "SELECT score, distance, duration, played_at 
                FROM game_sessions 
                WHERE user_id = ? 
                ORDER BY played_at DESC 
                LIMIT 10";
$recent_stmt = mysqli_prepare($conn, $recent_query);
mysqli_stmt_bind_param($recent_stmt, "i", $user_id);
mysqli_stmt_execute($recent_stmt);
$recent_result = mysqli_stmt_get_result($recent_stmt);
$recent_games = mysqli_fetch_all($recent_result, MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Stats - Fluffy Bird</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f0f0f0; }
        .container { max-width: 800px; margin: 0 auto; padding: 20px; }
        .stats-card { background: white; border-radius: 10px; padding: 20px; margin: 20px 0; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .stat-item { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #eee; }
        .stat-label { font-weight: bold; color: #666; }
        .stat-value { font-weight: bold; color: #ff8c00; }
        .game-history { width: 100%; border-collapse: collapse; }
        .game-history th, .game-history td { padding: 10px; text-align: left; border-bottom: 1px solid #eee; }
        .game-history th { background: #f8f8f8; }
        .back-btn { display: inline-block; margin: 20px 0; padding: 10px 20px; background: #ff8c00; color: white; text-decoration: none; border-radius: 5px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>My Game Statistics</h1>
        <a href="play.php" class="back-btn">← Back to Game</a>
        
        <div class="stats-card">
            <h2>Overall Stats</h2>
            <div class="stat-item">
                <span class="stat-label">High Score:</span>
                <span class="stat-value"><?php echo $user_stats['high_score']; ?></span>
            </div>
            <div class="stat-item">
                <span class="stat-label">Total Games:</span>
                <span class="stat-value"><?php echo $user_stats['total_games']; ?></span>
            </div>
            <div class="stat-item">
                <span class="stat-label">Total Distance:</span>
                <span class="stat-value"><?php echo number_format($user_stats['total_distance'], 1); ?>m</span>
            </div>
            <div class="stat-item">
                <span class="stat-label">Total Play Time:</span>
                <span class="stat-value"><?php echo gmdate("H:i:s", $user_stats['total_play_time']); ?></span>
            </div>
            <div class="stat-item">
                <span class="stat-label">Best Combo:</span>
                <span class="stat-value"><?php echo $user_stats['best_combo']; ?></span>
            </div>
        </div>
        
        <div class="stats-card">
            <h2>Recent Games</h2>
            <table class="game-history">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Score</th>
                        <th>Distance</th>
                        <th>Duration</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_games as $game): ?>
                    <tr>
                        <td><?php echo date('Y-m-d H:i', strtotime($game['played_at'])); ?></td>
                        <td style="font-weight: bold; color: #ff8c00;"><?php echo $game['score']; ?></td>
                        <td><?php echo number_format($game['distance'], 1); ?>m</td>
                        <td><?php echo gmdate("i:s", $game['duration']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>