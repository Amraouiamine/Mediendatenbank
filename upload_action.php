<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/util.php';

$pdo = DB::conn();

$meId = (int)($_SESSION['user_id'] ?? 0);
if (!$meId) {
    echo 'Bitte zuerst einloggen.';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: upload.php');
    exit;
}

$nameBase = trim((string)($_POST['name'] ?? ''));
$type     = trim((string)($_POST['type'] ?? 'Foto'));
$desc     = trim((string)($_POST['description'] ?? ''));
$tagIds   = array_map('intval', $_POST['tags'] ?? []);

$uploadDir = 'uploads/';
$absDir    = __DIR__ . '/' . $uploadDir;
if (!is_dir($absDir)) {
    mkdir($absDir, 0777, true);
}

if (!isset($_FILES['files'])) {
    echo 'Keine Dateien hochgeladen.';
    exit;
}

$stmtMedia = $pdo->prepare('
    INSERT INTO media (name, type, description, file_path, user_id, created_at)
    VALUES (?,?,?,?,?,NOW())
');
$stmtTag = $pdo->prepare('
    INSERT INTO media_tags (media_id, tag_id)
    VALUES (?,?)
');

foreach ($_FILES['files']['name'] as $i => $origName) {
    if ($_FILES['files']['error'][$i] !== UPLOAD_ERR_OK) {
        continue;
    }

    $tmp = $_FILES['files']['tmp_name'][$i];
    if (!is_uploaded_file($tmp)) {
        continue;
    }

    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    if ($ext === '') {
        $ext = 'dat';
    }

    $newFile = uniqid('m_', true) . '.' . $ext;
    $relPath = $uploadDir . $newFile;
    $absPath = $absDir . $newFile;

    if (!move_uploaded_file($tmp, $absPath)) {
        continue;
    }

    $name = $nameBase !== '' ? $nameBase : $origName;

    $stmtMedia->execute([
        $name,
        $type !== '' ? $type : 'Foto',
        $desc,
        $relPath,
        $meId
    ]);

    $mediaId = (int)$pdo->lastInsertId();

    foreach ($tagIds as $tid) {
        if ($tid > 0) {
            $stmtTag->execute([$mediaId, $tid]);
        }
    }
}

header('Location: gallery.php');
exit;
