<?php
declare(strict_types=1);

function e(string $s): string {
  return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string {
  if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
  }
  return $_SESSION['csrf'];
}

function csrf_check(string $token): void {
  if (!hash_equals($_SESSION['csrf'] ?? '', $token)) {
    http_response_code(400);
    exit('Ungültiges CSRF-Token.');
  }
}
