<?php

namespace Tests\Feature;

use App\Fine;
use App\FineStatus;
use App\Sticker;
use App\User;
use App\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CampusGuardWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_registration_opens_the_student_dashboard(): void
    {
        $password = 'local-test-student-password';

        $this->post(route('register'), [
            'user_type' => 'student',
            'name' => 'Test Student',
            'email' => 'student@example.test',
            'matric_number' => 'STUDENT-100',
            'password' => $password,
            'password_confirmation' => $password,
        ])->assertRedirect(route('student.dashboard'));

        $this->get(route('student.dashboard'))->assertOk();
        $this->get(route('nfc.write'))->assertForbidden();
    }

    public function test_staff_can_approve_a_sticker_and_record_a_fine(): void
    {
        $student = User::factory()->create();
        $password = 'local-test-staff-password';
        $staff = User::factory()->create([
            'matric_number' => null,
            'staff_id' => 'STAFF-100',
            'password' => Hash::make($password),
        ]);

        Vehicle::create([
            'vehiclePlateNum' => 'TEST 100',
            'vehicle_type' => 'car',
            'vehicle_brand' => 'Test Make',
            'sticker_date' => today()->toDateString(),
            'vehicle_color' => 'Blue',
            'roadtax_date' => today()->addYear()->toDateString(),
            'student_matricNumber' => $student->matric_number,
        ]);
        $sticker = Sticker::create([
            'unique_id' => 'ARAU-00100',
            'student_matricNumber' => $student->matric_number,
            'requested_date' => today()->toDateString(),
            'status_sticker' => Sticker::STATUS_REQUESTED,
        ]);

        $this->post(route('login'), ['identifier' => $staff->staff_id, 'password' => $password])
            ->assertRedirect(route('police.dashboard'));
        $this->get(route('police.dashboard'))->assertOk();
        $this->get(route('nfc.scan'))->assertOk();
        $this->get(route('nfc.write'))->assertOk();

        $this->post(route('police.stickers.approve', $sticker->unique_id))
            ->assertRedirect(route('police.stickers.index'));
        $this->assertSame(Sticker::STATUS_APPROVED, $sticker->fresh()->status_sticker);

        $this->postJson(route('fines.scan'), ['sticker_id' => $sticker->unique_id])
            ->assertOk()
            ->assertJsonPath('data.student_matricNum', $student->matric_number);

        $selection = [
            'sticker_id' => $sticker->unique_id,
            'student_matricNum' => $student->matric_number,
        ];
        $this->get(route('fines.create', $selection))->assertOk();
        $this->post(route('fines.store'), $selection + [
            'fine_date' => today()->toDateString(),
            'fine_time' => '10:30',
            'location' => 'Test parking lot',
            'kesalahan' => ['Parking violation'],
            'di_kunci_di_saman' => 'Saman',
            'dikompaun' => 'Tidak',
        ])->assertRedirect(route('fines.index'));

        $fine = Fine::sole();
        $this->assertSame('TEST 100', $fine->vehiclePlateNum);
        $this->assertSame(['Parking violation'], FineStatus::sole()->kesalahan);
        $this->get(route('fines.edit', $fine))->assertOk();

        $this->actingAs($student)->get(route('fine_status.index'))->assertOk();
    }
}
