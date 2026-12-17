<?php

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\CategoryController;
use App\Controllers\DepartmentController;
use App\Controllers\HealthController;
use App\Controllers\PasswordController;
use App\Controllers\StaffController;
use App\Controllers\WardController;
use App\Core\Router;

$router = new Router();

$router->get('/api/health', [HealthController::class, 'show']);
$router->get('/api/wards', [WardController::class, 'index']);
$router->get('/api/wards/{id}', [WardController::class, 'show']);
$router->get('/api/departments', [DepartmentController::class, 'index']);
$router->get('/api/categories', [CategoryController::class, 'index']);

$router->get('/api/auth/session', [AuthController::class, 'session']);
$router->post('/api/auth/register', [AuthController::class, 'register']);
$router->post('/api/auth/login', [AuthController::class, 'login']);
$router->post('/api/auth/logout', [AuthController::class, 'logout']);

$router->post('/api/auth/password/forgot', [PasswordController::class, 'forgot']);
$router->post('/api/auth/password/reset', [PasswordController::class, 'reset']);
$router->post('/api/auth/password/change', [PasswordController::class, 'change'], ['citizen', 'staff', 'admin']);

$router->get('/api/admin/staff', [StaffController::class, 'index'], ['admin']);
$router->post('/api/admin/staff', [StaffController::class, 'create'], ['admin']);
$router->patch('/api/admin/staff/{id}', [StaffController::class, 'update'], ['admin']);

return $router;
