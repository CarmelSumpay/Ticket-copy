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
             (ticket_code, name, preferred_name, email, age, gender, gender_self_described,
              pronouns, pronouns_custom, event_key, event_name, event_date, event_guest,
              tier, quantity, photo, total)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $types = 'ssssi' . str_repeat('s', 9) . 'isd';
        $stmt->bind_param(
            $types,
            $data['ticket_code'],
            $data['name'],
            $data['preferred_name'],
            $data['email'],
            $data['age'],
            $data['gender'],
            $data['gender_self_described'],
            $data['pronouns'],
            $data['pronouns_custom'],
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
        $byGender = [];
        $result = $this->db->query(
            "SELECT COALESCE(NULLIF(gender, ''), 'Not disclosed') AS gender,
                    COUNT(*) AS registrations, COALESCE(SUM(quantity), 0) AS tickets,
                    COALESCE(SUM(total), 0) AS revenue
             FROM registrations
             GROUP BY COALESCE(NULLIF(registrations.gender, ''), 'Not disclosed')
             ORDER BY gender"
        );
        while ($row = $result->fetch_assoc()) {
            $byGender[] = $row;
        }

        $byEvent = [];
        $result = $this->db->query(
            "SELECT event_name, COALESCE(NULLIF(gender, ''), 'Not disclosed') AS gender,
                    COUNT(*) AS registrations,
                    COALESCE(SUM(quantity), 0) AS tickets,
                    COALESCE(SUM(total), 0) AS revenue
             FROM registrations
             GROUP BY event_name, COALESCE(NULLIF(registrations.gender, ''), 'Not disclosed')
             ORDER BY event_name, gender"
        );
        while ($row = $result->fetch_assoc()) {
            $byEvent[] = $row;
        }

        $result = $this->db->query(
            'SELECT COUNT(*) AS registrations,
                    COALESCE(SUM(quantity), 0) AS tickets,
                    COALESCE(SUM(total), 0) AS revenue
             FROM registrations'
        );

        return [
            'summary' => $result->fetch_assoc(),
            'by_gender' => $byGender,
            'by_event' => $byEvent,
        ];
    }
}
