<?php

class Database
{
    private mysqli $connection;

    public function __construct(
        string $host = '127.0.0.1',
        string $username = 'root',
        string $password = '',
        string $database = 'gatepass_ticketing'
    ) {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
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
