<?php

namespace Tests\Feature;

use App\Models\DoctorProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminOperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_verify_a_doctor_and_patient_cannot(): void
    {
        $doctor = User::factory()->create(['role' => 'doctor']);
        $profile = DoctorProfile::create([
            'user_id' => $doctor->id,
            'specialty' => 'Pediatrics',
            'qualification' => 'MBBS, DCH',
            'license_number' => 'BMDC-ADMIN-TEST',
            'consultation_fee' => 900,
            'is_verified' => false,
        ]);
        $patient = User::factory()->create(['role' => 'patient']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($patient)->patch(route('admin.doctors.verify', $profile))->assertForbidden();
        $this->actingAs($admin)->patch(route('admin.doctors.verify', $profile))->assertRedirect();
        $this->assertTrue($profile->fresh()->is_verified);
    }
}
