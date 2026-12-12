<?php
declare(strict_types=1);

use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\CallController;
use App\Controllers\HomeController;

/*
 * Route table: "controller/action" (from index.php?controller=...&action=...)
 * => the controller class, its method, the HTTP methods accepted, and who
 * may open it:
 *   'public'    anybody, logged in or not;
 *   'logged_in' any logged-in account;
 *   [roles...]  only these roles.
 */
return [
    'home/index'  => [HomeController::class, 'index', ['GET'], 'public'],
    'call/open'   => [CallController::class, 'open', ['GET'], 'public'],
    'auth/login'  => [AuthController::class, 'login', ['GET'], 'public'],
    'auth/logout' => [AuthController::class, 'logout', ['POST'], 'logged_in'],
    'admin/index' => [AdminController::class, 'index', ['GET'], ['admin', 'superadmin']],
];
