<?php
require "config.php";

$action = $_GET['action'] ?? '';

/* SIGNUP */
if ($action === "signup") {
    $username = trim($_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);

    $stmt = $conn->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
    
    if ($stmt->execute([$username, $password])) {
        $user_id = $conn->insert_id;

        // Initialize user_stats
        $conn->query("INSERT INTO user_stats (user_id) VALUES ($user_id)");
        
        // Initialize user_settings
        $conn->query("INSERT INTO user_settings (user_id) VALUES ($user_id)");

        $_SESSION['user_id'] = $user_id;
        $_SESSION['username'] = $username;

        echo json_encode(["success"=>true]);
    } else {
        echo json_encode(["success"=>false, "message"=>"Username already exists"]);
    }
    exit;
}

/* LOGIN */
if ($action === "login") {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE username=?");
    $stmt->execute([$username]);
    $user = $stmt->get_result()->fetch_assoc();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        echo json_encode(["success"=>true]);
    } else {
        echo json_encode(["success"=>false, "message"=>"Invalid login"]);
    }
    exit;
}

/* LOGOUT */
if ($action === "logout") {
    session_destroy();
    echo json_encode(["success"=>true]);
}
