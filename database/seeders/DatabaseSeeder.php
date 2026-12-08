<?php

namespace Database\Seeders;

use App\Actions\RecordFeePayment;
use App\Enums\AttendanceMethod;
use App\Enums\ClassFormat;
use App\Enums\DiscountType;
use App\Enums\FeeCadence;
use App\Enums\FeeKind;
use App\Enums\PaymentMethod;
use App\Enums\TenantStatus;
use App\Enums\UserRole;
use App\Models\Attendance;
use App\Models\ClassBatch;
use App\Models\Enrollment;
use App\Models\PlatformSetting;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        PlatformSetting::query()->create([
            'onboarding_fee' => '25000.00',
            'commission_percent' => '8.00',
        ]);

        User::query()->create([
            'name' => 'Nadeesha Fernando',
            'email' => 'platform@einstitute.test',
            'phone' => '94770001122',
            'password' => 'password',
            'role' => UserRole::SuperAdmin,
            'status' => 'active',
        ]);

        $brightmind = $this->institute(
            name: 'BrightMind Tuition',
            slug: 'brightmind',
            city: 'Colombo',
            address: '48 Havelock Road, Colombo 05',
            phone: '94112580900',
            onboardingPaid: true,
        );

        $owner = $this->person($brightmind, 'Kasun Perera', 'owner@brightmind.test', UserRole::Owner, '94771110001');
        $cashier = $this->person($brightmind, 'Dilani Silva', 'cashier@brightmind.test', UserRole::Cashier, '94771110002');
        $nimasha = $this->person($brightmind, 'Nimasha Jayawardena', 'nimasha@brightmind.test', UserRole::Teacher, '94771110003');
        $ruwan = $this->person($brightmind, 'Ruwan Dias', 'ruwan@brightmind.test', UserRole::Teacher, '94771110004');

        $maths = $this->classBatch($brightmind, $nimasha, 'O/L Combined Maths', 'Combined Maths', 'O/L', ClassFormat::Hall, '60.00', '40.00', '3500.00', FeeCadence::Monthly, ['mon', 'wed', 'fri'], '16:00', '18:00', 'Hall A');
        $physics = $this->classBatch($brightmind, $ruwan, 'A/L Physics', 'Physics', 'A/L', ClassFormat::Hall, '65.00', '35.00', '5000.00', FeeCadence::Monthly, ['tue', 'thu', 'sat'], '08:00', '10:00', 'Lab 1');
        $english = $this->classBatch($brightmind, $nimasha, 'Grade 9 English', 'English', 'Grade 9', ClassFormat::Group, '75.00', '25.00', '2000.00', FeeCadence::PerSession, ['mon', 'sat'], '14:00', '16:00', 'Room 3');

        $senura = $this->student($brightmind, 'Senura Abeysekara', 'Kumari Abeysekara', '94772220001', 'O/L', 'Royal College');
        $thisuri = $this->student($brightmind, 'Thisuri Gunasekara', 'Malini Gunasekara', '94772220002', 'O/L', 'Visakha Vidyalaya', 'Half card approved by the owner.');
        $kavindu = $this->student($brightmind, 'Kavindu Perera', 'Chandana Perera', '94772220003', 'A/L', 'Ananda College');
        $sanduni = $this->student($brightmind, 'Sanduni Rathnayake', 'Ruwan Dias', '94771110004', 'A/L', 'Devi Balika Vidyalaya', 'Staff child. Free card.');
        $hirun = $this->student($brightmind, 'Hirun Fernando', 'Nayana Fernando', '94772220005', 'Grade 9', 'D.S. Senanayake College');
        $methuli = $this->student($brightmind, 'Methuli Jayasuriya', 'Ishara Jayasuriya', '94772220006', 'O/L', 'Musaeus College');

        $senuraMaths = $this->enroll($brightmind, $senura, $maths);
        $thisuriMaths = $this->enroll($brightmind, $thisuri, $maths, DiscountType::Half);
        $kavinduPhysics = $this->enroll($brightmind, $kavindu, $physics);
        $this->enroll($brightmind, $sanduni, $physics, DiscountType::Free);
        $hirunEnglish = $this->enroll($brightmind, $hirun, $english);
        $this->enroll($brightmind, $methuli, $maths);
        $methuliEnglish = $this->enroll($brightmind, $methuli, $english);

        app(TenantContext::class)->tenantId = $brightmind->id;

        $recorder = app(RecordFeePayment::class);
        $recorder->handle([
            'student_id' => $senura->id,
            'enrollment_id' => $senuraMaths->id,
            'fee_kind' => FeeKind::ClassFee->value,
            'amount' => '3500.00',
            'method' => PaymentMethod::Cash->value,
            'paid_on' => now()->subDays(2)->toDateString(),
        ], $cashier);
        $recorder->handle([
            'student_id' => $senura->id,
            'fee_kind' => FeeKind::Tute->value,
            'amount' => '800.00',
            'method' => PaymentMethod::Cash->value,
            'notes' => 'Combined Maths tute, December.',
            'paid_on' => now()->subDays(2)->toDateString(),
        ], $cashier);
        $recorder->handle([
            'student_id' => $kavindu->id,
            'enrollment_id' => $kavinduPhysics->id,
            'fee_kind' => FeeKind::ClassFee->value,
            'amount' => '5000.00',
            'method' => PaymentMethod::BankSlip->value,
            'reference' => 'BOC-883121',
            'paid_on' => now()->subDay()->toDateString(),
        ], $owner);
        $recorder->handle([
            'student_id' => $hirun->id,
            'enrollment_id' => $hirunEnglish->id,
            'fee_kind' => FeeKind::ClassFee->value,
            'amount' => '2000.00',
            'method' => PaymentMethod::Cash->value,
            'paid_on' => now()->toDateString(),
        ], $cashier);

        $this->mark($brightmind, $senuraMaths, $cashier, [6, 4, 1]);
        $this->mark($brightmind, $thisuriMaths, $cashier, [6, 4]);
        $this->mark($brightmind, $kavinduPhysics, $ruwan, [7, 5, 3, 0]);
        $this->mark($brightmind, $hirunEnglish, $nimasha, [2, 1]);
        $this->mark($brightmind, $methuliEnglish, $nimasha, [2]);

        app(TenantContext::class)->tenantId = null;

        $horizon = $this->institute(
            name: 'Horizon Classes',
            slug: 'horizon',
            city: 'Kandy',
            address: '12 Peradeniya Road, Kandy',
            phone: '94812233445',
            onboardingPaid: false,
        );
        $this->person($horizon, 'Fathima Rizwan', 'owner@horizon.test', UserRole::Owner, '94773330009');
        $this->student($horizon, 'Ishan Wickramasinghe', 'Priyantha Wickramasinghe', '94773330010', 'Grade 10', 'Trinity College');
    }

    private function institute(string $name, string $slug, string $city, string $address, string $phone, bool $onboardingPaid): Tenant
    {
        return Tenant::query()->create([
            'name' => $name,
            'slug' => $slug,
            'email' => 'hello@'.$slug.'.test',
            'phone' => $phone,
            'city' => $city,
            'address' => $address,
            'brand_color' => $slug === 'brightmind' ? '#2b88c4' : '#8f3d32',
            'status' => TenantStatus::Active,
            'onboarding_fee' => '25000.00',
            'onboarding_paid_at' => $onboardingPaid ? now()->subDays(12) : null,
            'onboarding_method' => $onboardingPaid ? PaymentMethod::BankSlip->value : null,
            'onboarding_reference' => $onboardingPaid ? 'SLIP-1044' : null,
        ]);
    }

    private function person(
        Tenant $tenant,
        string $name,
        string $email,
        UserRole $role,
        string $phone,
    ): User {
        return User::query()->create([
            'tenant_id' => $tenant->id,
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'password' => 'password',
            'role' => $role,
            'status' => 'active',
        ]);
    }

    /**
     * @param  list<string>  $days
     */
    private function classBatch(
        Tenant $tenant,
        User $teacher,
        string $name,
        string $subject,
        string $grade,
        ClassFormat $format,
        string $teacherPercent,
        string $institutePercent,
        string $fee,
        FeeCadence $cadence,
        array $days,
        string $start,
        string $end,
        string $location,
    ): ClassBatch {
        return ClassBatch::query()->create([
            'tenant_id' => $tenant->id,
            'teacher_id' => $teacher->id,
            'name' => $name,
            'subject' => $subject,
            'grade' => $grade,
            'format' => $format,
            'fee_amount' => $fee,
            'fee_cadence' => $cadence,
            'teacher_percent' => $teacherPercent,
            'institute_percent' => $institutePercent,
            'schedule_days' => $days,
            'start_time' => $start,
            'end_time' => $end,
            'location' => $location,
            'status' => 'active',
        ]);
    }

    private function student(Tenant $tenant, string $name, string $parent, string $phone, string $grade, string $school, ?string $notes = null): Student
    {
        app(TenantContext::class)->tenantId = $tenant->id;
        $sequence = Student::query()->count() + 1;

        return Student::query()->create([
            'tenant_id' => $tenant->id,
            'admission_number' => strtoupper(substr($tenant->slug, 0, 3)).'-'.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT),
            'full_name' => $name,
            'parent_name' => $parent,
            'parent_phone' => $phone,
            'grade' => $grade,
            'school' => $school,
            'status' => 'active',
            'portal_token' => Str::random(48),
            'notes' => $notes,
        ]);
    }

    private function enroll(Tenant $tenant, Student $student, ClassBatch $classBatch, DiscountType $discount = DiscountType::None): Enrollment
    {
        return Enrollment::query()->create([
            'tenant_id' => $tenant->id,
            'student_id' => $student->id,
            'class_batch_id' => $classBatch->id,
            'qr_token' => Str::lower(Str::random(32)),
            'status' => 'active',
            'discount_type' => $discount,
            'discount_value' => '0.00',
            'enrolled_on' => now()->startOfMonth()->toDateString(),
        ]);
    }

    /**
     * @param  list<int>  $daysAgo
     */
    private function mark(Tenant $tenant, Enrollment $enrollment, User $marker, array $daysAgo): void
    {
        foreach ($daysAgo as $days) {
            $date = now()->subDays($days)->toDateString();

            Attendance::query()->create([
                'tenant_id' => $tenant->id,
                'enrollment_id' => $enrollment->id,
                'class_batch_id' => $enrollment->class_batch_id,
                'student_id' => $enrollment->student_id,
                'marked_by' => $marker->id,
                'attended_on' => $date,
                'marked_at' => now()->subDays($days)->setTime(16, 5),
                'method' => AttendanceMethod::Qr,
            ]);
        }
    }
}
