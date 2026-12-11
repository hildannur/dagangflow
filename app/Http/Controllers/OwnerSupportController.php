<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;

class OwnerSupportController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect('/help');
    }

    public function create(): RedirectResponse
    {
        return redirect('/help');
    }

    public function store(Request $request): RedirectResponse
    {
        return redirect('/help')->with(
            'success',
            'Layanan bantuan DagangFlow kini tersedia melalui WhatsApp untuk seluruh pengguna.'
        );
    }

    public function show($id): RedirectResponse
    {
        return redirect('/help');
    }
}
