<?php
/**
 * MySQLi database connection singleton
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

class Database
{
    private static ?mysqli $connection = null;

    public static function getConnection(): mysqli
    {
        if (self::$connection === null) {
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
            self::$connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
            self::$connection->set_charset(DB_CHARSET);
        }
        return self::$connection;
    }

    public static function close(): void
    {
        if (self::$connection !== null) {
            self::$connection->close();
            self::$connection = null;
        }
    }
}

function db(): mysqli
{
    return Database::getConnection();
}
