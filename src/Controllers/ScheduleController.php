<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Models\ScheduleModel;
use App\Services\PhotoUploadService;
use App\Services\ScheduleService;

class ScheduleController
{
    public function __construct(
        private ScheduleService $service,
        private ScheduleModel $schedules,
        private PhotoUploadService $uploads
    ) {
    }

    public function store(): void
    {
        Response::created($this->service->create(Request::body()));
    }

    public function uploadPhoto(): void
    {
        if (Request::exceedsPostLimit()) {
            throw new HttpException(413, 'A imagem deve possuir até 5 MB.');
        }

        $protocol = is_string($_POST['protocol'] ?? null) ? trim($_POST['protocol']) : '';
        $photo = $_FILES['photo'] ?? null;

        $errors = [];
        if ($protocol === '') {
            $errors['protocol'] = 'Campo obrigatório.';
        }
        if (!is_array($photo) || ($photo['error'] ?? null) === UPLOAD_ERR_NO_FILE) {
            $errors['photo'] = 'Campo obrigatório.';
        }
        if ($errors !== []) {
            Response::unprocessable($errors);
        }

        $schedule = $this->schedules->findByProtocol($protocol);

        if ($schedule === null) {
            Response::notFound('Agendamento não encontrado para o protocolo informado.');
        }

        $photoPath = $this->uploads->store($photo);

        try {
            $this->schedules->updatePhotoPath($protocol, $photoPath);
        } catch (\Throwable $e) {
            $this->uploads->delete($photoPath);
            throw $e;
        }

        if ($schedule['photo_path'] !== null && $schedule['photo_path'] !== $photoPath) {
            $this->uploads->delete($schedule['photo_path']);
        }

        Response::ok($this->schedules->findByProtocol($protocol));
    }
}
