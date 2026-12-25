<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\PatientRegister;
use App\Models\TestResult;
use App\Models\TestResultDetail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingAndResultTest extends TestCase
{
    use RefreshDatabase;

    private function patient(array $overrides = []): Patient
    {
        return Patient::create(array_merge([
            'nik' => '3201010101010001',
            'name' => 'Budi',
            'gender' => 'L',
            'phone' => '081234567890',
            'birth_place' => 'Bekasi',
            'birth_date' => '1990-01-01',
            'address' => 'Jl. Contoh No. 1',
        ], $overrides));
    }

    private function booking(Patient $patient, string $start, array $overrides = []): PatientRegister
    {
        return PatientRegister::create(array_merge([
            'patient_id' => $patient->id,
            'register_number' => 'P-AAAA1111',
            'status' => PatientRegister::ACCEPTED,
            'start_date' => $start,
            'end_date' => date('Y-m-d H:i:s', strtotime($start) + 25 * 60),
        ], $overrides));
    }

    private function labResult(PatientRegister $register): TestResult
    {
        $result = TestResult::create(['patient_register_id' => $register->id, 'result' => 'Negatif']);
        TestResultDetail::create([
            'test_result_id' => $result->id,
            'penanggung_jawab' => 'dr. Contoh',
            'pemeriksa' => 'Analis Contoh',
        ]);

        return $result;
    }

    private function newPatientForm(string $date, string $time): array
    {
        return [
            'nik' => '3201010101010002',
            'name' => 'Sari',
            'gender' => 'P',
            'phone' => '081234567891',
            'birth_place' => 'Bekasi',
            'birth_date' => '1995-05-05',
            'address' => 'Jl. Contoh No. 2',
            'start_date' => $date,
            'start_time' => $time,
        ];
    }

    public function test_lab_report_cannot_be_opened_with_a_sequential_id()
    {
        $result = $this->labResult($this->booking($this->patient(), '2026-10-14 08:00:00'));

        $this->get('/test-result/'.$result->id.'/export')->assertNotFound();
    }

    public function test_lab_report_opens_with_the_register_number()
    {
        $this->labResult($this->booking($this->patient(), '2026-10-14 08:00:00'));

        $this->get('/test-result/P-AAAA1111/export')->assertOk()->assertSee('Budi');
    }

    public function test_lab_report_is_not_found_before_a_result_exists()
    {
        $this->booking($this->patient(), '2026-10-14 08:00:00');

        $this->get('/test-result/P-AAAA1111/export')->assertNotFound();
    }

    public function test_patient_data_cannot_be_updated_by_id()
    {
        $patient = $this->patient();

        $this->put('/patient/'.$patient->id, ['name' => 'Diubah'] + $patient->toArray())->assertNotFound();
        $this->assertSame('Budi', $patient->fresh()->name);
    }

    public function test_patient_data_is_updated_by_nik()
    {
        $patient = $this->patient();
        $form = array_merge($patient->only(['nik', 'gender', 'phone', 'birth_place', 'birth_date', 'address']), ['name' => 'Budi Santoso']);

        $this->put('/patient/'.$patient->nik, $form)->assertRedirect();
        $this->assertSame('Budi Santoso', $patient->fresh()->name);
    }

    public function test_booking_check_page_shows_the_schedule_and_qr_code()
    {
        $this->booking($this->patient(), '2026-10-14 08:00:00');

        $this->get('/check-patient-register/P-AAAA1111')
            ->assertOk()
            ->assertSee('08:00:00 s.d 08:25:00')
            ->assertSee('data:image/svg+xml;base64,', false);
    }

    public function test_overlapping_slot_is_taken_but_back_to_back_slot_is_free()
    {
        $this->booking($this->patient(), '2026-10-14 08:00:00');
        $register = new PatientRegister;

        $this->assertNotNull($register->is_date_exist(['start_date' => '2026-10-14 08:10:00', 'end_date' => '2026-10-14 08:35:00']));
        $this->assertNull($register->is_date_exist(['start_date' => '2026-10-14 08:25:00', 'end_date' => '2026-10-14 08:50:00']));
        $this->assertNull($register->is_date_exist(['start_date' => '2026-10-14 07:35:00', 'end_date' => '2026-10-14 08:00:00']));
    }

    public function test_rejected_booking_does_not_hold_the_slot()
    {
        $this->booking($this->patient(), '2026-10-14 08:00:00', ['status' => PatientRegister::REJECTED]);

        $this->assertNull((new PatientRegister)->is_date_exist(['start_date' => '2026-10-14 08:10:00', 'end_date' => '2026-10-14 08:35:00']));
    }

    public function test_rejected_new_booking_leaves_no_patient_behind()
    {
        $this->booking($this->patient(), '2026-10-14 08:00:00');

        $this->post('/patient-register', $this->newPatientForm('2026-10-14', '08:10'))->assertOk();

        $this->assertDatabaseMissing('patients', ['nik' => '3201010101010002']);
    }

    public function test_new_booking_creates_patient_and_registration()
    {
        $this->post('/patient-register', $this->newPatientForm('2026-10-14', '09:00'))->assertRedirect();

        $patient = Patient::where('nik', '3201010101010002')->firstOrFail();
        $this->assertSame(1, $patient->patientRegisters()->count());
    }
}
