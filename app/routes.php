<?php
declare(strict_types=1);

use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\CallController;
use App\Controllers\HelpController;
use App\Controllers\HomeController;
use App\Controllers\IntentionController;
use App\Controllers\ManagerController;
use App\Controllers\PartnerController;
use App\Controllers\ProjectController;
use App\Controllers\ProfileController;

/*
 * Route table: "controller/action" (from index.php?controller=...&action=...)
 * => the controller class, its method, the HTTP methods accepted, and the
 * ability the access policy (App\Core\AccessPolicy) must grant:
 *   'public'     anybody, logged in or not;
 *   'logged_in'  any logged-in account;
 *   'x.y'        an ability the policy defines.
 * A visitor who is not logged in is sent to the login page; a logged-in
 * account without the ability gets a 403 page.
 */
return [
    'home/index'    => [HomeController::class, 'index', ['GET'], 'public'],
    'call/open'     => [CallController::class, 'open', ['GET'], 'public'],
    'auth/login'    => [AuthController::class, 'login', ['GET', 'POST'], 'public'],
    'auth/signup'   => [AuthController::class, 'signup', ['GET', 'POST'], 'public'],
    'auth/confirm'  => [AuthController::class, 'confirm', ['GET'], 'public'],
    'auth/logout'   => [AuthController::class, 'logout', ['POST'], 'logged_in'],
    'profile/edit'  => [ProfileController::class, 'edit', ['GET', 'POST'], 'logged_in'],
    'manager/settings'   => [ManagerController::class, 'settings', ['GET', 'POST'], 'institution.manage'],
    'manager/accounts'   => [ManagerController::class, 'accounts', ['GET'], 'institution.manage'],
    'manager/approve'    => [ManagerController::class, 'approve', ['POST'], 'institution.manage'],
    'manager/reject'     => [ManagerController::class, 'reject', ['POST'], 'institution.manage'],
    'manager/suspend'    => [ManagerController::class, 'suspend', ['POST'], 'institution.manage'],
    'manager/reactivate' => [ManagerController::class, 'reactivate', ['POST'], 'institution.manage'],
    'intention/index'   => [IntentionController::class, 'index', ['GET'], 'intention.declare'],
    'intention/new'     => [IntentionController::class, 'new', ['GET', 'POST'], 'intention.declare'],
    'intention/abandon' => [IntentionController::class, 'abandon', ['GET', 'POST'], 'intention.declare'],
    'intention/archive' => [IntentionController::class, 'archive', ['POST'], 'intention.declare'],
    'project/index'  => [ProjectController::class, 'index', ['GET'], 'project.declare'],
    'project/new'    => [ProjectController::class, 'new', ['GET', 'POST'], 'project.declare'],
    'project/edit'   => [ProjectController::class, 'edit', ['GET', 'POST'], 'project.declare'],
    'project/show'   => [ProjectController::class, 'show', ['GET'], 'project.declare'],
    'project/declare' => [ProjectController::class, 'declare', ['POST'], 'project.declare'],
    'project/cancel' => [ProjectController::class, 'cancel', ['POST'], 'project.declare'],
    'project/decide' => [ProjectController::class, 'decide', ['GET', 'POST'], 'project.declare'],
    'project/feedback' => [ProjectController::class, 'feedback', ['POST'], 'project.declare'],
    'project/archive' => [ProjectController::class, 'archive', ['GET', 'POST'], 'project.declare'],
    'project/unarchive' => [ProjectController::class, 'unarchive', ['POST'], 'project.declare'],
    'project/partners' => [ProjectController::class, 'partners', ['GET'], 'project.declare'],
    'project/partner_add' => [ProjectController::class, 'partnerAdd', ['POST'], 'project.declare'],
    'project/partner_create' => [ProjectController::class, 'partnerCreate', ['POST'], 'project.declare'],
    'project/partner_remove' => [ProjectController::class, 'partnerRemove', ['POST'], 'project.declare'],
    'partner/search' => [PartnerController::class, 'search', ['GET'], 'project.declare'],
    'project/upload' => [ProjectController::class, 'upload', ['POST'], 'project.declare'],
    'project/remove_document' => [ProjectController::class, 'removeDocument', ['POST'], 'project.declare'],
    'project/download' => [ProjectController::class, 'download', ['GET'], 'logged_in'],
    'project/budget' => [ProjectController::class, 'budget', ['GET'], 'project.declare'],
    'help/new'      => [HelpController::class, 'new', ['GET', 'POST'], 'project.declare'],
    'help/index'    => [HelpController::class, 'index', ['GET'], 'institution.manage'],
    'help/update'   => [HelpController::class, 'update', ['POST'], 'institution.manage'],
    'admin/index'   => [AdminController::class, 'index', ['GET'], 'admin.panel'],
];
