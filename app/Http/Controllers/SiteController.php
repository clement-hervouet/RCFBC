<?php

namespace App\Http\Controllers;

use App\Support\Theme;
use Illuminate\View\View;

class SiteController extends Controller
{
    public function home(): View
    {
        // Until the admin has finished the first setup, the site stays empty.
        if (! Theme::isConfigured()) {
            return view('site.empty');
        }

        return view('site.home');
    }
}
