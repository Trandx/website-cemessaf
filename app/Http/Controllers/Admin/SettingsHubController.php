<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminNavigation;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Vue d'ensemble des paramètres, par espace : « Site web » (site public) ou « CMS »
 * (fonctionnement interne). Les entrées viennent d'AdminNavigation, comme la barre latérale.
 */
class SettingsHubController extends Controller
{
    public function __invoke(Request $request): View
    {
        $space = array_key_exists((string) $request->query('espace'), AdminNavigation::SPACES) ? $request->query('espace') : 'site';

        return view('admin.settings.hub', [
            'space' => $space,
            'spaces' => AdminNavigation::SPACES,
            'entries' => AdminNavigation::visible($space),
        ]);
    }
}
