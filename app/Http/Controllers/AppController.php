<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

class AppController extends Controller
{
    public function homePage(): Response
    {
        return Inertia::render('Welcome');
    }
}
