<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Models\EcopointModel;

class EcopointController
{
    public function __construct(private EcopointModel $ecopoints)
    {
    }

    public function index(): void
    {
        $categoryId = null;
        $rawCategory = Request::query('category_id');

        if ($rawCategory !== null) {
            $categoryId = filter_var($rawCategory, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

            if ($categoryId === false) {
                Response::unprocessable(['category_id' => 'Deve ser um número inteiro maior que zero.']);
            }
        }

        $neighborhood = Request::query('neighborhood');

        if ($neighborhood !== null && mb_strlen($neighborhood) > 100) {
            Response::unprocessable(['neighborhood' => 'Deve ter no máximo 100 caracteres.']);
        }

        Response::ok($this->ecopoints->search($categoryId, $neighborhood));
    }
}
