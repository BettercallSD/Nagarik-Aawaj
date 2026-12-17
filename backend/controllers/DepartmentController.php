<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Models\Department;

final class DepartmentController
{
    public function index(Request $request): void
    {
        Response::success(Department::all());
    }
}
