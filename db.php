<?php
declare(strict_types=1);

final class DB {
  private static ?\PDO $pdo = null;

  public static function conn(): \PDO {
    if (self::$pdo === null) {
      $env = require __DIR__ . '/../env/.env.php';
      $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $env['DB_HOST'],
        $env['DB_PORT'],
        $env['DB_NAME']
      );
      $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
      ];
      self::$pdo = new PDO($dsn, $env['DB_USER'], $env['DB_PASS'], $options);
    }
    return self::$pdo;
  }
}

