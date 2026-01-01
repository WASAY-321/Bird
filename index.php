<?php 
session_start();
require_once 'config.php';

// Check if user is logged in
$logged_in = isset($_SESSION['user_id']);
$username = $_SESSION['username'] ?? 'Guest';

// Fetch user's high score if logged in
$user_high_score = 0;
if ($logged_in && isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $score_query = "SELECT MAX(score) as high_score FROM leaderboard WHERE user_id = '$user_id'";
    $score_result = mysqli_query($conn, $score_query);
    if ($score_result && $score_row = mysqli_fetch_assoc($score_result)) {
        $user_high_score = $score_row['high_score'] ?? 0;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fluffy Bird</title>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka+One&family=Nunito:wght@700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            user-select: none;
            -webkit-user-select: none;
        }

        body {
            font-family: 'Fredoka One', cursive;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            overflow: hidden;
            height: 100vh;
            width: 100vw;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        @media (max-height: 600px) {
            body {
                overflow-y: auto;
                height: auto;
                min-height: 100vh;
                align-items: flex-start;
            }
        }

        .game-container {
            position: relative;
            width: 100%;
            height: 100%;
            background: url('assets/background.png') no-repeat center center;
            background-size: cover;
            display: flex;
            flex-direction: column;
            align-items: center;
            box-shadow: 0 0 80px rgba(74, 144, 226, 0.3);
            overflow-y: auto;
            overflow-x: hidden;
            animation: containerAppear 0.8s ease-out;
            scrollbar-width: none;
        }
        
        .game-container::-webkit-scrollbar {
             display: none;
        }

        /* Desktop Responsiveness */
        @media (min-width: 768px) {
            .game-container {
                max-width: 100%;
                height: 100vh;
                border-radius: 0;
                border: none;
            }

            .logo-img {
                max-width: 600px;
            }

            .menu-buttons {
                max-width: 500px;
                gap: 35px;
            }

            .btn {
                font-size: 32px;
                padding: 25px;
                border-width: 6px;
                border-radius: 80px;
            }
            
            .btn-icon {
                font-size: 32px;
            }

            .header {
                padding: 40px;
            }

            .profile-card {
                padding: 12px 35px 12px 12px;
                border-radius: 60px;
            }

            .avatar {
                width: 70px;
                height: 70px;
            }

            .profile-name {
                font-size: 28px;
            }

            .high-score {
                font-size: 18px;
            }

            .header-icon {
                font-size: 42px;
            }

            .trophy-icon {
                font-size: 44px;
            }


        }

        @keyframes containerAppear {
            0% {
                opacity: 0;
                transform: scale(0.9) translateY(50px);
            }
            100% {
                opacity: 1;
                transform: scale(1) translateY(0);
            }
        }

        /* Header Area */
        .header {
            width: 100%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 25px;
            z-index: 10;
            animation: slideDown 0.6s ease-out 0.2s both;
        }

        .header-right {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        @keyframes slideDown {
            0% {
                opacity: 0;
                transform: translateY(-50px);
            }
            100% {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Profile Block */
        .profile-card {
            display: flex;
            align-items: center;
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            border-radius: 50px;
            padding: 8px 25px 8px 8px;
            box-shadow: 0 6px 20px rgba(79, 172, 254, 0.4);
            position: relative;
            animation: cardPulse 2s infinite;
            border: 3px solid rgba(255, 255, 255, 0.3);
        }

        @keyframes cardPulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.02); }
        }

        .avatar {
            width: 55px;
            height: 55px;
            background: linear-gradient(135deg, #ffd700, #ff9500);
            border-radius: 50%;
            border: 3px solid #fff;
            overflow: hidden;
            display: flex;
            justify-content: center;
            align-items: center;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
        }

        .avatar i {
            font-size: 28px;
            color: #fff;
            filter: drop-shadow(1px 1px 2px rgba(0,0,0,0.2));
        }

        .profile-info {
            display: flex;
            flex-direction: column;
            margin-left: 12px;
            color: white;
            line-height: 1.2;
        }

        .profile-name {
            font-size: 20px;
            text-transform: uppercase;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
            letter-spacing: 0.5px;
        }

        .high-score {
            font-size: 14px;
            font-family: 'Nunito', sans-serif;
            font-weight: 900;
            text-shadow: 1px 1px 3px rgba(0,0,0,0.3);
            color: #ffeb3b;
        }

        /* Header Buttons */
        .header-btn {
            background: transparent;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            width: 70px;
            height: 70px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(5px);
        }
        
        .header-btn:hover {
            transform: scale(1.1);
            background: rgba(255, 255, 255, 0.2);
        }

        .header-btn:active {
            transform: scale(0.95);
        }

        .header-icon {
            font-size: 32px;
            color: white;
            filter: drop-shadow(0 4px 6px rgba(0,0,0,0.3));
        }
        
        /* Specific styles for each icon */
        .achievements-btn i {
            color: #ffd700;
            background: linear-gradient(135deg, #ffd700, #ff9500);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .leaderboard-btn i {
            color: #4facfe;
            background: linear-gradient(135deg, #4facfe, #00f2fe);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .settings-btn i {
            color: #9c27b0;
            background: linear-gradient(135deg, #9c27b0, #673ab7);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* REMOVED ANIMATIONS FROM HEADER BUTTONS */

        /* Main Content Wrapper */
        .main-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            width: 100%;
            margin-top: -50px;
        }

        /* Logo Area */
        .logo-container {
            margin: 0 0 40px;
            width: 90%;
            display: flex;
            justify-content: center;
            animation: logoFloat 4s ease-in-out infinite, logoAppear 0.8s ease-out 0.4s both;
        }

        @keyframes logoFloat {
            0%, 100% { transform: translateY(0) scale(1); }
            50% { transform: translateY(-15px) scale(1.02); }
        }

        @keyframes logoAppear {
            0% {
                opacity: 0;
                transform: scale(0.5) rotate(-10deg);
            }
            100% {
                opacity: 1;
                transform: scale(1) rotate(0);
            }
        }

        .logo-img {
            max-width: 350px;
            width: 100%;
            filter: drop-shadow(0 15px 30px rgba(0,0,0,0.5));
        }

        /* Menu Buttons Area */
        .menu-buttons {
            display: flex;
            flex-direction: column;
            gap: 25px;
            width: 85%;
            max-width: 320px;
            animation: buttonsAppear 0.8s ease-out 0.6s both;
        }

        @keyframes buttonsAppear {
            0% {
                opacity: 0;
                transform: translateY(30px);
            }
            100% {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .btn {
            background: linear-gradient(180deg, #ffd700 0%, #ff8c00 100%);
            border: 4px solid #fff;
            border-radius: 60px;
            padding: 18px;
            width: 100%;
            color: #fff;
            font-family: 'Fredoka One', cursive;
            font-size: 22px;
            text-align: center;
            text-transform: uppercase;
            cursor: pointer;
            position: relative;
            box-shadow: 
                0 8px 0 #cc5500,
                0 15px 20px rgba(0,0,0,0.4),
                inset 0 4px 8px rgba(255,255,255,0.5);
            text-shadow: 2px 2px 0 rgba(0,0,0,0.2);
            transition: all 0.2s cubic-bezier(0.68, -0.55, 0.27, 1.55);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            overflow: hidden;
        }

        .btn:hover {
            transform: translateY(-3px);
            box-shadow: 
                0 11px 0 #cc5500,
                0 18px 25px rgba(0,0,0,0.5);
        }

        .btn:active {
            transform: translateY(6px);
            box-shadow: 
                0 2px 0 #cc5500,
                0 5px 10px rgba(0,0,0,0.3);
        }

        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }

        .btn:hover::before {
            left: 100%;
        }

        .btn-icon {
            font-size: 24px;
            filter: drop-shadow(1px 1px 2px rgba(0,0,0,0.3));
        }

        /* Footer Area Removed */

        /* Background particles effect */
        .particles {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 0;
        }

        .particle {
            position: absolute;
            width: 3px;
            height: 3px;
            background: rgba(255, 255, 255, 0.5);
            border-radius: 50%;
            animation: floatParticle linear infinite;
        }

        @keyframes floatParticle {
            0% {
                transform: translateY(100vh) translateX(0);
                opacity: 0;
            }
            10% {
                opacity: 1;
            }
            90% {
                opacity: 1;
            }
            100% {
                transform: translateY(-100px) translateX(20px);
                opacity: 0;
            }
        }

        /* Leaderboard Modal Styles */
        .leaderboard-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .leaderboard-table th {
            background: #543847;
            color: white;
            padding: 15px;
            font-size: 16px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .leaderboard-table td {
            padding: 12px 15px;
            border-bottom: 2px solid #eee;
            color: #333;
            font-family: 'Nunito', sans-serif;
            font-weight: 700;
        }

        .leaderboard-table tr:nth-child(even) {
            background: rgba(84, 56, 71, 0.05);
        }

        .leaderboard-table tr:hover {
            background: rgba(255, 140, 0, 0.1);
        }

        .rank-cell {
            text-align: center;
            font-weight: bold;
            font-size: 18px;
            color: #543847;
            width: 80px;
        }

        .player-cell {
            text-align: left;
            font-weight: bold;
            color: #333;
        }

        .score-cell {
            text-align: right;
            font-weight: 900;
            color: #ff8c00;
            font-size: 18px;
            width: 100px;
        }

        /* Medal Icons */
        .rank-1 { color: #ffd700 !important; }
        .rank-2 { color: #c0c0c0 !important; }
        .rank-3 { color: #cd7f32 !important; }

        .medal {
            font-size: 18px;
            margin-right: 5px;
        }

        /* Current User Highlight */
        .current-user {
            background: rgba(255, 215, 0, 0.2) !important;
            font-weight: bold;
        }

        /* Stats Cards */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-top: 25px;
        }

        .stat-card {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            padding: 15px;
            border-radius: 12px;
            color: white;
            text-align: center;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }

        .stat-label {
            font-size: 12px;
            opacity: 0.9;
            margin-bottom: 5px;
        }

        .stat-value {
            font-size: 20px;
            font-weight: bold;
        }

        /* Error Message */
        .error-message {
            padding: 20px;
            background: rgba(231, 76, 60, 0.1);
            border: 2px solid #e74c3c;
            border-radius: 10px;
            color: #e74c3c;
            margin-bottom: 20px;
            text-align: center;
        }

        /* No Data Message */
        .no-data {
            padding: 40px;
            text-align: center;
            color: #543847;
            font-size: 18px;
            background: rgba(255,255,255,0.5);
            border-radius: 15px;
        }

        .no-data i {
            font-size: 48px;
            color: #ff8c00;
            margin-bottom: 20px;
            display: block;
        }

        /* Tablet Responsiveness */
        @media (min-width: 481px) and (max-width: 767px) {
            .logo-img {
                max-width: 450px;
            }
            .btn {
                font-size: 26px;
                padding: 20px;
            }
            .game-container {
                max-width: 100%;
                border: none;
            }
        }

        /* Mobile Landscape & Short Screens */
        @media (max-height: 500px) and (orientation: landscape) {
            .header {
                padding: 10px 25px;
            }
            .logo-container {
                margin: 10px 0 20px;
            }
            .logo-img {
                max-width: 250px;
            }
            .profile-card {
                padding: 5px 15px 5px 5px;
            }
            .avatar {
                width: 40px;
                height: 40px;
            }
            .main-content {
                margin-top: 0;
            }
            .menu-buttons {
                gap: 15px;
            }
            .btn {
                padding: 12px;
                font-size: 18px;
            }
            .footer {
                margin-bottom: 20px;
            }
            .header-btn {
                width: 50px;
                height: 50px;
            }
            .header-icon {
                font-size: 22px;
            }
        }

        /* Mobile Portrait Responsiveness */
        @media (max-width: 480px) {
            .game-container {
                max-width: 100%;
                height: 100%;
                border-radius: 0;
                border: none;
            }
            
            .header {
                padding: 15px;
            }

            .header-btn {
                width: 50px;
                height: 50px;
            }

            .header-icon {
                font-size: 22px;
            }

            .profile-name {
                font-size: 16px;
            }
            
            .logo-container {
                margin: 20px 0 30px;
            }

            .logo-img {
                max-width: 260px;
            }
            
            .btn {
                font-size: 18px;
                padding: 15px;
                border-width: 3px;
                border-radius: 40px;
            }

            .btn-icon {
                font-size: 18px;
            }
        }

        /* Modal Styling */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.7);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 1000;
            backdrop-filter: blur(5px);
        }
        
        .modal-content {
            background: #ded895;
            padding: 30px;
            border-radius: 20px;
            width: 90%;
            max-width: 800px;
            position: relative;
            border: 4px solid #543847;
            text-align: center;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .modal-content h2 { 
            color: #543847; 
            margin-bottom: 20px;
            font-size: 28px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .close-modal {
            position: absolute;
            top: 15px;
            right: 20px;
            font-size: 30px;
            cursor: pointer;
            color: #543847;
            font-weight: bold;
            background: none;
            border: none;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: all 0.3s;
        }
        
        .close-modal:hover {
            background: rgba(84, 56, 71, 0.1);
            transform: scale(1.1);
        }
        
        /* For leaderboard modal specifically */
        .leaderboard-modal .modal-content {
            max-width: 800px;
        }
        
        .leaderboard-section {
            background: rgba(255, 255, 255, 0.9);
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            border: 2px solid #543847;
        }
    </style>
</head>
<body>
    <!-- Background Particles -->
    <div class="particles" id="particles"></div>
    
    <div class="game-container">
        <!-- Header -->
        <div class="header">
            <div class="profile-card" id="profileCard">
                <div class="avatar">
                    <i class="fas fa-dove"></i> <!-- Changed from fa-user to fa-dove -->
                </div>
                <div class="profile-info">
                    <span class="profile-name" id="profileName"><?php echo htmlspecialchars($username); ?></span>
                    <span class="high-score" id="highScoreDisplay">High Score: <?php echo $user_high_score; ?></span>
                </div>
                <?php if($logged_in): ?>
                    <button class="logout-btn" onclick="logout()" style="margin-left: 10px; background: none; border: none; color: white; cursor: pointer;">
                        <i class="fas fa-right-from-bracket"></i> <!-- Changed from fa-sign-out-alt to fa-right-from-bracket -->
                    </button>
                <?php endif; ?>
            </div>
            
            <div class="header-right">
                <!-- Achievements Button -->
                <button class="header-btn achievements-btn" onclick="showAchievements()">
                    <i class="fas fa-crown header-icon"></i> <!-- Changed from fa-trophy to fa-crown -->
                </button>

                <!-- Leaderboard Button -->
                <button class="header-btn leaderboard-btn" onclick="showLeaderboard()">
                    <i class="fas fa-ranking-star header-icon"></i> <!-- Changed from fa-medal to fa-ranking-star -->
                </button>

                <!-- Settings Button -->
                <button class="header-btn settings-btn" onclick="showSettings()">
                    <i class="fas fa-sliders header-icon"></i> <!-- Changed from fa-cogs to fa-sliders -->
                </button>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Logo -->
            <div class="logo-container">
                <img src="assets/logo.png" alt="Fluffy Bird" class="logo-img">
            </div>

            <!-- Menu Buttons -->
            <div class="menu-buttons" id="mainMenu">
                <?php if($logged_in): ?>
                    <button class="btn" onclick="startGame()">
                        <i class="fas fa-play btn-icon"></i>
                        Play Game
                    </button>
                <?php else: ?>
                    <button class="btn" onclick="openModal('loginModal')">
                        <i class="fas fa-sign-in-alt btn-icon"></i>
                        Login to Play
                    </button>
                    <button class="btn btn-green" onclick="openModal('signupModal')" style="background: linear-gradient(180deg, #a4e062 0%, #6ab029 100%); box-shadow: 0 6px 0 #417514;">
                        <i class="fas fa-user-plus btn-icon"></i>
                        Sign Up
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Auth Modals -->
    <div id="loginModal" class="modal-overlay">
        <div class="modal-content">
            <span class="close-modal" onclick="closeModal('loginModal')">&times;</span>
            <h2>Login</h2>
            <form id="loginForm">
                <input type="text" name="username" placeholder="Username" required>
                <input type="password" name="password" placeholder="Password" required>
                <button type="submit" class="btn">Login</button>
            </form>
        </div>
    </div>

    <div id="signupModal" class="modal-overlay">
        <div class="modal-content">
            <span class="close-modal" onclick="closeModal('signupModal')">&times;</span>
            <h2>Sign Up</h2>
            <form id="signupForm">
                <input type="text" name="username" placeholder="Username" required>
                <input type="password" name="password" placeholder="Password" required>
                <button type="submit" class="btn btn-green">Create Account</button>
            </form>
        </div>
    </div>

    <script>
        let soundOn = true;
        
        // Modal Logic
        function openModal(id) {
            document.getElementById(id).style.display = 'flex';
        }
        
        function closeModal(id) {
            document.getElementById(id).style.display = 'none';
        }

        // Form Handlers
        document.getElementById('loginForm').onsubmit = function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            loginUser(formData);
        };

        document.getElementById('signupForm').onsubmit = function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            signupUser(formData);
        };

        function loginUser(formData) {
            fetch('auth.php?action=login', {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert(data.message || 'Login failed');
                }
            })
            .catch(err => {
                console.error('Login error:', err);
                alert('Network error. Please try again.');
            });
        }

        function signupUser(formData) {
            fetch('auth.php?action=signup', {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    alert('Account created successfully! Please login.');
                    closeModal('signupModal');
                    openModal('loginModal');
                } else {
                    alert(data.message || 'Signup failed');
                }
            })
            .catch(err => {
                console.error('Signup error:', err);
                alert('Network error. Please try again.');
            });
        }

        function logout() {
            fetch('auth.php?action=logout')
            .then(r => r.json())
            .then(() => location.reload())
            .catch(err => {
                console.error('Logout error:', err);
                location.reload();
            });
        }

        function showLeaderboard() {
            // Show loading
            let html = '<h2><i class="fas fa-trophy"></i> Loading Leaderboard...</h2>';
            showCustomModal(html, 'leaderboard-modal');
            
            // Fetch leaderboard data
            fetch('get_leaderboard.php')
            .then(r => r.json())
            .then(data => {
                if (data.error) {
                    showLeaderboardError(data.error);
                } else {
                    showLeaderboardData(data);
                }
            })
            .catch(err => {
                console.error('Leaderboard error:', err);
                showLeaderboardError('Failed to load leaderboard. Please try again.');
            });
        }
        
        function showLeaderboardData(data) {
            let html = `
                <h2><i class="fas fa-trophy"></i> TOP PLAYERS</h2>
                <div class="leaderboard-section">
            `;
            
            if (data.leaderboard_data && data.leaderboard_data.length > 0) {
                html += `
                    <table class="leaderboard-table">
                        <thead>
                            <tr>
                                <th>Rank</th>
                                <th>Player</th>
                                <th>Score</th>
                            </tr>
                        </thead>
                        <tbody>
                `;
                
                data.leaderboard_data.forEach((player, index) => {
                    const rank = index + 1;
                    const isCurrentUser = data.current_user_id && data.current_user_id == player.user_id;
                    const rowClass = isCurrentUser ? 'current-user' : '';
                    
                    // Get medal for top 3
                    let medal = '';
                    if (rank == 1) medal = '🥇';
                    else if (rank == 2) medal = '🥈';
                    else if (rank == 3) medal = '🥉';
                    
                    html += `
                        <tr class="${rowClass}">
                            <td class="rank-cell rank-${rank}">
                                <span class="medal">${medal}</span>
                                ${rank}
                            </td>
                            <td class="player-cell">
                                ${escapeHtml(player.username)}
                                ${isCurrentUser ? '<span style="color: #ff8c00; margin-left: 5px;">(You)</span>' : ''}
                            </td>
                            <td class="score-cell">${player.score}</td>
                        </tr>
                    `;
                });
                
                html += `
                        </tbody>
                    </table>
                    
                    <div class="stats-container">
                        <div class="stat-card">
                            <div class="stat-label">TOP PLAYER</div>
                            <div class="stat-value">${escapeHtml(data.leaderboard_data[0].username)}</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-label">TOP SCORE</div>
                            <div class="stat-value">${data.leaderboard_data[0].score}</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-label">TOTAL PLAYERS</div>
                            <div class="stat-value">${data.leaderboard_data.length}</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-label">YOUR RANK</div>
                            <div class="stat-value">
                                ${data.user_rank ? data.user_rank : 'Not in Top 10'}
                            </div>
                        </div>
                    </div>
                `;
            } else {
                html += `
                    <div class="no-data">
                        <i class="fas fa-trophy"></i>
                        <h3 style="color: #543847;">No Leaderboard Data Yet</h3>
                        <p>Be the first to play and top the leaderboard!</p>
                        ${data.logged_in ? 
                            '<button class="btn" onclick="startGame(); closeAllModals();" style="margin-top: 20px;"><i class="fas fa-play"></i> Start Playing</button>' : 
                            '<button class="btn" onclick="openModal(\'loginModal\'); closeAllModals();" style="margin-top: 20px;"><i class="fas fa-sign-in-alt"></i> Login to Play</button>'
                        }
                    </div>
                `;
            }
            
            html += '</div>';
            updateCustomModal(html);
        }
        
        function showLeaderboardError(error) {
            let html = `
                <h2><i class="fas fa-trophy"></i> Leaderboard</h2>
                <div class="leaderboard-section">
                    <div class="error-message">
                        <i class="fas fa-exclamation-triangle"></i>
                        <p>${escapeHtml(error)}</p>
                    </div>
                </div>
            `;
            updateCustomModal(html);
        }
        
        function showAchievements() {
            let html = '<h2><i class="fas fa-crown"></i> Coming Soon!</h2>'; <!-- Changed icon -->
            html += '<p style="color: #666; padding: 20px;">Achievements system will be available in the next update!</p>';
            showCustomModal(html);
        }
        
        function showSettings() {
            let html = '<h2><i class="fas fa-sliders"></i> Settings</h2>'; <!-- Changed icon -->
            html += `
                <div style="padding: 20px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 15px; background: rgba(255,255,255,0.3); border-radius: 10px; margin-bottom: 15px;">
                        <div style="text-align: left;">
                            <div style="color: #543847; font-weight: bold; font-size: 18px;">🔊 Sound Effects</div>
                            <div style="color: #666; font-size: 12px;">Enable or disable game sounds</div>
                        </div>
                        <label style="position: relative; display: inline-block; width: 60px; height: 34px;">
                            <input type="checkbox" id="soundToggle" ${soundOn ? 'checked' : ''} onchange="toggleSoundSetting(this)" style="opacity: 0; width: 0; height: 0;">
                            <span style="position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #ccc; transition: .4s; border-radius: 34px;"></span>
                            <span style="position: absolute; content: ''; height: 26px; width: 26px; left: 4px; bottom: 4px; background-color: white; transition: .4s; border-radius: 50%;"></span>
                        </label>
                    </div>
                    
                    <button class="btn" onclick="showTutorial(); closeAllModals();" style="width: 100%; margin-top: 10px;">
                        <i class="fas fa-question-circle btn-icon"></i>
                        How to Play
                    </button>
                </div>
            `;
            showCustomModal(html);
        }
        
        function toggleSoundSetting(checkbox) {
            soundOn = checkbox.checked;
            const slider = checkbox.nextElementSibling;
            const knob = slider.nextElementSibling;
            if (soundOn) {
                slider.style.backgroundColor = '#2ecc71';
                knob.style.transform = 'translateX(26px)';
            } else {
                slider.style.backgroundColor = '#ccc';
                knob.style.transform = 'translateX(0)';
            }
            
            // Save to localStorage
            localStorage.setItem('fluffyBirdSound', soundOn);
        }
        
        function showTutorial() {
            let html = `
                <h2><i class="fas fa-question-circle"></i> HOW TO PLAY</h2>
                <div style="text-align: left; padding: 0 20px;">
                    <div style="margin-bottom: 15px; display: flex; align-items: center; gap: 10px;">
                        <div style="background: #4facfe; color: white; width: 30px; height: 30px; border-radius: 50%; display: flex; align-items: center; justify-content: center;">1</div>
                        <span style="color: #543847; font-weight: bold;">Tap or press SPACE to make the bird fly</span>
                    </div>
                    <div style="margin-bottom: 15px; display: flex; align-items: center; gap: 10px;">
                        <div style="background: #4facfe; color: white; width: 30px; height: 30px; border-radius: 50%; display: flex; align-items: center; justify-content: center;">2</div>
                        <span style="color: #543847; font-weight: bold;">Avoid pipes and obstacles</span>
                    </div>
                    <div style="margin-bottom: 15px; display: flex; align-items: center; gap: 10px;">
                        <div style="background: #4facfe; color: white; width: 30px; height: 30px; border-radius: 50%; display: flex; align-items: center; justify-content: center;">3</div>
                        <span style="color: #543847; font-weight: bold;">Each pipe passed = 1 point</span>
                    </div>
                    <div style="margin-bottom: 15px; display: flex; align-items: center; gap: 10px;">
                        <div style="background: #4facfe; color: white; width: 30px; height: 30px; border-radius: 50%; display: flex; align-items: center; justify-content: center;">4</div>
                        <span style="color: #543847; font-weight: bold;">Beat your high score and climb the leaderboard!</span>
                    </div>
                    
                    <div style="margin-top: 20px; padding: 15px; background: rgba(255, 140, 0, 0.1); border-radius: 10px;">
                        <p style="color: #543847; margin: 0; font-weight: bold;">
                            <i class="fas fa-lightbulb" style="color: #ffd700;"></i> Tip: Tap rhythmically to maintain height
                        </p>
                    </div>
                </div>
            `;
            showCustomModal(html);
        }
        
        function showCustomModal(content, className = '') {
            const modal = document.createElement('div');
            modal.className = 'modal-overlay' + (className ? ' ' + className : '');
            modal.style.display = 'flex';
            modal.innerHTML = `
                <div class="modal-content">
                    <span class="close-modal" onclick="this.closest('.modal-overlay').remove()">&times;</span>
                    ${content}
                </div>
            `;
            document.body.appendChild(modal);
            modal.onclick = (e) => { if(e.target === modal) modal.remove(); };
        }
        
        function updateCustomModal(content) {
            const modal = document.querySelector('.modal-overlay:last-child');
            if (modal) {
                const modalContent = modal.querySelector('.modal-content');
                modalContent.innerHTML = `
                    <span class="close-modal" onclick="this.closest('.modal-overlay').remove()">&times;</span>
                    ${content}
                `;
            }
        }
        
        function closeAllModals() {
            document.querySelectorAll('.modal-overlay').forEach(modal => {
                modal.remove();
            });
        }
        
        function startGame() {
            window.location.href = 'game.php';
        }
        
        // Helper function to escape HTML
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        // Initialize
        window.addEventListener('DOMContentLoaded', () => {
            createParticles();
            
            // Load sound setting
            const savedSound = localStorage.getItem('fluffyBirdSound');
            if (savedSound !== null) {
                soundOn = savedSound === 'true';
            }
            
            <?php if(!$logged_in): ?>
            // Auto-show login modal if not logged in
            setTimeout(() => {
                openModal('loginModal');
            }, 1000);
            <?php endif; ?>
        });

        function createParticles() {
            const particlesContainer = document.getElementById('particles');
            const particleCount = 30;
            
            for (let i = 0; i < particleCount; i++) {
                const particle = document.createElement('div');
                particle.classList.add('particle');
                
                particle.style.left = `${Math.random() * 100}%`;
                
                const size = Math.random() * 4 + 1;
                particle.style.width = `${size}px`;
                particle.style.height = `${size}px`;
                particle.style.opacity = Math.random() * 0.5 + 0.3;
                
                const duration = Math.random() * 10 + 10;
                const delay = Math.random() * 5;
                particle.style.animationDuration = `${duration}s`;
                particle.style.animationDelay = `${delay}s`;
                
                particlesContainer.appendChild(particle);
            }
        }
        
        // Add button hover effects
        document.querySelectorAll('.btn, .header-btn').forEach(btn => {
            btn.addEventListener('mouseenter', function() {
                if (this.classList.contains('header-btn')) {
                    this.style.transform = 'scale(1.1)';
                } else {
                    this.style.transform = 'translateY(-3px)';
                }
            });
            
            btn.addEventListener('mouseleave', function() {
                this.style.transform = '';
            });
        });
    </script>
</body>
</html>