<?php
session_start();
require_once __DIR__ . '/../src/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    try {
        $pdo = DB::conn();
        $stmt = $pdo->prepare('SELECT id, password_hash, role FROM users WHERE username = ?');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            exit('Falscher Benutzername oder Passwort.');
        }

        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['username'] = $username;
        $_SESSION['role'] = $user['role'];

        echo 'Login erfolgreich! <a href="index.php">Weiter zur Startseite</a>';
    } catch (Throwable $e) {
        echo ' Fehler: ' . htmlspecialchars($e->getMessage());
    }
} else {
    echo 'Ungültige Anfrage.';
}

