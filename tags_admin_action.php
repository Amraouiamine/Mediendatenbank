<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/util.php';

$isAdmin = (($_SESSION['role'] ?? '') === 'admin');
if (!$isAdmin) {
    http_response_code(403);
    exit('Nur Admins.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Ungültige Methode.');
}

$token = $_POST['csrf'] ?? '';
csrf_check($token);

$action = $_POST['action'] ?? '';
$pdo = DB::conn();

try {
    if ($action === 'create') {
        $name = trim((string)($_POST['name'] ?? ''));
        if ($name === '') {
            throw new RuntimeException('Tag-Name darf nicht leer sein.');
        }

        $check = $pdo->prepare('SELECT id FROM tags WHERE name = ?');
        $check->execute([$name]);
        if ($check->fetch()) {
            throw new RuntimeException('Dieser Tag existiert bereits.');
        }

        $stmt = $pdo->prepare('INSERT INTO tags (name) VALUES (?)');
        $stmt->execute([$name]);

    } elseif ($action === 'update') {

        $id = (int)($_POST['id'] ?? 0);
        $name = trim((string)($_POST['name'] ?? ''));

        if ($id <= 0 || $name === '') {
            throw new RuntimeException('Ungültige Eingaben für Update.');
        }

        $stmt = $pdo->prepare('UPDATE tags SET name = ? WHERE id = ?');
        $stmt->execute([$name, $id]);

    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            throw new RuntimeException('Ungültige Tag-ID für Löschung.');
        }
        
        $delLinks = $pdo->prepare('DELETE FROM media_tags WHERE tag_id = ?');
        $delLinks->execute([$id]);

        $delTag = $pdo->prepare('DELETE FROM tags WHERE id = ?');
        $delTag->execute([$id]);

    } else {
        throw new RuntimeException('Unbekannte Aktion.');
    }

    header('Location: tags_admin.php');
    exit;

} catch (Throwable $e) {
    http_response_code(400);
    echo 'Fehler: ' . e($e->getMessage()) . '<br><br>';
    echo '<a href="tags_admin.php">Zurück zur Tag-Verwaltung</a>';
}
