<?php

namespace Tests\Feature;

use App\Enums\DiscountType;
use App\Enums\FeeKind;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Models\ClassBatch;
use App\Models\Commission;
use App\Models\Enrollment;
use App\Models\PlatformSetting;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstituteOperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_class_fees_create_a_platform_commission_and_other_fees_do_not(): void
    {
        PlatformSetting::factory()->create(['commission_percent' => '8.00']);
        [$owner] = $this->desk();

        $student = Student::factory()->create(['tenant_id' => $owner->tenant_id]);
        $class = ClassBatch::factory()->create(['tenant_id' => $owner->tenant_id, 'fee_amount' => '1000.00']);
        $enrollment = Enrollment::factory()->create([
            'tenant_id' => $owner->tenant_id,
            'student_id' => $student->id,
            'class_batch_id' => $class->id,
        ]);

        $this->actingAs($owner, 'sanctum')->postJson('/api/payments', [
            'student_id' => $student->id,
            'enrollment_id' => $enrollment->id,
            'fee_kind' => FeeKind::ClassFee->value,
            'amount' => 1000,
            'method' => PaymentMethod::Cash->value,
        ])->assertCreated();

        $commission = app(TenantContext::class)->unscoped(fn () => Commission::query()->first());
        $this->assertNotNull($commission);
        $this->assertSame('80.00', $commission->commission_amount);
        $this->assertSame('8.00', $commission->percent);

        PlatformSetting::query()->first()->update(['commission_percent' => '10.00']);

        $this->actingAs($owner, 'sanctum')->postJson('/api/payments', [
            'student_id' => $student->id,
            'enrollment_id' => $enrollment->id,
            'fee_kind' => FeeKind::ClassFee->value,
            'amount' => 1000,
            'method' => PaymentMethod::Cash->value,
        ])->assertCreated();

        $latest = app(TenantContext::class)->unscoped(fn () => Commission::query()->latest('id')->first());
        $this->assertSame('100.00', $latest->commission_amount);

        $this->actingAs($owner, 'sanctum')->postJson('/api/payments', [
            'student_id' => $student->id,
            'fee_kind' => FeeKind::Tute->value,
            'amount' => 500,
            'method' => PaymentMethod::Cash->value,
        ])->assertCreated();

        $this->assertSame(2, app(TenantContext::class)->unscoped(fn () => Commission::query()->count()));
    }

    public function test_scanning_a_class_card_records_attendance_once_per_day(): void
    {
        [$owner] = $this->desk();
        $student = Student::factory()->create(['tenant_id' => $owner->tenant_id]);
        $class = ClassBatch::factory()->create(['tenant_id' => $owner->tenant_id]);
        $enrollment = Enrollment::factory()->create([
            'tenant_id' => $owner->tenant_id,
            'student_id' => $student->id,
            'class_batch_id' => $class->id,
            'qr_token' => 'brightmind-card',
        ]);

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/attendance', ['token' => 'brightmind-card'])
            ->assertSuccessful()
            ->assertJsonPath('already_recorded', false)
            ->assertJsonPath('data.student.full_name', $student->full_name);

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/attendance', ['token' => 'brightmind-card'])
            ->assertSuccessful()
            ->assertJsonPath('already_recorded', true);

        $count = app(TenantContext::class)->unscoped(fn () => $enrollment->attendances()->count());
        $this->assertSame(1, $count);
    }

    public function test_registering_a_student_assigns_an_admission_number_when_the_form_omits_one(): void
    {
        $tenant = Tenant::factory()->create(['slug' => 'brightmind']);
        $owner = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => UserRole::Owner,
        ]);

        $this->actingAs($owner, 'sanctum')->postJson('/api/students', [
            'full_name' => 'Umayantha Adikarinayake',
            'grade' => 'Grade 9',
            'school' => 'Vidyartha Collage Kandy',
            'phone' => '0711708399',
            'parent_name' => 'Rasika',
            'parent_phone' => '0812304794',
            'notes' => 'Half card, sibling discount, transport.',
        ])->assertSuccessful()
            ->assertJsonPath('data.admission_number', 'BRI-0001')
            ->assertJsonPath('data.full_name', 'Umayantha Adikarinayake');

        $this->assertDatabaseHas('students', [
            'tenant_id' => $tenant->id,
            'admission_number' => 'BRI-0001',
            'phone' => '94711708399',
            'parent_phone' => '94812304794',
        ]);
    }

    public function test_a_cashier_cannot_open_a_new_class(): void
    {
        [, $cashier] = $this->desk();

        $this->actingAs($cashier, 'sanctum')->postJson('/api/classes', [
            'name' => 'A/L Chemistry',
            'subject' => 'Chemistry',
            'grade' => 'A/L',
            'fee_amount' => 4000,
            'fee_cadence' => 'monthly',
            'schedule_days' => ['sat'],
            'start_time' => '09:00',
        ])->assertForbidden();
    }

    public function test_whatsapp_links_use_a_sri_lankan_number(): void
    {
        [$owner] = $this->desk();
        $student = Student::factory()->create([
            'tenant_id' => $owner->tenant_id,
            'full_name' => 'Senura Abeysekara',
            'parent_phone' => '0771234567',
        ]);
        $class = ClassBatch::factory()->create([
            'tenant_id' => $owner->tenant_id,
            'name' => 'O/L Combined Maths',
        ]);
        Enrollment::factory()->create([
            'tenant_id' => $owner->tenant_id,
            'student_id' => $student->id,
            'class_batch_id' => $class->id,
            'discount_type' => DiscountType::None,
        ]);

        $response = $this->actingAs($owner, 'sanctum')->postJson('/api/messages/whatsapp', [
            'class_batch_id' => $class->id,
            'message' => 'Hello {parent}, {name} has {class} at {institute}.',
        ]);

        $response->assertOk();
        $url = $response->json('links.0.url');
        $this->assertStringStartsWith('https://wa.me/94771234567?text=', $url);
        $this->assertStringContainsString('Senura', urldecode($url));
    }

    public function test_a_parent_can_open_the_portal_without_signing_in(): void
    {
        [$owner] = $this->desk();
        $student = Student::factory()->create([
            'tenant_id' => $owner->tenant_id,
            'full_name' => 'Thisuri Gunasekara',
            'portal_token' => 'parent-link-token',
        ]);

        $this->getJson('/api/portal/parent-link-token')
            ->assertOk()
            ->assertJsonPath('student.full_name', $student->full_name)
            ->assertJsonMissingPath('classes.0.qr_token');
    }

    /**
     * @return array{0: User, 1: User}
     */
    private function desk(): array
    {
        $tenant = Tenant::factory()->create();
        $owner = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => UserRole::Owner,
        ]);
        $cashier = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => UserRole::Cashier,
        ]);

        return [$owner, $cashier];
    }
}
