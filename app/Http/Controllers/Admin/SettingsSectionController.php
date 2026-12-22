<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesContent;
use App\Http\Controllers\Controller;
use App\Support\AdminNavigation;
use App\Support\ContentSecurityPolicy;
use App\Support\Settings;
use App\Support\SettingsSections;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Pages de paramètres déclaratives (Site web › Général, SEO, Médias, Sécurité ;
 * CMS › Général, Sécurité). Validation entièrement côté serveur.
 */
class SettingsSectionController extends Controller
{
    use HandlesContent;

    public function edit(Request $request, string $section): View
    {
        $space = $this->space($request);
        $def = $this->definition($space, $section);

        return view('admin.settings.section', [
            'space' => $space, 'section' => $section, 'def' => $def, 'values' => Settings::all(),
            'action' => route("admin.{$space}.settings.update", $section),
        ]);
    }

    public function update(Request $request, string $section): RedirectResponse
    {
        $space = $this->space($request);
        $def = $this->definition($space, $section);

        $rules = $attributes = [];
        foreach ($def['groups'] as $fields) {
            foreach ($fields as $field) {
                [$key, $type, $label, $fieldRules] = $field;
                $rules[$key] = $fieldRules;
                $attributes[$key] = mb_strtolower($label);
                if ($type === 'checkboxes') {
                    $rules[$key.'.*'] = ['string', 'in:'.implode(',', array_keys($field[5] ?? []))];
                }
            }
        }
        $data = $request->validate($rules, [
            'youtube_channel_url.regex' => 'L’adresse doit être celle d’une chaîne youtube.com.',
            'facebook_url.regex' => 'L’adresse doit être celle d’une page facebook.com.',
            'regex' => 'Le format de « :attribute » est invalide.',
        ], $attributes);

        $values = [];
        foreach ($def['groups'] as $fields) {
            foreach ($fields as [$key, $type]) {
                $values[$key] = match ($type) {
                    'toggle' => $request->boolean($key) ? '1' : '0',
                    'checkboxes' => json_encode(array_values((array) ($data[$key] ?? []))),
                    'origins' => $this->origins($key, (string) ($data[$key] ?? '')),
                    default => isset($data[$key]) ? (string) $data[$key] : null,
                };
            }
        }

        Settings::put($values);
        ContentSecurityPolicy::flush();
        $this->audit('settings.updated', AdminNavigation::SPACES[$space]['label'].' › '.$def['title'].' : paramètres enregistrés', null, ['keys' => array_keys($values)]);

        return redirect()->route("admin.{$space}.settings", $section)->with('success', 'Paramètres « '.$def['title'].' » enregistrés.');
    }

    /** Origines CSP : une par ligne, https uniquement, normalisées. */
    private function origins(string $key, string $raw): string
    {
        $lines = array_values(array_unique(array_filter(array_map('trim', preg_split('/[\s,]+/', $raw)))));
        foreach ($lines as $line) {
            if (! ContentSecurityPolicy::isValidAdminSource($line)) {
                throw ValidationException::withMessages([$key => "« {$line} » n’est pas une origine valide : indiquez une adresse https:// sans chemin (ex. https://cdn.exemple.com)."]);
            }
        }

        return implode("\n", array_map(fn ($l) => rtrim(strtolower($l), '/'), $lines));
    }

    private function space(Request $request): string
    {
        return str_starts_with((string) $request->route()->getName(), 'admin.cms.') ? 'cms' : 'site';
    }

    private function definition(string $space, string $section): array
    {
        $def = SettingsSections::get($space, $section);
        abort_unless($def, 404);
        $this->authorize($def['permission']);

        return $def;
    }
}
