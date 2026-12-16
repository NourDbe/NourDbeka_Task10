<?php

namespace Modules\Registrations\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Registrations\Models\Registration;

class RegistrationsController extends Controller
{
    public function index(Request $request)
    {
        $registrations = Registration::query()
            ->with('event')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate(10);

        return view('registrations::index', compact('registrations'));
    }
}
