<?php

namespace App\Http\Controllers;

use App\Models\DoctorProfile;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $doctors = DoctorProfile::query()
            ->with('user')
            ->where('is_verified', true)
            ->orderByDesc('is_available')
            ->orderByDesc('rating')
            ->limit(4)
            ->get();

        return view('home', compact('doctors'));
    }
}
