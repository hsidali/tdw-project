<?php
declare(strict_types=1);

use App\Controllers\AccountController;
use App\Controllers\AdminController;
use App\Controllers\AnalysisController;
use App\Controllers\AuditController;
use App\Controllers\AuthController;
use App\Controllers\CallController;
use App\Controllers\CorrectionController;
use App\Controllers\DashboardController;
use App\Controllers\HelpController;
use App\Controllers\HomeController;
use App\Controllers\IntentionController;
use App\Controllers\LogoController;
use App\Controllers\ManagerController;
use App\Controllers\MapController;
use App\Controllers\MergeController;
use App\Controllers\OtherController;
use App\Controllers\PartnerController;
use App\Controllers\ProjectController;
use App\Controllers\ProfileController;
use App\Controllers\ReferenceController;
use App\Controllers\TableController;
use App\Controllers\TrashController;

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
    'home/how'      => [HomeController::class, 'how', ['GET'], 'public'],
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
    'intention/show'    => [IntentionController::class, 'show', ['GET'], 'logged_in'],
    'intention/abandon' => [IntentionController::class, 'abandon', ['GET', 'POST'], 'holder.work'],
    'intention/archive' => [IntentionController::class, 'archive', ['POST'], 'holder.work'],
    'project/index'  => [ProjectController::class, 'index', ['GET'], 'project.declare'],
    'project/new'    => [ProjectController::class, 'new', ['GET', 'POST'], 'project.declare'],
    'project/edit'   => [ProjectController::class, 'edit', ['GET', 'POST'], 'holder.work'],
    'project/show'   => [ProjectController::class, 'show', ['GET'], 'logged_in'],
    'project/declare' => [ProjectController::class, 'declare', ['POST'], 'holder.work'],
    'project/cancel' => [ProjectController::class, 'cancel', ['POST'], 'holder.work'],
    'project/decide' => [ProjectController::class, 'decide', ['GET', 'POST'], 'holder.work'],
    'project/feedback' => [ProjectController::class, 'feedback', ['POST'], 'holder.work'],
    'project/archive' => [ProjectController::class, 'archive', ['GET', 'POST'], 'holder.work'],
    'project/unarchive' => [ProjectController::class, 'unarchive', ['POST'], 'logged_in'],
    'project/partners' => [ProjectController::class, 'partners', ['GET'], 'holder.work'],
    'project/partner_add' => [ProjectController::class, 'partnerAdd', ['POST'], 'holder.work'],
    'project/partner_create' => [ProjectController::class, 'partnerCreate', ['POST'], 'holder.work'],
    'project/partner_remove' => [ProjectController::class, 'partnerRemove', ['POST'], 'holder.work'],
    'partner/search' => [PartnerController::class, 'search', ['GET'], 'holder.work'],
    'partner/index'   => [PartnerController::class, 'index', ['GET'], 'partner.view'],
    'partner/figures' => [PartnerController::class, 'figures', ['GET'], 'partner.view'],
    'partner/places'  => [PartnerController::class, 'places', ['GET'], 'partner.view'],
    'partner/results' => [PartnerController::class, 'results', ['GET'], 'partner.view'],
    'partner/show'    => [PartnerController::class, 'show', ['GET'], 'partner.view'],
    'map/index'       => [MapController::class, 'index', ['GET'], 'map.view'],
    'map/places'      => [MapController::class, 'places', ['GET'], 'map.view'],
    'map/country'     => [MapController::class, 'country', ['GET'], 'map.view'],
    'map/partner'     => [MapController::class, 'partner', ['GET'], 'map.view'],
    'project/upload' => [ProjectController::class, 'upload', ['POST'], 'holder.work'],
    'project/remove_document' => [ProjectController::class, 'removeDocument', ['POST'], 'holder.work'],
    'project/download' => [ProjectController::class, 'download', ['GET'], 'logged_in'],
    'project/budget' => [ProjectController::class, 'budget', ['GET'], 'holder.work'],
    'help/new'      => [HelpController::class, 'new', ['GET', 'POST'], 'project.declare'],
    'help/index'    => [HelpController::class, 'index', ['GET'], 'institution.manage'],
    'help/update'   => [HelpController::class, 'update', ['POST'], 'institution.manage'],
    'manager/followup'   => [ManagerController::class, 'followup', ['GET'], 'institution.manage'],
    'table/index'   => [TableController::class, 'index', ['GET'], 'table.view'],
    'table/results' => [TableController::class, 'results', ['GET'], 'table.view'],
    'dashboard/index'      => [DashboardController::class, 'index', ['GET'], 'dashboard.view'],
    'dashboard/figures'    => [DashboardController::class, 'figures', ['GET'], 'dashboard.view'],
    'dashboard/breakdowns' => [DashboardController::class, 'breakdowns', ['GET'], 'dashboard.view'],
    'dashboard/partners'   => [DashboardController::class, 'partners', ['GET'], 'dashboard.view'],
    'analysis/index'       => [AnalysisController::class, 'index', ['GET'], 'analysis.view'],
    'analysis/causes'      => [AnalysisController::class, 'causes', ['GET'], 'analysis.view'],
    'analysis/comparisons' => [AnalysisController::class, 'comparisons', ['GET'], 'analysis.view'],
    'analysis/needs'       => [AnalysisController::class, 'needs', ['GET'], 'analysis.view'],
    'analysis/help'             => [AnalysisController::class, 'help', ['GET'], 'help.read'],
    'analysis/help_results'     => [AnalysisController::class, 'helpResults', ['GET'], 'help.read'],
    'analysis/feedback'         => [AnalysisController::class, 'feedback', ['GET'], 'analysis.view'],
    'analysis/feedback_results' => [AnalysisController::class, 'feedbackResults', ['GET'], 'analysis.view'],
    'call/new'      => [CallController::class, 'new', ['GET', 'POST'], 'call.create'],
    'admin/index'   => [AdminController::class, 'index', ['GET'], 'admin.panel'],
    'admin/setting' => [AdminController::class, 'setting', ['GET', 'POST'], 'admin.panel'],
    'account/index'    => [AccountController::class, 'index', ['GET'], 'admin.panel'],
    'account/new'      => [AccountController::class, 'new', ['GET', 'POST'], 'admin.panel'],
    'account/results'  => [AccountController::class, 'results', ['GET'], 'admin.panel'],
    'account/assign'   => [AccountController::class, 'assign', ['GET', 'POST'], 'admin.panel'],
    'account/activate' => [AccountController::class, 'activate', ['POST'], 'admin.panel'],
    'account/suspend'  => [AccountController::class, 'suspend', ['POST'], 'admin.panel'],
    'account/delete'   => [AccountController::class, 'delete', ['POST'], 'admin.panel'],
    'merge/index'      => [MergeController::class, 'index', ['GET', 'POST'], 'admin.panel'],
    'other/index'      => [OtherController::class, 'index', ['GET'], 'admin.panel'],
    'other/create'     => [OtherController::class, 'create', ['GET', 'POST'], 'admin.panel'],
    'other/link'       => [OtherController::class, 'link', ['POST'], 'admin.panel'],
    'reference/index'  => [ReferenceController::class, 'index', ['GET'], 'admin.panel'],
    'reference/new'    => [ReferenceController::class, 'new', ['GET', 'POST'], 'admin.panel'],
    'reference/edit'   => [ReferenceController::class, 'edit', ['GET', 'POST'], 'admin.panel'],
    'reference/delete' => [ReferenceController::class, 'delete', ['POST'], 'admin.panel'],
    'reference/activate'   => [ReferenceController::class, 'activate', ['POST'], 'admin.panel'],
    'reference/deactivate' => [ReferenceController::class, 'deactivate', ['POST'], 'admin.panel'],
    'audit/index'   => [AuditController::class, 'index', ['GET'], 'audit.read'],
    'audit/results' => [AuditController::class, 'results', ['GET'], 'audit.read'],
    'trash/index'   => [TrashController::class, 'index', ['GET'], 'trash.restore'],
    'trash/restore' => [TrashController::class, 'restore', ['POST'], 'trash.restore'],
    'correction/new' => [CorrectionController::class, 'new', ['GET', 'POST'], 'project.correct'],
    'logo/show'   => [LogoController::class, 'show', ['GET'], 'public'], // a partner's logo asks for 'partner.view' in the controller
    'logo/upload' => [LogoController::class, 'upload', ['POST'], 'admin.panel'],
];
