<?php

namespace App\Http\Controllers\Admin\Cms;

use App\Http\Controllers\Admin\Concerns\HandlesContent;
use App\Http\Controllers\Controller;
use App\Models\SocialIntegration;
use App\Services\MenuService;
use App\Support\Modules;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

/** CMS › Extensions et intégrations : activation des modules et accès aux services connectés. */
class ExtensionController extends Controller
{
    use HandlesContent;

    public function index(): View
    {
        $this->authorize('system.manage');

        return view('admin.cms.extensions', [
            'modules' => collect(Modules::ALL)->map(fn ($m, $key) => ['key' => $key, 'label' => $m[0], 'icon' => $m[1], 'description' => $m[2], 'off' => $m[3], 'enabled' => Modules::enabled($key)]),
            'integrations' => SocialIntegration::query()->count(),
            'activeIntegrations' => SocialIntegration::query()->where('is_active', true)->count(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $this->authorize('system.manage');
        $data = $request->validate(['modules' => ['nullable', 'array'], 'modules.*' => ['string', 'in:'.implode(',', array_keys(Modules::ALL))]]);
        $enabled = $data['modules'] ?? [];
        $before = collect(Modules::ALL)->keys()->filter(fn ($k) => Modules::enabled($k))->all();

        Settings::put(collect(Modules::ALL)->keys()->mapWithKeys(fn ($k) => ['module_'.$k => in_array($k, $enabled, true) ? '1' : '0'])->all());
        app(MenuService::class)->flush();
        Cache::forget('sitemap.xml');

        $changed = array_merge(array_diff($before, $enabled), array_diff($enabled, $before));
        $this->audit('extensions.updated', 'Modules : '.(collect($enabled)->map(fn ($k) => Modules::ALL[$k][0])->implode(', ') ?: 'aucun').' activé(s)', null, ['changed' => array_values($changed)]);

        return back()->with('success', 'Modules enregistrés.');
    }
}
