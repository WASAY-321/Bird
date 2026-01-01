<?php 
// Don't start session here since config.php does it
require_once 'config.php';

// Score save logic - Direct in same file
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_game_score'])) {
    $score = intval($_POST['score'] ?? 0);
    $distance = floatval($_POST['distance'] ?? 0);
    $duration = intval($_POST['duration'] ?? 0);
    
    // Get user info
    $user_id = $_SESSION['user_id'] ?? 1; // Default test user
    $username = $_SESSION['username'] ?? 'Guest';
    
    // Use the existing connection from config.php
    if ($conn) {
        // Create game_scores table if not exists
        $createGameScoresTable = "CREATE TABLE IF NOT EXISTS game_scores (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            username VARCHAR(50),
            score INT NOT NULL,
            distance FLOAT DEFAULT 0,
            duration INT DEFAULT 0,
            played_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";
        
        // Create leaderboard table if not exists
        $createLeaderboardTable = "CREATE TABLE IF NOT EXISTS leaderboard (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            username VARCHAR(50) NOT NULL,
            score INT NOT NULL,
            played_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";
        
        // Create both tables
        if (mysqli_query($conn, $createGameScoresTable) && mysqli_query($conn, $createLeaderboardTable)) {
            // Insert into game_scores table (detailed stats)
            $insertGameScoreQuery = "INSERT INTO game_scores (user_id, username, score, distance, duration) 
                           VALUES ('$user_id', '$username', '$score', '$distance', '$duration')";
            
            // Check if user exists in leaderboard
            $checkLeaderboardQuery = "SELECT id, score FROM leaderboard WHERE user_id = '$user_id' ORDER BY score DESC LIMIT 1";
            $checkResult = mysqli_query($conn, $checkLeaderboardQuery);
            
            if (mysqli_num_rows($checkResult) > 0) {
                $row = mysqli_fetch_assoc($checkResult);
                $existingScore = $row['score'];
                $leaderboardId = $row['id'];
                
                // Only update if new score is higher
                if ($score > $existingScore) {
                    $updateLeaderboardQuery = "UPDATE leaderboard SET score = '$score', played_at = CURRENT_TIMESTAMP 
                                               WHERE id = '$leaderboardId'";
                    if (mysqli_query($conn, $updateLeaderboardQuery)) {
                        echo "<script>console.log('✅ Leaderboard updated! New high score: $score');</script>";
                    }
                } else {
                    echo "<script>console.log('ℹ️ Score $score not higher than existing high score $existingScore');</script>";
                }
            } else {
                // First time user - insert into leaderboard
                $insertLeaderboardQuery = "INSERT INTO leaderboard (user_id, username, score) 
                                           VALUES ('$user_id', '$username', '$score')";
                if (mysqli_query($conn, $insertLeaderboardQuery)) {
                    echo "<script>console.log('✅ First leaderboard entry created! Score: $score');</script>";
                }
            }
            
            // Always insert into game_scores (history)
            if (mysqli_query($conn, $insertGameScoreQuery)) {
                $last_id = mysqli_insert_id($conn);
                echo "<script>console.log('✅ Game score saved! ID: $last_id, Score: $score');</script>";
            } else {
                echo "<script>console.error('❌ Game score save error: " . mysqli_error($conn) . "');</script>";
            }
            
        } else {
            echo "<script>console.error('❌ Table creation error: " . mysqli_error($conn) . "');</script>";
        }
    } else {
        echo "<script>console.error('❌ Database connection failed');</script>";
    }
    
    // Redirect back after saving
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Fetch high score from leaderboard for display
$userHighScore = 0;
if (isset($_SESSION['user_id'])) {
    $userId = $_SESSION['user_id'];
    $highScoreQuery = "SELECT score FROM leaderboard WHERE user_id = '$userId' ORDER BY score DESC LIMIT 1";
    $result = mysqli_query($conn, $highScoreQuery);
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        $userHighScore = $row['score'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Fluffy Bird - Play</title>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka+One&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            margin: 0;
            padding: 0;
            overflow: hidden;
            background-color: #333;
            font-family: 'Fredoka One', cursive;
            touch-action: none;
            user-select: none;
        }

        #game-container {
            position: relative;
            width: 100vw;
            height: 100vh;
            overflow: hidden;
            background-image: url('assets/background.png');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
        }

        #bg-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 1;
            background: rgba(0, 0, 0, 0.1);
        }

        #bird {
            position: absolute;
            width: 140px; 
            height: 120px; 
            background-image: url('assets/bird.png');
            background-size: contain;
            background-repeat: no-repeat;
            z-index: 10;
            left: 50px;
            top: 0; 
            transform-origin: center;
            transition: opacity 0.1s, filter 0.3s; 
        }

        /* Bird Skins */
        .skin-silver { filter: grayscale(1) brightness(1.5) drop-shadow(0 0 5px #fff); }
        .skin-gold { filter: sepia(1) saturate(5) hue-rotate(-30deg) drop-shadow(0 0 8px #ffd700); }
        .skin-neon { filter: hue-rotate(180deg) saturate(3) drop-shadow(0 0 10px #00ffcc); }
        .skin-demon { filter: hue-rotate(0deg) saturate(5) brightness(0.5) drop-shadow(0 0 10px #ff0000) invert(0.1); }

        #bird.invulnerable {
            opacity: 0.5;
            animation: blink 0.2s infinite;
        }
        
        @keyframes blink {
            0% { opacity: 0.3; }
            50% { opacity: 0.7; }
            100% { opacity: 0.3; }
        }

        .pipe {
            position: absolute;
            width: 80px;
            background: linear-gradient(90deg, 
                #0f3912 0%, 
                #2e8b34 15%, 
                #2e8b34 35%, 
                #85e085 45%, 
                #2e8b34 55%, 
                #2e8b34 85%, 
                #0f3912 100%
            );
            border: 3px solid #0a260c;
            box-shadow: 6px 6px 12px rgba(0,0,0,0.4); 
            z-index: 5;
        }

        .pipe.stage-2, .pipe.stage-2::after {
             background: linear-gradient(90deg, 
                #5a3000 0%, 
                #d35400 15%, 
                #d35400 35%, 
                #e67e22 45%, 
                #d35400 55%, 
                #d35400 85%, 
                #5a3000 100%
            ) !important;
            border-color: #4e2700 !important;
        }

        .pipe.stage-3, .pipe.stage-3::after {
             background: linear-gradient(90deg, 
                #420808 0%, 
                #c0392b 15%, 
                #c0392b 35%, 
                #e74c3c 45%, 
                #c0392b 55%, 
                #c0392b 85%, 
                #420808 100%
            ) !important;
            border-color: #350606 !important;
        }

        .pipe::after {
            content: '';
            position: absolute;
            left: -10%;
            width: 120%;
            height: 35px;
            background: linear-gradient(90deg, 
                #0f3912 0%, 
                #2e8b34 15%, 
                #2e8b34 35%, 
                #85e085 45%, 
                #2e8b34 55%, 
                #2e8b34 85%, 
                #0f3912 100%
            );
            border: 3px solid #0a260c;
            box-shadow: 0 4px 6px rgba(0,0,0,0.4); 
            z-index: 6;
        }

        .pipe.top {
            top: 0;
            border-bottom: none;
            border-radius: 0 0 8px 8px;
        }
        
        .pipe.top::after {
            bottom: 0;
            border-top: none;
            border-radius: 0 0 5px 5px;
        }

        .pipe.bottom {
            bottom: 0;
            border-top: none;
            border-radius: 8px 8px 0 0;
        }
        
        .pipe.bottom::after {
            top: 0;
            border-bottom: none;
            border-radius: 5px 5px 0 0;
        }

        @media (max-width: 600px) {
            #bird {
                width: 100px !important;
                height: 85px !important;
                left: 20px !important;
            }
            
            .pipe {
                width: 60px !important;
            }
            .pipe::after {
                height: 25px !important;
            }
            
            #hpBarContainer {
                width: 160px !important;
                height: 30px !important;
            }
            
            #hpIcon {
                width: 55px !important;
                height: 55px !important;
                margin-right: -15px !important;
            }
            
            #scoreDisplay {
                font-size: 40px !important;
                top: 15px !important;
                right: 15px !important;
            }
        }

        .overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            z-index: 20;
            pointer-events: none;
        }
        
        .overlay.active {
            pointer-events: auto;
        }

        .hidden {
            display: none !important;
        }

        #scoreDisplay {
            position: absolute;
            top: 20px;
            right: 30px; 
            width: auto;
            text-align: right;
            font-size: clamp(40px, 8vw, 60px);
            color: white;
            text-shadow: 4px 4px 0 #000;
            pointer-events: none;
            z-index: 15;
            transition: font-size 0.2s;
        }
        
        #hudContainer {
            position: absolute;
            top: 25px;
            left: 25px;
            display: flex;
            align-items: center;
            z-index: 15;
            transition: transform 0.2s;
        }

        #hpIcon {
            width: 75px;
            height: 75px;
            background: radial-gradient(circle, #ffd700 0%, #ff8c00 100%);
            border: 4px solid #fff;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            box-shadow: 2px 2px 10px rgba(0,0,0,0.4);
            z-index: 16;
            margin-right: -25px;
            position: relative;
        }

        #hpIcon i {
            font-size: 40px;
            color: #fff;
            filter: drop-shadow(0 2px 2px rgba(0,0,0,0.3));
        }

        #hpBarContainer {
            position: relative; 
            width: 230px;
            height: 38px;
            background: #333;
            border: 4px solid #fff;
            border-radius: 0 25px 25px 0;
            overflow: hidden;
            box-shadow: 4px 4px 0 rgba(0,0,0,0.3);
            display: flex;
            align-items: center;
            padding-left: 20px; 
        }

        .shake {
            animation: shakeAnim 0.5s cubic-bezier(.36,.07,.19,.97) both;
        }

        @keyframes shakeAnim {
            10%, 90% { transform: translate3d(-4px, 0, 0); }
            20%, 80% { transform: translate3d(8px, 0, 0); }
            30%, 50%, 70% { transform: translate3d(-8px, 0, 0); }
            40%, 60% { transform: translate3d(8px, 0, 0); }
        }

        #hpBar {
            width: 100%;
            height: 100%;
            background: linear-gradient(180deg, #2ecc71 0%, #27ae60 100%);
            transition: width 0.3s cubic-bezier(0.18, 0.89, 0.32, 1.28);
            box-shadow: inset 0 2px 5px rgba(255,255,255,0.4);
            position: relative;
        }
        
        #hpBar::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 50%;
            background: rgba(255,255,255,0.2);
            pointer-events: none;
        }

        @media (max-width: 480px) {
            #scoreDisplay {
                top: 15px;
                right: 15px;
            }
            #hudContainer {
                top: 15px;
                left: 15px;
                transform: scale(0.85);
                transform-origin: top left;
            }
        }

        #startScreen { 
            background: rgba(0,0,0,0.4); 
            cursor: pointer;
        }
        #gameOverScreen { background: rgba(0,0,0,0.7); }

        .title {
            font-size: clamp(40px, 10vw, 60px);
            color: #ffd700;
            text-shadow: 4px 4px 0 #000;
            margin-bottom: 20px;
            animation: float 2s infinite ease-in-out;
            text-align: center;
            padding: 0 10px;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-15px); }
        }

        .panel {
            background: #ded895;
            border: 4px solid #543847;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 10px 0 rgba(0,0,0,0.3);
            margin-bottom: 20px;
            width: 90%;
            max-width: 300px;
        }

        .score-label { color: #e5893d; font-size: 24px; margin-bottom: 5px; }
        .score-value { color: #fff; font-size: 40px; text-shadow: 2px 2px 0 #000; }

        .btn {
            background: linear-gradient(180deg, #ffd700 0%, #ff8c00 100%);
            border: 4px solid #fff;
            border-radius: 30px;
            padding: 15px 40px;
            color: #fff;
            font-family: 'Fredoka One', cursive;
            font-size: 24px;
            text-transform: uppercase;
            cursor: pointer;
            box-shadow: 0 6px 0 #cc5500;
            transition: transform 0.1s;
            margin: 10px;
            -webkit-tap-highlight-color: transparent;
        }
        .btn:active { transform: translateY(6px); box-shadow: 0 0 0 #cc5500; }
        .btn-green { background: linear-gradient(180deg, #a4e062 0%, #6ab029 100%); box-shadow: 0 6px 0 #417514; }
        .btn-green:active { box-shadow: 0 0 0 #417514; }
        .btn-red { background: linear-gradient(180deg, #ff6b6b 0%, #c0392b 100%); box-shadow: 0 6px 0 #8e1818; }
        .btn-red:active { box-shadow: 0 0 0 #8e1818; }

        .particle {
            position: absolute;
            pointer-events: none;
            z-index: 9; 
        }
        .feather {
            width: 8px;
            height: 8px;
            background: #fff;
            border-radius: 50% 0 50% 0;
            box-shadow: 1px 1px 2px rgba(0,0,0,0.2);
        }
        .fire-particle {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: radial-gradient(circle, #ffe600, #ff4800);
            mix-blend-mode: screen;
        }
        .trail-ghost {
            position: absolute;
            background-image: url('assets/bird.png');
            background-size: contain;
            background-repeat: no-repeat;
            z-index: 8;
            opacity: 0.4;
            pointer-events: none;
        }

        @keyframes pulse-low-hp {
            0% { box-shadow: 0 0 0 0 rgba(231, 76, 60, 0.7); transform: scale(1); }
            70% { box-shadow: 0 0 0 10px rgba(231, 76, 60, 0); transform: scale(1.02); }
            100% { box-shadow: 0 0 0 0 rgba(231, 76, 60, 0); transform: scale(1); }
        }
        
        .low-hp-anim {
            animation: pulse-low-hp 1s infinite;
            border-color: #ff6b6b !important;
        }

        @keyframes score-pop {
            0% { transform: scale(1); }
            50% { transform: scale(1.5); }
            100% { transform: scale(1); }
        }
        
        .score-bounce {
            animation: score-pop 0.2s ease-out;
        }

        .powerup {
            position: absolute;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 8;
            box-shadow: 0 0 10px rgba(255,255,255,0.8);
            animation: pulse-powerup 1s infinite alternate;
        }
        .powerup i { color: #fff; font-size: 20px; }
        .powerup.shield { background: #3498db; }
        .powerup.slow { background: #9b59b6; }
        .powerup.fire { background: #e74c3c; }

        @keyframes pulse-powerup {
            0% { transform: scale(1); }
            100% { transform: scale(1.2); }
        }

        .shield-active {
            filter: drop-shadow(0 0 10px #3498db);
        }
        .fire-active {
            filter: drop-shadow(0 0 10px #e74c3c);
        }
        .slow-active .pipe {
           filter: hue-rotate(90deg);
        }

    </style>
</head>
<body class="day">

    <div id="game-container">
        <div id="bg-overlay"></div>
        <div id="bird"></div>
    </div>

    <div id="hudContainer">
        <div id="hpIcon">
            <i class="fas fa-user-circle"></i>
        </div>
        <div id="hudInfo" style="display: flex; flex-direction: column; margin-left: 10px; color: white; text-shadow: 2px 2px 0 #000;">
            <span id="profileName" style="font-size: 18px;"><?php echo $_SESSION['username'] ?? 'Guest'; ?></span>
            <div id="hpBarContainer" style="margin-top: 5px;">
                <div id="hpBar"></div>
            </div>
        </div>
    </div>
    
    <div id="scoreDisplay">0</div>

    <!-- Start Screen - REMOVED START BUTTON -->
    <div id="startScreen" class="overlay active">
        <div class="title">Fluffy Bird</div>
        <div style="color: white; font-size: 24px; margin-bottom: 30px; text-shadow: 2px 2px 0 #000;">Tap or Space to Start!</div>
        <div style="color: #ffd700; font-size: 20px; margin-bottom: 20px; text-shadow: 2px 2px 0 #000;">Tap to Jump • Avoid Pipes</div>
        <button class="btn btn-red" onclick="location.href='index.php'">Exit to Menu</button>
    </div>

    <!-- Game Over Screen -->
    <div id="gameOverScreen" class="overlay hidden">
        <div class="title" style="color: #ff6b6b;">Game Over</div>
        <div class="panel">
            <div class="profile-info" style="display: flex; justify-content: space-between; margin-bottom: 15px;">
                <span class="profile-name" id="profileName"><?php echo $_SESSION['username'] ?? 'Guest'; ?></span>
                <span class="high-score" id="highScoreDisplay" style="color: #ffd700; font-size: 16px;">
                    High Score: <?php echo $userHighScore; ?>
                </span>
            </div>
            <div class="score-label">Score</div>
            <div class="score-value" id="currentScore">0</div>
            <div class="score-label" style="margin-top: 15px;">Best</div>
            <div class="score-value" id="bestScore">0</div>
        </div>
        <div>
            <button class="btn btn-green" id="restartBtn">Play Again</button>
            <button class="btn btn-red" onclick="location.href='index.php'">Menu</button>
        </div>
    </div>

    <script>
        // DOM Elements
        const container = document.getElementById('game-container');
        const birdEl = document.getElementById('bird');
        const scoreDisplay = document.getElementById('scoreDisplay');
        const startScreen = document.getElementById('startScreen');
        const gameOverScreen = document.getElementById('gameOverScreen');
        const hpBarEl = document.getElementById('hpBar');
        
        // Get PHP high score
        const phpHighScore = <?php echo $userHighScore; ?>;
        
        // Bird State
        let birdVelocity = 0;
        const gravity = 1500; 
        const jumpStrength = -600; 
        
        // Initial Defaults
        let birdWidth = 140;  
        let birdHeight = 120; 
        let birdX = 50;       
        let birdY = (window.innerHeight - birdHeight) / 2; 
        
        let birdRotation = 0;
        let targetRotation = 0;

        // Game State
        let isPlaying = false;
        let isGameOver = false;
        let score = 0;
        let highScore = Math.max(parseInt(localStorage.getItem('fluffyBirdHighScore')) || 0, phpHighScore);
        let hp = 100;
        let isInvulnerable = false;
        
        // Stats trackers
        let distanceTraveled = 0;
        let gameStartTime = 0;
        let gameDuration = 0;
        let invulnerableTime = 0;
        let lastTime = 0;
        let isFireActive = false;
        
        // Power-ups State
        let hasShield = false;
        let gameSpeedScale = 1.0;
        let powerUps = [];

        // Pipes
        let pipes = [];
        let pipeWidth = 80;
        let basePipeGap = 250;
        const pipeInterval = 1300;
        let timeSinceLastPipe = 0;
        
        // Start Screen Floating Animation State
        let startFloatAngle = 0;

        // Auto-Adjust Dimensions on Resize
        function resizeGame() {
            const width = window.innerWidth;
            const height = window.innerHeight;
            
            if (width <= 600) {
                birdWidth = 100;
                birdHeight = 85;
                birdX = 20;
                pipeWidth = 60;
                basePipeGap = Math.max(180, height * 0.3);
            } else {
                birdWidth = 140;
                birdHeight = 120;
                birdX = 50;
                pipeWidth = 80;
                basePipeGap = Math.max(220, Math.min(300, height * 0.35));
            }
            
            if (birdY > height - birdHeight) {
                birdY = height - birdHeight;
            }
        }

        window.addEventListener('resize', resizeGame);
        resizeGame();

        // ✅ FUNCTION TO SAVE SCORE USING PHP
        function saveScoreToDatabase(finalScore, finalDistance, finalDuration) {
            console.log('📊 Saving score via PHP:', finalScore, finalDistance, finalDuration);
            
            // Create hidden form
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = ''; // Submit to same page
            form.style.display = 'none';
            
            // Add hidden inputs
            const scoreInput = document.createElement('input');
            scoreInput.type = 'hidden';
            scoreInput.name = 'score';
            scoreInput.value = finalScore;
            
            const distanceInput = document.createElement('input');
            distanceInput.type = 'hidden';
            distanceInput.name = 'distance';
            distanceInput.value = finalDistance;
            
            const durationInput = document.createElement('input');
            durationInput.type = 'hidden';
            durationInput.name = 'duration';
            durationInput.value = finalDuration;
            
            const saveFlag = document.createElement('input');
            saveFlag.type = 'hidden';
            saveFlag.name = 'save_game_score';
            saveFlag.value = '1';
            
            form.appendChild(scoreInput);
            form.appendChild(distanceInput);
            form.appendChild(durationInput);
            form.appendChild(saveFlag);
            
            document.body.appendChild(form);
            form.submit();
        }

        // Game Loop
        function gameLoop(timestamp) {
            const dt = (timestamp - lastTime) / 1000;
            const safeDt = Math.min(dt, 0.1);
            lastTime = timestamp;

            if (isPlaying) {
                update(safeDt);
            } else if (!isGameOver && startScreen.classList.contains('active')) {
                startFloatAngle += safeDt * 5;
                birdY = (container.clientHeight - birdHeight) / 2 + Math.sin(startFloatAngle) * 10;
                birdRotation = 0;
            }

            render();
            requestAnimationFrame(gameLoop);
        }

        function update(dt) {
            if (isInvulnerable) {
                invulnerableTime -= dt;
                if (invulnerableTime <= 0) {
                    isInvulnerable = false;
                    birdEl.classList.remove('invulnerable');
                }
            }

            if (score >= 100) {
                updateBirdSkin();
            } else {
                birdEl.classList.remove('skin-silver', 'skin-gold', 'skin-neon', 'skin-demon');
            }
        
            birdVelocity += gravity * dt;
            birdY += birdVelocity * dt;
            
            if (birdVelocity < 0) {
                targetRotation = -0.5;
                birdRotation += (targetRotation - birdRotation) * 10 * dt;
            } else {
                targetRotation = Math.PI / 2;
                if (birdRotation < targetRotation) {
                    birdRotation += (targetRotation - birdRotation) * 2 * dt;
                }
            }
            
            const floorLimit = container.clientHeight - birdHeight;
            if (birdY >= floorLimit) {
                birdY = floorLimit;
                if (birdVelocity > 0) takeDamage();
                birdVelocity = 0; 
                birdRotation = 0;
            }
            
            if (birdY < 0) {
                birdY = 0;
                birdVelocity = 0;
            }

            timeSinceLastPipe += dt * 1000;
            if (timeSinceLastPipe > pipeInterval) {
                spawnPipe();
                timeSinceLastPipe = 0;
            }

            const baseSpeed = (score >= 100) ? 400 : 300;
            const currentSpeed = baseSpeed * gameSpeedScale;

            const toRemove = [];
            const powerUpsToRemove = [];

            if (isPlaying) {
                distanceTraveled += currentSpeed * dt / 100;
            }

            powerUps.forEach(p => {
                p.x -= currentSpeed * dt;
                p.el.style.left = `${p.x}px`;
                
                if (p.x < -100) powerUpsToRemove.push(p);
                
                const birdLeft = birdX;
                const birdRight = birdX + birdWidth;
                const birdTop = birdY;
                const birdBottom = birdY + birdHeight;
                
                if (
                    birdRight > p.x && 
                    birdLeft < p.x + 40 &&
                    birdBottom > p.y &&
                    birdTop < p.y + 40
                ) {
                    activatePowerUp(p.type);
                    powerUpsToRemove.push(p);
                    p.el.remove();
                    SoundManager.playScore();
                }
            });
            
            pipes.forEach(pipe => {
                pipe.x -= currentSpeed * dt;

                if (pipe.x + pipeWidth < -100) {
                    toRemove.push(pipe);
                }

                const hitXPadding = 25; 
                const hitYPadding = 20; 
                
                const birdLeft = birdX + hitXPadding;
                const birdRight = birdX + birdWidth - hitXPadding;
                const birdTop = birdY + hitYPadding;
                const birdBottom = birdY + birdHeight - hitYPadding;
                
                if (
                    birdRight > pipe.x && 
                    birdLeft < pipe.x + pipeWidth
                ) {
                    if (
                        birdTop < pipe.topHeight ||
                        birdBottom > pipe.topHeight + pipe.gapSize
                    ) {
                         if (isFireActive) {
                             pipe.topEl.style.opacity = '0';
                             pipe.bottomEl.style.opacity = '0';
                             ParticleSystem.spawnFire(pipe.x, pipe.topHeight);
                             ParticleSystem.spawnFire(pipe.x, pipe.topHeight + pipe.gapSize + 50);
                             SoundManager.playHit();
                         } else {
                             takeDamage();
                         }
                    }
                }
                
                if (!pipe.passed && pipe.x + pipeWidth < birdLeft) {
                    score++;
                    scoreDisplay.innerText = score;
                    pipe.passed = true;
                    SoundManager.playScore();
                    
                    scoreDisplay.classList.remove('score-bounce');
                    void scoreDisplay.offsetWidth;
                    scoreDisplay.classList.add('score-bounce');
                }
            });

            ParticleSystem.update(dt);
            
            if (isFireActive) {
                ParticleSystem.spawnFire(birdX + 20, birdY + birdHeight/2);
            }
            
            if (Math.abs(birdVelocity) > 300) {
                 ParticleSystem.spawnTrail(birdX, birdY, birdWidth, birdHeight, birdRotation);
            }

            toRemove.forEach(p => {
                p.topEl.remove();
                p.bottomEl.remove();
                pipes = pipes.filter(item => item !== p);
            });
            
            powerUpsToRemove.forEach(p => {
                if(p.el.parentNode) p.el.remove();
                powerUps = powerUps.filter(item => item !== p);
            });
        }
        
        function takeDamage() {
            if (isInvulnerable || isGameOver) return;
            
            if (hasShield) {
                hasShield = false;
                birdEl.classList.remove('shield-active');
                SoundManager.playJump();
                
                const shieldBreak = document.createElement('div');
                shieldBreak.style.position = 'absolute';
                shieldBreak.style.left = birdX + 'px';
                shieldBreak.style.top = birdY + 'px';
                shieldBreak.style.width = '100px';
                shieldBreak.style.height = '100px';
                shieldBreak.style.background = 'radial-gradient(circle, rgba(52, 152, 219, 0) 0%, rgba(52, 152, 219, 0.8) 100%)';
                shieldBreak.style.borderRadius = '50%';
                shieldBreak.style.transform = 'scale(1)';
                shieldBreak.style.transition = 'transform 0.2s, opacity 0.2s';
                container.appendChild(shieldBreak);
                
                setTimeout(() => {
                    shieldBreak.style.transform = 'scale(2)';
                    shieldBreak.style.opacity = '0';
                    setTimeout(() => shieldBreak.remove(), 200);
                }, 10);
                
                isInvulnerable = true;
                invulnerableTime = 1;
                return;
            }
            
            SoundManager.playHit();
            hp -= 25;
            if (hp < 0) hp = 0;
            updateHPDisplay();
            
            container.classList.add('shake');
            setTimeout(() => container.classList.remove('shake'), 500);
            
            if (hp <= 0) {
                gameOver();
            } else {
                isInvulnerable = true;
                invulnerableTime = 2; 
                birdEl.classList.add('invulnerable');
                
                const flash = document.createElement('div');
                flash.style.position = 'absolute';
                flash.style.top = '0';
                flash.style.left = '0';
                flash.style.width = '100%';
                flash.style.height = '100%';
                flash.style.background = 'rgba(255,0,0,0.3)';
                flash.style.zIndex = '30';
                flash.style.pointerEvents = 'none';
                document.body.appendChild(flash);
                setTimeout(() => flash.remove(), 100);
            }
        }
        
        function updateHPDisplay() {
            hpBarEl.style.width = `${hp}%`;
            
            if (hp > 50) {
                hpBarEl.style.background = 'linear-gradient(90deg, #2ecc71, #27ae60)';
                document.getElementById('hpBarContainer').classList.remove('low-hp-anim');
            } else if (hp > 25) {
                hpBarEl.style.background = 'linear-gradient(90deg, #f1c40f, #f39c12)';
                document.getElementById('hpBarContainer').classList.remove('low-hp-anim');
            } else {
                hpBarEl.style.background = 'linear-gradient(90deg, #e74c3c, #c0392b)';
                document.getElementById('hpBarContainer').classList.add('low-hp-anim');
            }
        }
        
        function render() {
            birdEl.style.transform = `translateY(${birdY}px) rotate(${birdRotation}rad)`;
            
            pipes.forEach(pipe => {
                pipe.topEl.style.left = `${pipe.x}px`;
                pipe.bottomEl.style.left = `${pipe.x}px`;
            });
        }

        function spawnPipe() {
            let pipeFnClass = '';
            
            if (score >= 100) {
                pipeFnClass = 'stage-3';
            } else if (score >= 50) {
                pipeFnClass = 'stage-2';
            } 
            
            const currentGap = basePipeGap;

            const minTop = 50;
            const maxTop = container.clientHeight - currentGap - 50;
            const topHeight = Math.random() * (maxTop - minTop) + minTop;
            
            const startX = container.clientWidth;
            
            const topDiv = document.createElement('div');
            topDiv.className = `pipe top ${pipeFnClass}`;
            topDiv.style.height = `${topHeight}px`;
            topDiv.style.left = `${startX}px`;
            
            const bottomDiv = document.createElement('div');
            bottomDiv.className = `pipe bottom ${pipeFnClass}`;
            bottomDiv.style.height = `${container.clientHeight - topHeight - currentGap}px`;
            bottomDiv.style.left = `${startX}px`;
            
            container.appendChild(topDiv);
            container.appendChild(bottomDiv);
            
            pipes.push({
                x: startX,
                topHeight: topHeight,
                gapSize: currentGap,
                topEl: topDiv,
                bottomEl: bottomDiv,
                passed: false
            });
            
            if (score >= 100 && Math.random() < 0.3) { 
                const types = ['shield', 'slow', 'fire'];
                const type = types[Math.floor(Math.random() * types.length)];
                
                const puY = topHeight + currentGap / 2 - 20;
                const puEl = document.createElement('div');
                puEl.className = `powerup ${type}`;
                
                let iconClass = 'fa-shield-alt';
                if (type === 'slow') iconClass = 'fa-clock';
                if (type === 'fire') iconClass = 'fa-fire';
                
                puEl.innerHTML = `<i class="fas ${iconClass}"></i>`;
                puEl.style.left = `${startX + 40}px`;
                puEl.style.top = `${puY}px`;
                
                container.appendChild(puEl);
                
                powerUps.push({
                    el: puEl,
                    x: startX + 40,
                    y: puY,
                    type: type
                });
            }
        }
        
        function activatePowerUp(type) {
            if (type === 'shield') {
                hasShield = true;
                birdEl.classList.add('shield-active');
            } else if (type === 'slow') {
                gameSpeedScale = 0.5;
                container.classList.add('slow-active');
                setTimeout(() => {
                    gameSpeedScale = 1.0;
                    container.classList.remove('slow-active');
                }, 3000);
            } else if (type === 'fire') {
                isFireActive = true;
                birdEl.classList.add('fire-active');
                setTimeout(() => {
                    isFireActive = false;
                    birdEl.classList.remove('fire-active');
                }, 5000);
            }
        }

        function jump() {
            // If game hasn't started yet, start it on first tap
            if (!isPlaying && !isGameOver && startScreen.classList.contains('active')) {
                startGame();
            }
            
            if (isPlaying) {
                birdVelocity = jumpStrength;
                SoundManager.playJump();
                ParticleSystem.spawnFeathers(birdX + birdWidth/2, birdY + birdHeight/2);
            }
        }

        function startGame() {
            startScreen.classList.add('hidden');
            startScreen.classList.remove('active');
            gameOverScreen.classList.add('hidden');
            gameOverScreen.classList.remove('active');
            scoreDisplay.classList.remove('hidden');
            
            birdY = (container.clientHeight - birdHeight) / 2;
            birdVelocity = 0;
            birdRotation = 0;
            score = 0;
            hp = 100;
            isInvulnerable = false;
            distanceTraveled = 0;
            gameStartTime = Date.now();
            
            hasShield = false;
            isFireActive = false;
            gameSpeedScale = 1.0;
            birdEl.classList.remove('invulnerable', 'shield-active', 'fire-active');
            container.classList.remove('slow-active');
            
            powerUps.forEach(p => p.el.remove());
            powerUps = [];

            birdEl.classList.remove('invulnerable');
            scoreDisplay.innerText = 0;
            updateHPDisplay();
            timeSinceLastPipe = 0;
            
            pipes.forEach(p => {
                p.topEl.remove();
                p.bottomEl.remove();
            });
            pipes = [];
            
            isPlaying = true;
            isGameOver = false;
        }

        function gameOver() {
            if (isGameOver) return;
            isGameOver = true;
            isPlaying = false;
            SoundManager.playGameOver();
            
            // Calculate game duration
            gameDuration = Math.floor((Date.now() - gameStartTime) / 1000);
            
            // Update local high score
            if (score > highScore) {
                highScore = score;
                localStorage.setItem('fluffyBirdHighScore', highScore);
            }
            
            // ✅ CALL PHP TO SAVE SCORE
            saveScoreToDatabase(score, Math.floor(distanceTraveled), gameDuration);
            
            document.getElementById('currentScore').innerText = score;
            // Show the best score (max of local storage, php high score, and current score)
            const bestScore = Math.max(highScore, phpHighScore, score);
            document.getElementById('bestScore').innerText = bestScore;
            
            gameOverScreen.classList.remove('hidden');
            gameOverScreen.classList.add('active');
            scoreDisplay.classList.add('hidden');
        }

        // Input Handling - Start game on any tap/click
        document.addEventListener('keydown', (e) => {
            if (e.code === 'Space' || e.code === 'ArrowUp') jump();
        });
        
        // Make entire start screen clickable to start game
        startScreen.addEventListener('click', () => {
            jump();
        });
        
        container.addEventListener('mousedown', (e) => {
             e.preventDefault();
             jump();
        });
        
        container.addEventListener('touchstart', (e) => {
            e.preventDefault();
            jump();
        }, {passive: false});

        // Sound Manager
        const SoundManager = {
            ctx: null,
            init: function() {
                if (!this.ctx) {
                    this.ctx = new (window.AudioContext || window.webkitAudioContext)();
                }
            },
            playJump: function() {
                if (!this.ctx) return;
                const osc = this.ctx.createOscillator();
                const gain = this.ctx.createGain();
                osc.connect(gain);
                gain.connect(this.ctx.destination);
                
                osc.type = 'sine';
                osc.frequency.setValueAtTime(400, this.ctx.currentTime);
                osc.frequency.exponentialRampToValueAtTime(600, this.ctx.currentTime + 0.1);
                
                gain.gain.setValueAtTime(0.3, this.ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.01, this.ctx.currentTime + 0.1);
                
                osc.start();
                osc.stop(this.ctx.currentTime + 0.1);
            },
            playScore: function() {
                if (!this.ctx) return;
                const osc = this.ctx.createOscillator();
                const gain = this.ctx.createGain();
                osc.connect(gain);
                gain.connect(this.ctx.destination);
                
                osc.type = 'sine';
                osc.frequency.setValueAtTime(1200, this.ctx.currentTime);
                osc.frequency.setValueAtTime(1600, this.ctx.currentTime + 0.1);
                
                gain.gain.setValueAtTime(0.3, this.ctx.currentTime);
                gain.gain.linearRampToValueAtTime(0.01, this.ctx.currentTime + 0.3);
                
                osc.start();
                osc.stop(this.ctx.currentTime + 0.3);
            },
            playHit: function() {
                if (!this.ctx) return;
                const osc = this.ctx.createOscillator();
                const gain = this.ctx.createGain();
                osc.connect(gain);
                gain.connect(this.ctx.destination);
                
                osc.type = 'sawtooth';
                osc.frequency.setValueAtTime(100, this.ctx.currentTime);
                osc.frequency.exponentialRampToValueAtTime(30, this.ctx.currentTime + 0.2);
                
                gain.gain.setValueAtTime(0.5, this.ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.01, this.ctx.currentTime + 0.2);
                
                osc.start();
                osc.stop(this.ctx.currentTime + 0.2);
            },
            playGameOver: function() {
                if (!this.ctx) return;
                const osc = this.ctx.createOscillator();
                const gain = this.ctx.createGain();
                osc.connect(gain);
                gain.connect(this.ctx.destination);
                
                osc.type = 'triangle';
                osc.frequency.setValueAtTime(300, this.ctx.currentTime);
                osc.frequency.linearRampToValueAtTime(50, this.ctx.currentTime + 1.5);
                
                gain.gain.setValueAtTime(0.5, this.ctx.currentTime);
                gain.gain.linearRampToValueAtTime(0.01, this.ctx.currentTime + 1.5);
                
                osc.start();
                osc.stop(this.ctx.currentTime + 1.5);
            }
        };

        // Initialize sound on first user interaction
        document.addEventListener('click', function initSound() {
            SoundManager.init();
            document.removeEventListener('click', initSound);
        }, { once: true });
        
        document.getElementById('restartBtn').addEventListener('click', startGame);

        // Particle System
        const ParticleSystem = {
            particles: [],
            lastTrailTime: 0,
            
            spawnFeathers: function(x, y) {
                for (let i = 0; i < 5; i++) {
                    const el = document.createElement('div');
                    el.className = 'particle feather';
                    container.appendChild(el);
                    
                    const angle = Math.random() * Math.PI * 2;
                    const speed = 100 + Math.random() * 100;
                    
                    this.particles.push({
                        el: el,
                        x: x,
                        y: y,
                        vx: Math.cos(angle) * speed,
                        vy: Math.sin(angle) * speed,
                        life: 0.8,
                        type: 'feather'
                    });
                }
            },
            
            spawnFire: function(x, y) {
                 if (Math.random() > 0.3) return; 
                 
                 const el = document.createElement('div');
                 el.className = 'particle fire-particle';
                 container.appendChild(el);
                 
                 this.particles.push({
                     el: el,
                     x: x - 20,
                     y: y + (Math.random() * 40 - 20),
                     vx: -200 - Math.random() * 100,
                     vy: Math.random() * 100 - 50,
                     life: 0.5,
                     type: 'fire'
                 });
            },
            
            spawnTrail: function(x, y, w, h, rot) {
                const now = performance.now();
                if (now - this.lastTrailTime < 50) return;
                this.lastTrailTime = now;
                
                const el = document.createElement('div');
                el.className = 'particle trail-ghost';
                el.style.width = `${w}px`;
                el.style.height = `${h}px`;
                el.style.transform = `rotate(${rot}rad)`;
                el.style.top = `${y}px`;
                el.style.left = `${x}px`;
                
                container.insertBefore(el, birdEl);
                
                this.particles.push({
                    el: el,
                    life: 0.3,
                    type: 'trail'
                });
            },
            
            update: function(dt) {
                for (let i = this.particles.length - 1; i >= 0; i--) {
                    const p = this.particles[i];
                    p.life -= dt;
                    
                    if (p.life <= 0) {
                        p.el.remove();
                        this.particles.splice(i, 1);
                        continue;
                    }
                    
                    if (p.type === 'feather' || p.type === 'fire') {
                        p.x += p.vx * dt;
                        p.y += p.vy * dt;
                        if (p.type === 'feather') p.vy += 500 * dt;
                        
                        p.el.style.left = `${p.x}px`;
                        p.el.style.top = `${p.y}px`;
                        p.el.style.opacity = p.life * 2;
                    } else if (p.type === 'trail') {
                         p.el.style.opacity = p.life / 0.3 * 0.4;
                    }
                }
            }
        };

        function updateBirdSkin() {
            birdEl.classList.remove('skin-silver', 'skin-gold', 'skin-neon', 'skin-demon');
            
            if (highScore >= 500) {
                birdEl.classList.add('skin-demon');
            } else if (highScore >= 200) {
                birdEl.classList.add('skin-neon');
            } else if (highScore >= 100) {
                birdEl.classList.add('skin-gold');
            } else if (highScore >= 50) {
                birdEl.classList.add('skin-silver');
            }
        }

        // Initial Start
        birdY = (container.clientHeight - birdHeight) / 2;
        lastTime = performance.now();
        requestAnimationFrame(gameLoop);
        
        // For testing - create test user if not logged in
        <?php if(!isset($_SESSION['user_id'])): ?>
        console.log('⚠️ No user logged in. Using test user for score saving.');
        <?php endif; ?>
    </script>
</body>
</html>