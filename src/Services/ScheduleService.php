<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;
use App\Models\CategoryModel;
use App\Models\EcopointModel;
use App\Models\ScheduleModel;
use App\Validators\ScheduleValidator;
use PDOException;
use RuntimeException;

final class ScheduleService
{
    private const STATUS_PENDING = 'Pendente';
    private const MAX_PROTOCOL_ATTEMPTS = 10;

    public function __construct(
        private ScheduleModel $schedules,
        private EcopointModel $ecopoints,
        private CategoryModel $categories,
        private ScheduleValidator $validator
    ) {
    }

    public function create(array $input): array
    {
        [$data, $errors] = $this->validator->validate($input);

        if ($errors !== []) {
            throw HttpException::unprocessable($errors);
        }

        $category = $this->categories->find($data['category_id']);

        if ($category === null) {
            $errors['category_id'] = 'Categoria não encontrada.';
        }

        if (!$this->ecopoints->exists($data['ecopoint_id'])) {
            $errors['ecopoint_id'] = 'Ecoponto não encontrado.';
        }

        if ($errors === [] && !$this->ecopoints->acceptsCategory($data['ecopoint_id'], $data['category_id'])) {
            $errors['category_id'] = 'Este ecoponto não aceita a categoria escolhida.';
        }

        if ($errors !== []) {
            throw HttpException::unprocessable($errors);
        }

        $data['ecopoints_earned'] = (int) round($data['weight_kg'] * $category['points_per_kg']);
        $data['status'] = self::STATUS_PENDING;

        for ($attempt = 0; $attempt < self::MAX_PROTOCOL_ATTEMPTS; $attempt++) {
            $data['protocol'] = $this->generateProtocol();

            if ($this->schedules->protocolExists($data['protocol'])) {
                continue;
            }

            try {
                $this->schedules->create($data);
            } catch (PDOException $e) {
                if ($e->getCode() === '23000' && $this->schedules->protocolExists($data['protocol'])) {
                    continue;
                }

                throw $e;
            }

            return $this->schedules->findByProtocol($data['protocol']);
        }

        throw new RuntimeException('Não foi possível gerar um protocolo único.');
    }

    private function generateProtocol(): string
    {
        return sprintf('ECO-%s-%05d', date('Y'), random_int(10000, 99999));
    }
}
