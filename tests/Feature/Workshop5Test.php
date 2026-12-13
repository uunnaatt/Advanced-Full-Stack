<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Workshop5Test extends TestCase
{
    use RefreshDatabase;

    private function course(User $owner, string $name): void
    {
        $owner->courses()->create([
            'name' => $name, 'description' => 'x', 'duration' => 4,
            'fee' => 100, 'difficulty' => 'Easy', 'is_active' => 1,
        ]);
    }

    // ---- Course search ----

    public function test_course_page_loads_with_search_box(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/courses')->assertOk()
            ->assertSee('id="course-search"', false)
            ->assertSee('id="course-results"', false);
    }

    public function test_search_route_is_not_treated_as_a_course_id(): void
    {
        $this->actingAs(User::factory()->create())
            ->getJson('/courses/search')->assertOk()->assertJsonStructure(['courses']);
    }

    public function test_search_returns_matching_courses_only(): void
    {
        $user = User::factory()->create();
        $this->course($user, 'Laravel Basics');
        $this->course($user, 'Advanced Laravel');
        $this->course($user, 'React Intro');

        $names = $this->actingAs($user)->getJson('/courses/search?search=laravel')
            ->assertOk()->json('courses.*.name');

        $this->assertEqualsCanonicalizing(['Laravel Basics', 'Advanced Laravel'], $names);
    }

    public function test_search_with_no_match_returns_empty_list(): void
    {
        $user = User::factory()->create();
        $this->course($user, 'Laravel Basics');

        $this->actingAs($user)->getJson('/courses/search?search=zzz')
            ->assertOk()->assertExactJson(['courses' => []]);
    }

    public function test_empty_search_returns_all_own_courses(): void
    {
        $user = User::factory()->create();
        $this->course($user, 'A');
        $this->course($user, 'B');

        $this->actingAs($user)->getJson('/courses/search?search=')
            ->assertOk()->assertJsonCount(2, 'courses');
    }

    public function test_normal_user_cannot_search_another_users_courses(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $this->course($alice, 'Laravel Basics');
        $this->course($bob, 'Laravel Pro');

        $names = $this->actingAs($bob)->getJson('/courses/search?search=laravel')->json('courses.*.name');

        $this->assertSame(['Laravel Pro'], $names);
    }

    public function test_admin_can_search_all_courses(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->course(User::factory()->create(), 'Laravel Basics');
        $this->course(User::factory()->create(), 'Laravel Pro');

        $this->actingAs($admin)->getJson('/courses/search?search=laravel')
            ->assertOk()->assertJsonCount(2, 'courses');
    }

    public function test_guest_cannot_use_course_search(): void
    {
        $this->getJson('/courses/search?search=a')->assertUnauthorized();
    }

    // ---- Student pagination & search ----

    public function test_student_index_returns_view_without_students(): void
    {
        $students = Student::factory()->count(3)->create();

        $response = $this->actingAs(User::factory()->create())->get('/students')->assertOk()
            ->assertSee('id="student-table-body"', false)
            ->assertSee('id="student-search"', false)
            ->assertSee('id="student-previous"', false)
            ->assertSee('id="student-next"', false);

        foreach ($students as $student) {
            $response->assertDontSee($student->email);
        }
    }

    public function test_first_page_of_student_data(): void
    {
        Student::factory()->count(47)->create();

        $this->actingAs(User::factory()->create())->getJson('/students/data?page=1')
            ->assertOk()
            ->assertJsonCount(10, 'students')
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('last_page', 5)
            ->assertJsonPath('students.0.id', Student::orderBy('id')->first()->id);
    }

    public function test_next_and_last_pages(): void
    {
        Student::factory()->count(47)->create();
        $user = User::factory()->create();

        $this->actingAs($user)->getJson('/students/data?page=2')
            ->assertJsonCount(10, 'students')->assertJsonPath('current_page', 2);

        $this->actingAs($user)->getJson('/students/data?page=5')
            ->assertJsonCount(7, 'students')->assertJsonPath('current_page', 5);
    }

    public function test_out_of_range_page_is_clamped(): void
    {
        Student::factory()->count(12)->create();
        $user = User::factory()->create();

        $this->actingAs($user)->getJson('/students/data?page=99')->assertJsonPath('current_page', 2);
        $this->actingAs($user)->getJson('/students/data?page=-3')->assertJsonPath('current_page', 1);
    }

    public function test_student_search_filters_and_paginates(): void
    {
        Student::factory()->count(20)
            ->sequence(fn ($s) => ['name' => "Other {$s->index}", 'email' => "other{$s->index}@example.com"])->create();
        Student::factory()->count(12)
            ->sequence(fn ($s) => ['name' => "John Doe {$s->index}", 'email' => "jd{$s->index}@example.com"])->create();

        $user = User::factory()->create();

        $this->actingAs($user)->getJson('/students/data?search=john&page=1')
            ->assertJsonCount(10, 'students')
            ->assertJsonPath('last_page', 2)
            ->assertJsonPath('total', 12);

        $this->actingAs($user)->getJson('/students/data?search=john&page=2')
            ->assertJsonCount(2, 'students');
    }

    public function test_student_search_no_results(): void
    {
        Student::factory()->count(5)->create();

        $this->actingAs(User::factory()->create())->getJson('/students/data?search=no-such-student-xyz')
            ->assertJsonCount(0, 'students')
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('last_page', 1);
    }

    public function test_guest_cannot_load_student_data(): void
    {
        $this->getJson('/students/data')->assertUnauthorized();
    }
}
