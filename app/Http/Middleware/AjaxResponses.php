<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\ViewErrorBag;
use Symfony\Component\HttpFoundation\Response;

/**
 * Formulaires de l'administration envoyés en arrière-plan (en-tête X-Webx-Ajax) :
 * la redirection habituelle « enregistrer puis revenir » devient une réponse JSON
 * { redirect, message, level } ; les erreurs ajoutées par withErrors() deviennent
 * une réponse 422 { message, errors }, comme les erreurs de validation de Laravel.
 *
 * Les contrôleurs restent inchangés : sans JavaScript, le comportement classique
 * (redirection et message flash) s'applique.
 */
class AjaxResponses
{
    private const LEVELS = ['success', 'error', 'warning', 'info'];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->headers->has('X-Webx-Ajax') || $request->isMethod('GET') || ! $response instanceof RedirectResponse) {
            return $response;
        }

        $session = $request->session();
        $errors = $session->get('errors');
        $level = collect(self::LEVELS)->first(fn ($l) => filled($session->get($l)));
        $message = $level ? (string) $session->get($level) : null;
        // Messages consommés ici : ils ne doivent pas réapparaître à la page suivante.
        $session->forget(['errors', '_old_input', ...self::LEVELS]);

        if ($errors instanceof ViewErrorBag && $errors->any()) {
            $bag = $errors->getBag('default');

            return new JsonResponse(['message' => $bag->first(), 'errors' => $bag->getMessages()], 422);
        }

        return new JsonResponse([
            'redirect' => $response->getTargetUrl(),
            'message' => $message,
            'level' => $level ?? 'success',
        ]);
    }
}
