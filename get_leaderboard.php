<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

$response = [
    'success' => false,
    'error' => '',
    'leaderboard_data' => [],
    'logged_in' => isset($_SESSION['user_id']),
    'current_user_id' => $_SESSION['user_id'] ?? null
];

try {
    if ($conn) {
        // First, check if created_at column exists
        $check_column = "SHOW COLUMNS FROM leaderboard LIKE 'created_at'";
        $column_result = mysqli_query($conn, $check_column);
        
        if (mysqli_num_rows($column_result) > 0) {
            // Column exists, use it in ORDER BY
            $query = "SELECT 
                        l.*,
                        u.username
                      FROM leaderboard l
                      JOIN users u ON l.user_id = u.id
                      ORDER BY l.score DESC, l.created_at DESC
                      LIMIT 10";
        } else {
            // Column doesn't exist, order by score only
            $query = "SELECT 
                        l.*,
                        u.username
                      FROM leaderboard l
                      JOIN users u ON l.user_id = u.id
                      ORDER BY l.score DESC
                      LIMIT 10";
        }
        
        $result = mysqli_query($conn, $query);
        if ($result) {
            $leaderboard_data = [];
            while ($row = mysqli_fetch_assoc($result)) {
                $leaderboard_data[] = $row;
            }
            
            $response['success'] = true;
            $response['leaderboard_data'] = $leaderboard_data;
            
            // Calculate user's rank if logged in
            if (isset($_SESSION['user_id'])) {
                $user_id = $_SESSION['user_id'];
                $rank = 1;
                $user_rank = null;
                foreach ($leaderboard_data as $player) {
                    if ($player['user_id'] == $user_id) {
                        $user_rank = $rank;
                        break;
                    }
                    $rank++;
                }
                $response['user_rank'] = $user_rank;
            }
        } else {
            $response['error'] = "Error fetching leaderboard: " . mysqli_error($conn);
        }
    } else {
        $response['error'] = "Database connection failed";
    }
} catch (Exception $e) {
    $response['error'] = "Database error: " . $e->getMessage();
}

echo json_encode($response);
?>