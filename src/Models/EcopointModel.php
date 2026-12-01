<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

class EcopointModel
{
    public function __construct(private PDO $pdo)
    {
    }

    public function search(?int $categoryId, ?string $neighborhood): array
    {
        $conditions = [];
        $params = [];

        if ($neighborhood !== null) {
            $conditions[] = "e.neighborhood LIKE :neighborhood ESCAPE '!'";
            $params['neighborhood'] = '%' . strtr($neighborhood, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        }

        if ($categoryId !== null) {
            $conditions[] = 'EXISTS (
                SELECT 1
                FROM ecopoint_categories ec
                WHERE ec.ecopoint_id = e.id
                  AND ec.category_id = :category_id
            )';
            $params['category_id'] = $categoryId;
        }

        $where = $conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions);

        $stmt = $this->pdo->prepare(
            "SELECT e.id, e.name, e.address, e.neighborhood, e.latitude, e.longitude,
                    e.operating_hours, e.contact_phone
             FROM ecopoints e
             {$where}
             ORDER BY e.name ASC"
        );
        $stmt->execute($params);
        $ecopoints = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($ecopoints === []) {
            return [];
        }

        $categoriesByEcopoint = $this->acceptedCategories(array_column($ecopoints, 'id'));

        return array_map(function (array $ecopoint) use ($categoriesByEcopoint): array {
            $id = (int) $ecopoint['id'];

            return [
                'id'                  => $id,
                'name'                => $ecopoint['name'],
                'address'             => $ecopoint['address'],
                'neighborhood'        => $ecopoint['neighborhood'],
                'latitude'            => (float) $ecopoint['latitude'],
                'longitude'           => (float) $ecopoint['longitude'],
                'operating_hours'     => $ecopoint['operating_hours'],
                'contact_phone'       => $ecopoint['contact_phone'],
                'accepted_categories' => $categoriesByEcopoint[$id] ?? [],
            ];
        }, $ecopoints);
    }

    public function exists(int $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM ecopoints WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->fetchColumn() !== false;
    }

    public function acceptsCategory(int $ecopointId, int $categoryId): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT 1 FROM ecopoint_categories
             WHERE ecopoint_id = :ecopoint_id AND category_id = :category_id'
        );
        $stmt->execute(['ecopoint_id' => $ecopointId, 'category_id' => $categoryId]);

        return $stmt->fetchColumn() !== false;
    }

    private function acceptedCategories(array $ecopointIds): array
    {
        $placeholders = implode(',', array_fill(0, count($ecopointIds), '?'));

        $stmt = $this->pdo->prepare(
            "SELECT ec.ecopoint_id, c.id, c.name, c.slug, c.description, c.points_per_kg, c.icon_name
             FROM ecopoint_categories ec
             INNER JOIN categories c ON c.id = ec.category_id
             WHERE ec.ecopoint_id IN ({$placeholders})
             ORDER BY c.name ASC"
        );
        $stmt->execute(array_values($ecopointIds));

        $grouped = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $grouped[(int) $row['ecopoint_id']][] = CategoryModel::format($row);
        }

        return $grouped;
    }
}
