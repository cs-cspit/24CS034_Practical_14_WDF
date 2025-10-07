<?php
// index.php - Backend API for Admin Dashboard
// Place this file in your XAMPP htdocs folder: c:/xampp/htdocs/Practical 14/index.php
// Requirements: PHP (with mysqli), MySQL (use phpMyAdmin or mysql CLI)

// -------------------------------
// Configuration
// -------------------------------
// Update these variables if your MySQL root password or host differs
$DB_HOST = '127.0.0.1';
$DB_USER = 'root';
$DB_PASS = ''; // set your MySQL root password if any
$DB_NAME = 'practical14_db';

// -------------------------------
// SQL schema & seed (run in phpMyAdmin or mysql CLI)
/*
CREATE DATABASE practical14_db CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE practical14_db;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(100) NOT NULL UNIQUE,
  email VARCHAR(255) NOT NULL UNIQUE,
  role ENUM('admin','user') NOT NULL DEFAULT 'user',
  status TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Seed: one admin and a few users
INSERT INTO users (username, email, role, status) VALUES
('admin','admin@example.com','admin',1),
('alice','alice@example.com','user',1),
('bob','bob@example.com','user',0),
('carol','carol@example.com','user',1);

-- Optional: create a simple auth table for credentials (this example uses username-only login for demo)
*/

// -------------------------------
// Simple router: Accept HTTP POST/GET with 'action' parameter
// Actions: login, logout, list, delete, update, toggle_status
// All responses are JSON (application/json)
// -------------------------------

session_start();
header('Content-Type: application/json; charset=utf-8');

// Create DB connection
$mysqli = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($mysqli->connect_errno) {
    http_response_code(500);
    echo json_encode(['success'=>false,'error'=>'DB connection failed: '.$mysqli->connect_error]);
    exit;
}

// Helper: require admin session
function require_admin() {
    if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(['success'=>false,'error'=>'Forbidden: admin only']);
        exit;
    }
}

// Helper: read JSON body
function get_json_body() {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

$action = $_REQUEST['action'] ?? '';

switch($action) {
    case 'login':
        // For demo purposes: login by username only. In real apps use password and hashing.
        $data = get_json_body();
        $username = $data['username'] ?? '';
        if (!$username) {
            echo json_encode(['success'=>false,'error'=>'username required']);
            break;
        }
        $stmt = $mysqli->prepare('SELECT id, username, email, role, status FROM users WHERE username = ? LIMIT 1');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($row = $res->fetch_assoc()) {
            // simple inactive check
            if ((int)$row['status'] === 0) {
                echo json_encode(['success'=>false,'error'=>'Account inactive']);
                break;
            }
            // set session
            $_SESSION['user'] = [
                'id' => (int)$row['id'],
                'username' => $row['username'],
                'email' => $row['email'],
                'role' => $row['role']
            ];
            echo json_encode(['success'=>true,'user'=>$_SESSION['user']]);
        } else {
            echo json_encode(['success'=>false,'error'=>'User not found']);
        }
        break;

    case 'logout':
        session_unset();
        session_destroy();
        echo json_encode(['success'=>true]);
        break;

    case 'list':
        require_admin();
        // return all users
        $res = $mysqli->query('SELECT id, username, email, role, status, created_at FROM users ORDER BY id ASC');
        $rows = [];
        while ($r = $res->fetch_assoc()) {
            $r['id'] = (int)$r['id'];
            $r['status'] = (int)$r['status'];
            $rows[] = $r;
        }
        echo json_encode(['success'=>true,'users'=>$rows]);
        break;

    case 'delete':
        require_admin();
        $data = get_json_body();
        $id = isset($data['id']) ? (int)$data['id'] : 0;
        if ($id <= 0) { echo json_encode(['success'=>false,'error'=>'invalid id']); break; }
        $stmt = $mysqli->prepare('DELETE FROM users WHERE id = ?');
        $stmt->bind_param('i', $id);
        if ($stmt->execute()) {
            echo json_encode(['success'=>true]);
        } else {
            echo json_encode(['success'=>false,'error'=>'delete failed']);
        }
        break;

    case 'update':
        require_admin();
        $data = get_json_body();
        $id = isset($data['id']) ? (int)$data['id'] : 0;
        $email = $data['email'] ?? '';
        $role = $data['role'] ?? 'user';
        if ($id <= 0 || !$email) { echo json_encode(['success'=>false,'error'=>'invalid input']); break; }
        $stmt = $mysqli->prepare('UPDATE users SET email = ?, role = ? WHERE id = ?');
        $stmt->bind_param('ssi', $email, $role, $id);
        if ($stmt->execute()) {
            echo json_encode(['success'=>true]);
        } else {
            echo json_encode(['success'=>false,'error'=>'update failed']);
        }
        break;

    case 'toggle_status':
        require_admin();
        $data = get_json_body();
        $id = isset($data['id']) ? (int)$data['id'] : 0;
        if ($id <= 0) { echo json_encode(['success'=>false,'error'=>'invalid id']); break; }
        // flip status
        $stmt = $mysqli->prepare('UPDATE users SET status = 1 - status WHERE id = ?');
        $stmt->bind_param('i', $id);
        if ($stmt->execute()) {
            echo json_encode(['success'=>true]);
        } else {
            echo json_encode(['success'=>false,'error'=>'toggle failed']);
        }
        break;

    case 'me':
        if (isset($_SESSION['user'])) {
            echo json_encode(['success'=>true,'user'=>$_SESSION['user']]);
        } else {
            echo json_encode(['success'=>false,'error'=>'not logged in']);
        }
        break;

    default:
        // serve a tiny HTML message for browser GET without action
        if ($_SERVER['REQUEST_METHOD'] === 'GET' && !isset($_GET['action'])) {
            header('Content-Type: text/html; charset=utf-8');
            echo '<!doctype html><meta charset="utf-8"><title>Practical 14 API</title><p>Use the frontend `index.html` to interact with this API.</p>';
            break;
        }
        http_response_code(400);
        echo json_encode(['success'=>false,'error'=>'unknown action']);
}

$mysqli->close();

?>
