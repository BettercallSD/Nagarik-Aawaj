<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\Department;
use App\Models\User;
use App\Models\Ward;

/** Staff accounts. Only an administrator reaches this: see routes/api.php. */
final class StaffController
{
    public function index(Request $request): void
    {
        Response::success(User::allStaff());
    }

    public function create(Request $request): void
    {
        $input = new Validator($request->json());
        $fullName = $input->string('full_name', max: 120, min: 2);
        $email = $input->email('email');
        $phone = $input->phone('phone');
        $password = $input->newPassword('password');
        [$wardId, $departmentId] = $this->workplace($input);
        $input->check();

        Response::success(
            User::create($fullName, $email, $phone, $password, 'staff', $wardId, $departmentId),
            201
        );
    }

    /** Changes the ward, the department or is_active. Fields left out keep their value. */
    public function update(Request $request, int $id): void
    {
        $staff = User::find($id);
        if ($staff === null || $staff['role'] !== 'staff') {
            throw new HttpException(404, 'staff_not_found', 'This staff account does not exist.');
        }

        $input = new Validator([...$staff, ...$request->json()]);
        [$wardId, $departmentId] = $this->workplace($input);
        $isActive = $input->boolean('is_active');
        $input->check();

        User::updateStaff($id, $wardId, $departmentId, $isActive);

        Response::success(User::find($id));
    }

    /** Every staff member needs a ward; the department is optional. */
    private function workplace(Validator $input): array
    {
        $wardId = $input->integer('ward_id');
        if ($wardId !== null && Ward::find($wardId) === null) {
            $input->fail('ward_id', 'This ward does not exist.');
        }

        $departmentId = $input->integer('department_id', required: false);
        if ($departmentId !== null && Department::find($departmentId) === null) {
            $input->fail('department_id', 'This department does not exist.');
        }

        return [$wardId, $departmentId];
    }
}
