<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/db.php';

try {
  $pdo = DB::conn(); // nimmt die Zugangsdaten aus env/.env.php
  $sqlFile = __DIR__ . '/schema.sql';

  if (!is_file($sqlFile)) {
    throw new RuntimeException('schema.sql nicht gefunden: ' . $sqlFile);
  }

  $sql = file_get_contents($sqlFile);
  if ($sql === false) {
    throw new RuntimeException('schema.sql konnte nicht gelesen werden.');
  }

  $pdo->exec($sql);
  echo "✅ Schema erstellt.\n";
} catch (Throwable $e) {
  http_response_code(500);
  echo "❌ Fehler: " . $e->getMessage() . "\n";
}
