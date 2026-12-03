<?php

class Database
{
    private mysqli $connection;

    public function __construct(
        ?string $host = null,
        ?string $username = null,
        ?string $password = null,
        ?string $database = null
    ) {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $local_config_path = __DIR__ . '/../config/database.local.php';
        $local_config = is_file($local_config_path) ? require $local_config_path : [];
        if (!is_array($local_config)) {
            throw new RuntimeException('The local database configuration must return an array.');
        }

        $host = $host ?? (getenv('DB_HOST') ?: ($local_config['host'] ?? '127.0.0.1'));
        $username = $username ?? (getenv('DB_USER') ?: ($local_config['username'] ?? 'root'));
        $password = $password ?? (getenv('DB_PASSWORD') ?: ($local_config['password'] ?? ''));
        $database = $database ?? (getenv('DB_NAME') ?: ($local_config['database'] ?? 'gatepass_ticketing'));
        $this->connection = new mysqli($host, $username, $password, $database);
        $this->connection->set_charset('utf8mb4');
    }

    public function connection(): mysqli
    {
        return $this->connection;
    }

    public function close(): void
    {
        $this->connection->close();
    }
}
