<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\DoctorProfile;
use App\Models\LedgerEntry;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $patient = User::updateOrCreate(['email' => 'patient@medibridge.test'], [
            'name' => 'Mahir Rahman',
            'phone' => '01711000000',
            'role' => 'patient',
            'password' => Hash::make('password'),
        ]);

        User::updateOrCreate(['email' => 'admin@medibridge.test'], [
            'name' => 'MediBridge Admin',
            'phone' => '01711000099',
            'role' => 'admin',
            'password' => Hash::make('password'),
        ]);

        $doctors = [
            ['email' => 'doctor@medibridge.test', 'name' => 'Dr. Samira Chowdhury', 'phone' => '01712000001', 'avatar_url' => 'https://images.unsplash.com/photo-1559839734-2b71ea197ec2?auto=format&fit=crop&w=900&q=85', 'specialty' => 'General Medicine', 'qualification' => 'MBBS, FCPS (Medicine)', 'license' => 'BMDC-A-10001', 'years' => 12, 'fee' => 900, 'rating' => 4.9, 'reviews' => 324, 'bio' => 'Dr. Samira helps adults navigate common illnesses, long-term conditions, preventive care, and follow-up planning. She is known for clear explanations and practical next steps.'],
            ['email' => 'farhan@medibridge.test', 'name' => 'Dr. Farhan Ahmed', 'phone' => '01712000002', 'avatar_url' => 'https://images.unsplash.com/photo-1612349317150-e413f6a5b16d?auto=format&fit=crop&w=900&q=85', 'specialty' => 'Cardiology', 'qualification' => 'MBBS, MD (Cardiology)', 'license' => 'BMDC-A-10002', 'years' => 15, 'fee' => 1400, 'rating' => 4.8, 'reviews' => 256, 'bio' => 'Dr. Farhan provides cardiology consultations for blood-pressure concerns, cardiac follow-ups, risk assessment, and lifestyle planning.'],
            ['email' => 'nabila@medibridge.test', 'name' => 'Dr. Nabila Islam', 'phone' => '01712000003', 'avatar_url' => 'https://images.unsplash.com/photo-1594824476967-48c8b964273f?auto=format&fit=crop&w=900&q=85', 'specialty' => 'Dermatology', 'qualification' => 'MBBS, DDV', 'license' => 'BMDC-A-10003', 'years' => 9, 'fee' => 1100, 'rating' => 4.9, 'reviews' => 412, 'bio' => 'Dr. Nabila treats common skin, hair, and nail concerns and helps patients build simple, evidence-aware care routines.'],
            ['email' => 'reza@medibridge.test', 'name' => 'Dr. Reza Karim', 'phone' => '01712000004', 'avatar_url' => 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?auto=format&fit=crop&w=900&q=85', 'specialty' => 'Mental Health', 'qualification' => 'MBBS, MD (Psychiatry)', 'license' => 'BMDC-A-10004', 'years' => 11, 'fee' => 1300, 'rating' => 4.7, 'reviews' => 189, 'bio' => 'Dr. Reza offers non-judgmental mental health consultations for anxiety, mood, sleep, stress, and continuity of care.'],
        ];

        $doctorUsers = collect($doctors)->map(function (array $data) {
            $doctor = User::updateOrCreate(['email' => $data['email']], [
                'name' => $data['name'], 'phone' => $data['phone'], 'role' => 'doctor',
                'avatar_url' => $data['avatar_url'], 'password' => Hash::make('password'),
            ]);

            DoctorProfile::updateOrCreate(['user_id' => $doctor->id], [
                'specialty' => $data['specialty'], 'qualification' => $data['qualification'],
                'license_number' => $data['license'], 'experience_years' => $data['years'],
                'consultation_fee' => $data['fee'], 'rating' => $data['rating'],
                'review_count' => $data['reviews'], 'bio' => $data['bio'],
                'languages' => ['Bangla', 'English'], 'next_available_at' => now()->addHours(3),
                'is_available' => true, 'is_verified' => true,
            ]);

            return $doctor;
        });

        $doctor = $doctorUsers->first();
        $appointment = Appointment::updateOrCreate(['public_id' => '01J9K9T4D8N7Q2R5S6V8W0X3Y4'], [
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'scheduled_at' => now()->addMinutes(20)->seconds(0),
            'duration_minutes' => 30,
            'status' => 'confirmed',
            'symptoms' => 'Recurring headaches in the afternoon and a general follow-up about sleep and hydration.',
            'consultation_fee' => 900,
            'platform_fee' => 49,
            'total_amount' => 949,
            'meeting_room' => 'medibridge-demo-samira-mahir-2026',
            'meeting_provider' => 'google_meet',
            'meeting_enabled_at' => null,
        ]);

        $payment = Payment::updateOrCreate(['appointment_id' => $appointment->id], [
            'patient_id' => $patient->id,
            'transaction_id' => 'MBDEMO202608020001',
            'gateway_session_id' => 'demo-session',
            'gateway_validation_id' => 'demo-validation',
            'amount' => 949,
            'currency' => 'BDT',
            'status' => 'paid',
            'risk_level' => 0,
            'card_type' => 'DEMO CARD',
            'gateway_response' => ['status' => 'VALIDATED', 'source' => 'database-seeder'],
            'validated_at' => now(),
        ]);

        LedgerEntry::updateOrCreate(['reference' => $payment->transaction_id.'-patient'], [
            'appointment_id' => $appointment->id, 'user_id' => $patient->id, 'type' => 'patient_payment',
            'amount' => -949, 'currency' => 'BDT', 'description' => 'Consultation payment',
        ]);
        LedgerEntry::updateOrCreate(['reference' => $payment->transaction_id.'-doctor'], [
            'appointment_id' => $appointment->id, 'user_id' => $doctor->id, 'type' => 'doctor_earning',
            'amount' => 900, 'currency' => 'BDT', 'description' => 'Consultation earning',
        ]);
        LedgerEntry::updateOrCreate(['reference' => $payment->transaction_id.'-platform'], [
            'appointment_id' => $appointment->id, 'user_id' => null, 'type' => 'platform_fee',
            'amount' => 49, 'currency' => 'BDT', 'description' => 'MediBridge service fee',
        ]);
    }
}
