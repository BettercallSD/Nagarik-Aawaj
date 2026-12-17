<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\Category;

final class CategoryController
{
    /** Optional filter: /api/categories?department_id=2 */
    public function index(Request $request): void
    {
        $input = new Validator($request->query);
        $departmentId = $input->integer('department_id', required: false);
        $input->check();

        Response::success(Category::all($departmentId));
    }
}
