<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

class CategoryModel
{
    public function __construct(private PDO $pdo)
    {
    }

    public function all(): array
    {
        $stmt = $this->pdo->query(
            'SELECT id, name, slug, description, points_per_kg, icon_name
             FROM categories
             ORDER BY id ASC'
        );

        return array_map([self::class, 'format'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, name, slug, description, points_per_kg, icon_name
             FROM categories
             WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : self::format($row);
    }

    public static function format(array $row): array
    {
        return [
            'id'            => (int) $row['id'],
            'name'          => $row['name'],
            'slug'          => $row['slug'],
            'description'   => $row['description'],
            'points_per_kg' => (int) $row['points_per_kg'],
            'icon_name'     => $row['icon_name'],
        ];
    }
}
