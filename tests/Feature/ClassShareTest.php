<?php

namespace Tests\Feature;

use App\Enums\ClassFormat;
use App\Enums\FeeKind;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Models\ClassBatch;
use App\Models\Enrollment;
use App\Models\FeeShare;
use App\Models\PlatformSetting;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClassShareTest extends TestCase
{
    use RefreshDatabase;

    public function test_one_teacher_earns_a_different_percentage_from_hall_and_group_classes(): void
    {
        PlatformSetting::factory()->create(['commission_percent' => '8.00']);
        [$owner, $teacher] = $this->desk();
        $student = Student::factory()->create(['tenant_id' => $owner->tenant_id]);

        $hall = ClassBatch::factory()->create([
            'tenant_id' => $owner->tenant_id,
            'teacher_id' => $teacher->id,
            'name' => 'O/L Combined Maths',
            'grade' => 'O/L',
            'format' => ClassFormat::Hall,
            'teacher_percent' => '60.00',
            'institute_percent' => '40.00',
            'fee_amount' => '1000.00',
        ]);
        $group = ClassBatch::factory()->create([
            'tenant_id' => $owner->tenant_id,
            'teacher_id' => $teacher->id,
            'name' => 'Grade 9 English',
            'grade' => 'Grade 9',
            'format' => ClassFormat::Group,
            'teacher_percent' => '75.00',
            'institute_percent' => '25.00',
            'fee_amount' => '2000.00',
        ]);

        $hallCard = Enrollment::factory()->create([
            'tenant_id' => $owner->tenant_id,
            'student_id' => $student->id,
            'class_batch_id' => $hall->id,
        ]);
        $groupCard = Enrollment::factory()->create([
            'tenant_id' => $owner->tenant_id,
            'student_id' => $student->id,
            'class_batch_id' => $group->id,
        ]);

        $this->actingAs($owner, 'sanctum')->postJson('/api/payments', [
            'student_id' => $student->id,
            'enrollment_id' => $hallCard->id,
            'fee_kind' => FeeKind::ClassFee->value,
            'amount' => 1000,
            'method' => PaymentMethod::Cash->value,
        ])->assertCreated()
            ->assertJsonPath('data.share.teacher_amount', '600.00')
            ->assertJsonPath('data.share.institute_amount', '400.00')
            ->assertJsonPath('data.share.platform_amount', '80.00')
            ->assertJsonPath('data.share.institute_net', '320.00');

        $this->actingAs($owner, 'sanctum')->postJson('/api/payments', [
            'student_id' => $student->id,
            'enrollment_id' => $groupCard->id,
            'fee_kind' => FeeKind::ClassFee->value,
            'amount' => 2000,
            'method' => PaymentMethod::Cash->value,
        ])->assertCreated()
            ->assertJsonPath('data.share.teacher_amount', '1500.00')
            ->assertJsonPath('data.share.institute_amount', '500.00')
            ->assertJsonPath('data.share.platform_amount', '160.00')
            ->assertJsonPath('data.share.institute_net', '340.00');

        $this->actingAs($owner, 'sanctum')->postJson('/api/payouts/preview', [
            'teacher_id' => $teacher->id,
            'period_start' => now()->startOfMonth()->toDateString(),
            'period_end' => now()->toDateString(),
        ])->assertOk()
            ->assertJsonPath('collected_amount', '3000.00')
            ->assertJsonPath('payout_amount', '2100.00')
            ->assertJsonPath('institute_net', '660.00')
            ->assertJsonPath('platform_amount', '240.00')
            ->assertJsonPath('classes.0.name', 'Grade 9 English')
            ->assertJsonPath('classes.0.format', 'group')
            ->assertJsonPath('classes.1.name', 'O/L Combined Maths')
            ->assertJsonPath('classes.1.format', 'hall');
    }

    public function test_a_later_platform_rate_is_taken_from_the_institute_share(): void
    {
        PlatformSetting::factory()->create(['commission_percent' => '8.00']);
        [$owner] = $this->desk();
        $student = Student::factory()->create(['tenant_id' => $owner->tenant_id]);
        $class = ClassBatch::factory()->create([
            'tenant_id' => $owner->tenant_id,
            'teacher_percent' => '60.00',
            'institute_percent' => '40.00',
        ]);
        $enrollment = Enrollment::factory()->create([
            'tenant_id' => $owner->tenant_id,
            'student_id' => $student->id,
            'class_batch_id' => $class->id,
        ]);

        $payload = [
            'student_id' => $student->id,
            'enrollment_id' => $enrollment->id,
            'fee_kind' => FeeKind::ClassFee->value,
            'amount' => 1000,
            'method' => PaymentMethod::Cash->value,
        ];

        $this->actingAs($owner, 'sanctum')->postJson('/api/payments', $payload)->assertCreated();
        PlatformSetting::query()->first()->update(['commission_percent' => '10.00']);
        $this->actingAs($owner, 'sanctum')->postJson('/api/payments', $payload)
            ->assertCreated()
            ->assertJsonPath('data.share.teacher_amount', '600.00')
            ->assertJsonPath('data.share.platform_amount', '100.00')
            ->assertJsonPath('data.share.institute_net', '300.00');

        $first = app(TenantContext::class)->unscoped(fn () => FeeShare::query()->oldest('id')->first());
        $this->assertSame('80.00', $first->platform_amount);
        $this->assertSame('320.00', $first->institute_net);
    }

    public function test_class_percentages_must_add_up_and_cover_the_platform_fee(): void
    {
        PlatformSetting::factory()->create(['commission_percent' => '8.00']);
        [$owner, $teacher] = $this->desk();

        $this->actingAs($owner, 'sanctum')->postJson('/api/classes', $this->classPayload($teacher, '70', '20'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('teacher_percent');

        $this->actingAs($owner, 'sanctum')->postJson('/api/classes', $this->classPayload($teacher, '95', '5'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('institute_percent');

        $this->actingAs($owner, 'sanctum')->postJson('/api/classes', $this->classPayload($teacher, '60', '40'))
            ->assertCreated()
            ->assertJsonPath('data.format', 'hall')
            ->assertJsonPath('data.teacher_percent', '60.00')
            ->assertJsonPath('data.institute_percent', '40.00');
    }

    public function test_tute_fees_stay_with_the_institute_and_are_not_split(): void
    {
        PlatformSetting::factory()->create(['commission_percent' => '8.00']);
        [$owner] = $this->desk();
        $student = Student::factory()->create(['tenant_id' => $owner->tenant_id]);

        $this->actingAs($owner, 'sanctum')->postJson('/api/payments', [
            'student_id' => $student->id,
            'fee_kind' => FeeKind::Tute->value,
            'amount' => 800,
            'method' => PaymentMethod::Cash->value,
        ])->assertCreated()
            ->assertJsonPath('data.share', null);

        $this->assertSame(0, app(TenantContext::class)->unscoped(fn () => FeeShare::query()->count()));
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
        $teacher = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => UserRole::Teacher,
        ]);

        return [$owner, $teacher];
    }

    /**
     * @return array<string, mixed>
     */
    private function classPayload(User $teacher, string $teacherPercent, string $institutePercent): array
    {
        return [
            'name' => 'A/L Chemistry',
            'subject' => 'Chemistry',
            'grade' => 'A/L',
            'format' => ClassFormat::Hall->value,
            'teacher_id' => $teacher->id,
            'fee_amount' => 4000,
            'fee_cadence' => 'monthly',
            'teacher_percent' => $teacherPercent,
            'institute_percent' => $institutePercent,
            'schedule_days' => ['sat'],
            'start_time' => '09:00',
        ];
    }
}
