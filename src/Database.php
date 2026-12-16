<?php
declare(strict_types=1);

/** Singleton: one PDO connection shared for the whole request. */
final class Database
{
    private static ?self $instance = null;
    private PDO $pdo;

    // Private constructor: outside code must use getInstance().
    private function __construct()
    {
        $dsn = 'sqlite:' . __DIR__ . '/../database/clinic.sqlite';
        $user = null;
        $password = null;
        // To use MySQL, create the database, enable pdo_mysql, then uncomment:
        // $dsn = 'mysql:host=127.0.0.1;dbname=clinic;charset=utf8mb4';
        // $user = 'root';
        // $password = '';

        $this->pdo = new PDO($dsn, $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,      // errors throw
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, // rows as arrays
            PDO::ATTR_EMULATE_PREPARES => false,              // real prepares
        ]);
        $this->migrate();
    }

    public static function getInstance(): self
    {
        return self::$instance ??= new self();
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    /** First run only: if the table is missing, create it and add samples. */
    private function migrate(): void
    {
        try {
            $this->pdo->query('SELECT 1 FROM appointments LIMIT 1');
            return;
        } catch (PDOException) {
            // Table does not exist yet, so continue.
        }

        // The only schema difference between the two databases.
        $id = $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql'
            ? 'INT AUTO_INCREMENT PRIMARY KEY'
            : 'INTEGER PRIMARY KEY AUTOINCREMENT';

        // $id is one of two constants above, never user input.
        $this->pdo->exec("CREATE TABLE appointments (
            id $id,
            patient_name VARCHAR(100) NOT NULL,
            age INTEGER NOT NULL CHECK (age BETWEEN 0 AND 120),
            department VARCHAR(30) NOT NULL,
            priority VARCHAR(10) NOT NULL,
            consultation_fee DECIMAL(10,2) NOT NULL CHECK (consultation_fee >= 0),
            visit_date DATE NOT NULL,
            status VARCHAR(10) NOT NULL DEFAULT 'Waiting'
        )");

        $insert = $this->pdo->prepare('INSERT INTO appointments
            (patient_name, age, department, priority, consultation_fee, visit_date, status)
            VALUES (?, ?, ?, ?, ?, ?, ?)');
        $today = date('Y-m-d');
        $samples = [
            ['Ananya Nair', 34, 'General Medicine', 'Normal', 400, $today, 'Waiting'],
            ['Joseph Mathew', 67, 'Cardiology', 'Critical', 1200, $today, 'Waiting'],
            ['Fathima Rahman', 8, 'Pediatrics', 'Urgent', 500, $today, 'Waiting'],
            ['David Wilson', 45, 'Orthopedics', 'Normal', 700, $today, 'Completed'],
            ['Meera Iyer', 59, 'Cardiology', 'Urgent', 1100, $today, 'Completed'],
        ];
        foreach ($samples as $row) {
            $insert->execute($row);
        }
    }
}
