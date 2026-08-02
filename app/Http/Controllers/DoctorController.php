<?php

namespace App\Http\Controllers;

use App\Models\DoctorProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DoctorController extends Controller
{
    public function index(Request $request): View
    {
        $doctors = User::query()
            ->where('role', 'doctor')
            ->whereHas('doctorProfile', fn ($query) => $query->where('is_verified', true)
                ->when($request->filled('specialty'), fn ($q) => $q->where('specialty', $request->string('specialty'))))
            ->when($request->filled('q'), fn ($query) => $query->where('name', 'like', '%'.$request->string('q').'%'))
            ->with('doctorProfile')
            ->orderBy(
                DoctorProfile::select('is_available')->whereColumn('doctor_profiles.user_id', 'users.id'),
                'desc'
            )
            ->paginate(8)
            ->withQueryString();

        $specialties = DoctorProfile::query()->where('is_verified', true)->distinct()->orderBy('specialty')->pluck('specialty');

        return view('doctors.index', compact('doctors', 'specialties'));
    }

    public function show(User $doctor): View
    {
        abort_unless($doctor->isDoctor() && $doctor->doctorProfile?->is_verified, 404);
        $doctor->load('doctorProfile');

        return view('doctors.show', compact('doctor'));
    }
}
