<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Models\Ward;

final class WardController
{
    public function index(Request $request): void
    {
        Response::success(Ward::all());
    }

    public function show(Request $request, int $id): void
    {
        $ward = Ward::find($id) ?? throw new HttpException(404, 'ward_not_found', 'This ward does not exist.');

        Response::success($ward);
    }
}
