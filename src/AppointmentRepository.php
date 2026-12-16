<?php
declare(strict_types=1);

/** All SQL for appointments lives here. User values are always bound parameters. */
final class AppointmentRepository
{
    // Constructor property promotion: declares and assigns $this->pdo in one line.
    public function __construct(private readonly PDO $pdo) {}

    public function create(
        string $name, int $age, Department $department,
        Priority $priority, int $feePaise, string $visitDate,
    ): void {
        $stmt = $this->pdo->prepare('INSERT INTO appointments
            (patient_name, age, department, priority, fee_paise, visit_date, status)
            VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$name, $age, $department->value, $priority->value,
            $feePaise, $visitDate, Status::Waiting->value]);
    }

    /**
     * An empty string means "no filter": (:d1 = '' OR department = :d2).
     * This keeps the SQL fixed, so nothing is ever concatenated into it.
     * @return list<array<string, mixed>>
     */
    public function search(string $department, string $priority, string $status, string $name): array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM appointments
            WHERE (:d1 = '' OR department = :d2)
              AND (:p1 = '' OR priority = :p2)
              AND (:s1 = '' OR status = :s2)
              AND patient_name LIKE :name ESCAPE '!'
            ORDER BY CASE status WHEN 'Waiting' THEN 0 ELSE 1 END,
                     CASE priority WHEN 'Critical' THEN 0 WHEN 'Urgent' THEN 1 ELSE 2 END,
                     visit_date, id");
        // Escape LIKE wildcards so a typed % or _ is matched literally.
        $like = '%' . strtr($name, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $stmt->execute([
            'd1' => $department, 'd2' => $department,
            'p1' => $priority, 'p2' => $priority,
            's1' => $status, 's2' => $status,
            'name' => $like,
        ]);
        return $stmt->fetchAll();
    }

    public function markCompleted(int $id): void
    {
        $stmt = $this->pdo->prepare('UPDATE appointments SET status = ? WHERE id = ?');
        $stmt->execute([Status::Completed->value, $id]);
    }

    public function delete(int $id): void
    {
        $this->pdo->prepare('DELETE FROM appointments WHERE id = ?')->execute([$id]);
    }

    /** @return array{total:int, urgentPercent:float, avgFeePaise:int, busiest:string} */
    public function analytics(): array
    {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) AS total,
            AVG(fee_paise) AS avg_fee,
            SUM(CASE WHEN priority IN ('Urgent', 'Critical') THEN 1 ELSE 0 END) AS urgent
            FROM appointments");
        $stmt->execute();
        $row = $stmt->fetch();

        // Busiest = most appointments; ties are broken alphabetically.
        $top = $this->pdo->prepare('SELECT department FROM appointments
            GROUP BY department ORDER BY COUNT(*) DESC, department LIMIT 1');
        $top->execute();

        $total = (int) $row['total'];
        return [
            'total' => $total,
            'urgentPercent' => $total > 0 ? 100 * (int) $row['urgent'] / $total : 0.0,
            // The average can have a fraction, so round to whole paise (NULL becomes 0).
            'avgFeePaise' => (int) round((float) $row['avg_fee']),
            'busiest' => (string) ($top->fetchColumn() ?: 'None yet'),
        ];
    }
}
