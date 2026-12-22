<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Markdown;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Aperçu du rendu Markdown, avec exactement le même moteur sécurisé que le site public. */
class MarkdownPreviewController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate(['markdown' => ['nullable', 'string', 'max:100000']]);

        return response()->json(['html' => Markdown::toHtml($data['markdown'] ?? '')]);
    }
}
