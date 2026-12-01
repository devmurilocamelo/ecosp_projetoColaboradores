<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Response;
use App\Models\CategoryModel;

class CategoryController
{
    public function __construct(private CategoryModel $categories)
    {
    }

    public function index(): void
    {
        Response::ok($this->categories->all());
    }
}
