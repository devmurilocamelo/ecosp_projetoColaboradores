<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Response;
use App\Models\ScheduleModel;

class HistoryController
{
    private const STATUS_CANCELLED = 'Cancelado';

    public function __construct(private ScheduleModel $model)
    {
    }

    public function show(string $email): void
    {
        $email = mb_strtolower(trim($email));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            Response::unprocessable(['email' => 'E-mail em formato inválido.']);
        }

        $rows = $this->model->findByCitizenEmail($email);

        if ($rows === []) {
            Response::notFound('Nenhum agendamento encontrado para o e-mail informado.');
        }

        $totalPoints = 0;
        $totalWeight = 0.0;
        $history = [];

        foreach ($rows as $row) {
            if ($row['status'] !== self::STATUS_CANCELLED) {
                $totalPoints += $row['ecopoints_earned'];
                $totalWeight += $row['weight_kg'];
            }

            $history[] = [
                'protocol'         => $row['protocol'],
                'ecopoint_id'      => $row['ecopoint_id'],
                'ecopoint_name'    => $row['ecopoint_name'],
                'category_id'      => $row['category_id'],
                'category_name'    => $row['category_name'],
                'weight_kg'        => $row['weight_kg'],
                'ecopoints_earned' => $row['ecopoints_earned'],
                'scheduled_date'   => $row['scheduled_date'],
                'status'           => $row['status'],
                'photo_path'       => $row['photo_path'],
            ];
        }

        Response::ok([
            'citizen_email'            => $email,
            'citizen_name'             => $rows[0]['citizen_name'],
            'total_ecopoints'          => $totalPoints,
            'total_weight_recycled_kg' => round($totalWeight, 2),
            'schedules_count'          => count($rows),
            'history'                  => $history,
        ]);
    }
}
