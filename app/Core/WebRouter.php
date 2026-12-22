<?php
declare(strict_types=1);

namespace App\Core;

use App\Controllers\Web\AdminController;
use App\Controllers\Web\AuthController;
use App\Controllers\Web\BoardController;
use App\Controllers\Web\DashboardController;
use App\Controllers\Web\FormateurController;
use App\Controllers\Web\StudentController;
use App\Controllers\Web\InstallController;
use App\Controllers\Web\ReadOnlyBoardController;
use App\Controllers\Web\SettingsController;
use App\Models\User;

/** Routeur des pages HTML. */
final class WebRouter
{
    public static function dispatch(string $path, array $config): void
    {
        App::boot($config);

        $segments = $path === '/' ? [] : explode('/', trim($path, '/'));

        // PremiÃ¨re installation : tout mÃ¨ne Ã  /install tant qu'aucun compte n'existe.
        $isInstallRoute = ($segments[0] ?? '') === 'install';
        if (!App::isInstalled() && !$isInstallRoute) {
            Response::redirect('/install');
        }
        if (App::isInstalled() && $isInstallRoute) {
            Response::redirect('/');
        }

        // Toute soumission de formulaire porte un jeton CSRF.
        if (Request::isWrite()) {
            if (!Session::verifyCsrf(Request::csrfToken())) {
                Session::flash('error', 'Votre session a expirÃ©, merci de rÃ©essayer.');
                Response::redirect($_SERVER['REQUEST_URI'] ?? '/');
            }
        }

        $first = $segments[0] ?? '';
        $params = [];

        // Les pages du modele kanban (tableau de bord, calendrier, recherche, tableaux)
        // et l'administration lisent des colonnes absentes du schema board_* :
        // on renvoie vers le tableau formateur, sauf pour la maintenance qui reste utile.
        $legacyPages = in_array($first, ['dashboard', 'calendar', 'search', 'boards'], true);
        if ($legacyPages) {
            Session::flash('info', 'Cette page sera reconstruite sur le nouveau modele : le tableau formateur est accessible a l accueil.');
            Response::redirect('/');
        }

        // Le contributeur junior n'a accès qu'à son tableau et à son compte.
        if (in_array($first, ['calendar', 'search'], true)
            && (User::current()['role'] ?? '') === User::ROLE_JUNIOR) {
            throw HttpException::forbidden('Cette page n\'est pas disponible pour un contributeur junior.');
        }
        switch ($first) {
            case '':
                $controller = FormateurController::class;
                $action = 'index';
                $params = [];
                break;
            case 'dashboard':
                $controller = DashboardController::class;
                $action = 'index';
                break;
            case 'calendar':
                $controller = DashboardController::class;
                $action = 'calendar';
                break;
            case 'search':
                $controller = DashboardController::class;
                $action = 'search';
                break;
            case 'login':
                $controller = AuthController::class;
                $action = 'login';
                break;
            case 'logout':
                $controller = AuthController::class;
                $action = 'logout';
                break;
            case 'register':
                $controller = AuthController::class;
                $action = 'register';
                break;
            case 'password':
                $controller = AuthController::class;
                $action = 'password';
                break;
            case 'settings':
                $controller = SettingsController::class;
                $action = $segments[1] ?? 'index';
                break;
            case 'admin':
                $controller = AdminController::class;
                $action = $segments[1] ?? 'index';
                $params = array_slice($segments, 2);
                break;
            case 'boards':
                $controller = BoardController::class;
                if (isset($segments[1]) && $segments[1] !== '') {
                    $action = 'show';
                    $params = [$segments[1]];
                } else {
                    $action = 'index';
                }
                break;
            case 'view':
                if (count($segments) > 3) {
                    throw HttpException::notFound('Page introuvable.');
                }
                $controller = ReadOnlyBoardController::class;
                $action = 'show';
                $params = [$segments[1] ?? '', $segments[2] ?? ''];
                break;
            case 'formateur':
                $controller = FormateurController::class;
                if (($segments[2] ?? '') === 'carte') {
                    $action = 'card';
                    $params = [$segments[1] ?? '', $segments[3] ?? '', $segments[4] ?? ''];
                } elseif (($segments[2] ?? '') === 'etiquettes') {
                    $action = 'etiquettes';
                    $params = [$segments[1] ?? ''];
                } elseif (($segments[2] ?? '') === 'volumes') {
                    $action = 'volumes';
                    $params = [$segments[1] ?? ''];
                } elseif (($segments[2] ?? '') === 'activite') {
                    $action = 'activite';
                    $params = [$segments[1] ?? ''];
                } elseif (($segments[2] ?? '') === 'dossier') {
                    $action = 'dossier';
                    $params = [$segments[1] ?? ''];
                } elseif (($segments[2] ?? '') === 'etudiants') {
                    $action = 'students';
                    $params = [$segments[1] ?? ''];
                } elseif (($segments[2] ?? '') === 'livret') {
                    $action = 'livret';
                    $params = [$segments[1] ?? '', $segments[3] ?? ''];
                } else {
                    $action = 'show';
                    $params = [$segments[1] ?? ''];
                }
                break;
            case 'eleve':
                $controller = StudentController::class;
                $second = $segments[1] ?? '';
                if ($second === 'tableau') {
                    $action = 'tableau';
                } elseif ($second === 'cahier') {
                    $action = 'cahier';
                } elseif ($second === 'carte') {
                    $action = 'carte';
                    $params = [$segments[2] ?? ''];
                } elseif ($second === 'apercu') {
                    if (($segments[2] ?? '') === 'sortie') {
                        $action = 'apercuSortie';
                    } else {
                        $action = 'apercu';
                        $params = [$segments[2] ?? ''];
                    }
                } elseif ($second === 'sortie') {
                    $action = 'sortie';
                } else {
                    $action = 'index';
                }
                break;
            case 'install':
                $controller = InstallController::class;
                $action = 'index';
                break;
            default:
                throw HttpException::notFound('Page introuvable.');
        }

        $instance = new $controller();
        $instance->$action(...array_values($params));
    }
}
