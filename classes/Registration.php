<?php

class Registration
{
    public function __construct(private mysqli $db)
    {
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO registrations
             (ticket_code, name, email, age, gender, event_key, event_name, event_date,
              event_guest, tier, quantity, photo, total)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $types = 'sssi' . str_repeat('s', 6) . 'isd';
        $stmt->bind_param(
            $types,
            $data['ticket_code'],
            $data['name'],
            $data['email'],
            $data['age'],
            $data['gender'],
            $data['event_key'],
            $data['event_name'],
            $data['event_date'],
            $data['event_guest'],
            $data['tier'],
            $data['quantity'],
            $data['photo'],
            $data['total']
        );
        $stmt->execute();
        return $stmt->insert_id;
    }

    public function gadAnalytics(): array
    {
        $rows = [];
        $result = $this->db->query(
            "SELECT gender, COUNT(*) AS registrations, COALESCE(SUM(quantity), 0) AS tickets,
                    COALESCE(SUM(total), 0) AS revenue
             FROM registrations
             GROUP BY gender
             ORDER BY registrations DESC"
        );
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
        return $rows;
    }
}
