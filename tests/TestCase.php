<?php

namespace Tests;

use App\Console\Commands\VirenCommand;
use App\Dienste\Virenpruefung;
use App\Models\Guardianship;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Support\Schuljahr;
use EduKSX\Core\Auth\StepUp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->bind(Virenpruefung::class, fn (): Virenpruefung => new class extends Virenpruefung
        {
            public function scan(string $content): ?string
            {
                return str_contains($content, VirenCommand::eicar()) ? 'Eicar-Test-Signature' : null;
            }
        });
        $this->withoutVite();   // Tests laufen ohne gebautes Frontend
    }

    /** @param  array<string, mixed>  $more */
    protected function user(string $role = 'guardian', array $more = []): User
    {
        $factory = User::factory();

        return ($role === 'student' ? $factory : $factory->withTwoFactor())->create(['role' => $role, 'name' => 'Test '.$role, ...$more]);
    }

    /** @param  list<User>  $teachers */
    protected function schoolClass(array $teachers = [], string $name = '5a'): SchoolClass
    {
        $class = SchoolClass::query()->create(['name' => $name, 'school_year' => Schuljahr::of(now())]);
        $class->teachers()->attach(array_map(fn (User $u): string => $u->id, $teachers), ['created_at' => now()]);

        return $class;
    }

    /** @param  array<string, mixed>  $more */
    protected function student(?SchoolClass $class = null, array $more = []): Student
    {
        return Student::query()->create(['first_name' => 'Mia', 'last_name' => 'Muster', 'school_class_id' => $class?->id, 'of_age_on' => today()->addYears(5)->toDateString(), ...$more]);
    }

    /** @param  array<string, mixed>  $more */
    protected function relate(User $user, Student $student, array $more = []): Guardianship
    {
        return Guardianship::query()->create(['user_id' => $user->id, 'student_id' => $student->id, 'can_view' => true, 'can_act' => true, ...$more]);
    }

    /** @return array<string, int> frische Bestätigung mit dem zweiten Faktor */
    protected function fresh(): array
    {
        return [StepUp::SESSION => now()->getTimestamp()];
    }
}
