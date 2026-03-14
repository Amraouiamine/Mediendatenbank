<?php
require_once __DIR__ . '/../src/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        exit('Bitte Benutzername und Passwort eingeben.');
    }

    try {
        $pdo = DB::conn();
        $check = $pdo->prepare('SELECT id FROM users WHERE username = ?');
        $check->execute([$username]);
        if ($check->fetch()) {
            exit('⚠️ Benutzername existiert bereits.');
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);

        
        $stmt = $pdo->prepare('INSERT INTO users (username, password_hash, role) VALUES (?, ?, "user")');
        $stmt->execute([$username, $hash]);

        echo ' Benutzer erfolgreich registriert! <a href="register.php">Zurück</a>';
    } catch (Throwable $e) {
        echo ' Fehler: ' . htmlspecialchars($e->getMessage());
    }
} else {
    echo 'Ungültige Anfrage.';
}
