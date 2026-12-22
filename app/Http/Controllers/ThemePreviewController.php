<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ThemePreviewController extends Controller
{
    public function exit(Request $request): RedirectResponse
    {
        $request->session()->forget('theme_preview');

        return redirect()->route('home');
    }
}
