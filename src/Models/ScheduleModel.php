<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

class ScheduleModel
{
    private const COLUMNS = 's.id, s.protocol, s.citizen_name, s.citizen_email, s.ecopoint_id,
        e.name AS ecopoint_name, s.category_id, c.name AS category_name, s.weight_kg,
        s.ecopoints_earned, s.scheduled_date, s.status, s.photo_path, s.created_at';

    public function __construct(private PDO $pdo)
    {
    }

    public function findByCitizenEmail(string $email): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT ' . self::COLUMNS . '
             FROM schedules s
             INNER JOIN ecopoints e ON e.id = s.ecopoint_id
             INNER JOIN categories c ON c.id = s.category_id
             WHERE s.citizen_email = :email
             ORDER BY s.scheduled_date DESC, s.id DESC'
        );
        $stmt->execute(['email' => $email]);

        return array_map([self::class, 'format'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function findByProtocol(string $protocol): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT ' . self::COLUMNS . '
             FROM schedules s
             INNER JOIN ecopoints e ON e.id = s.ecopoint_id
             INNER JOIN categories c ON c.id = s.category_id
             WHERE s.protocol = :protocol'
        );
        $stmt->execute(['protocol' => $protocol]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : self::format($row);
    }

    public function protocolExists(string $protocol): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM schedules WHERE protocol = :protocol');
        $stmt->execute(['protocol' => $protocol]);

        return $stmt->fetchColumn() !== false;
    }

    public function create(array $data): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO schedules
                (protocol, citizen_name, citizen_email, ecopoint_id, category_id,
                 weight_kg, ecopoints_earned, scheduled_date, status)
             VALUES
                (:protocol, :citizen_name, :citizen_email, :ecopoint_id, :category_id,
                 :weight_kg, :ecopoints_earned, :scheduled_date, :status)'
        );

        $stmt->execute([
            'protocol'         => $data['protocol'],
            'citizen_name'     => $data['citizen_name'],
            'citizen_email'    => $data['citizen_email'],
            'ecopoint_id'      => $data['ecopoint_id'],
            'category_id'      => $data['category_id'],
            'weight_kg'        => number_format($data['weight_kg'], 2, '.', ''),
            'ecopoints_earned' => $data['ecopoints_earned'],
            'scheduled_date'   => $data['scheduled_date'],
            'status'           => $data['status'],
        ]);
    }

    public function updatePhotoPath(string $protocol, string $photoPath): void
    {
        $stmt = $this->pdo->prepare('UPDATE schedules SET photo_path = :photo_path WHERE protocol = :protocol');
        $stmt->execute(['photo_path' => $photoPath, 'protocol' => $protocol]);
    }

    public static function format(array $row): array
    {
        return [
            'id'               => (int) $row['id'],
            'protocol'         => $row['protocol'],
            'citizen_name'     => $row['citizen_name'],
            'citizen_email'    => $row['citizen_email'],
            'ecopoint_id'      => (int) $row['ecopoint_id'],
            'ecopoint_name'    => $row['ecopoint_name'],
            'category_id'      => (int) $row['category_id'],
            'category_name'    => $row['category_name'],
            'weight_kg'        => (float) $row['weight_kg'],
            'ecopoints_earned' => (int) $row['ecopoints_earned'],
            'scheduled_date'   => $row['scheduled_date'],
            'status'           => $row['status'],
            'photo_path'       => $row['photo_path'],
            'created_at'       => $row['created_at'],
        ];
    }
}
