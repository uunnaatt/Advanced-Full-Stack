<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Workshop6Test extends TestCase
{
    use RefreshDatabase;

    public function test_every_page_renders_in_the_tailwind_layout_without_old_css_classes(): void
    {
        $user = User::factory()->create();
        $course = $user->courses()->create($this->courseData());
        $student = Student::factory()->create();

        $pages = [
            '/courses', '/courses/create', "/courses/{$course->id}", "/courses/{$course->id}/edit",
            '/students', '/students/create', "/students/{$student->id}", "/students/{$student->id}/edit",
        ];

        $guestPages = ['/login', '/register'];

        foreach ($guestPages as $page) {
            $this->assertStyled($this->get($page));
        }

        $this->actingAs($user);

        foreach ($pages as $page) {
            $this->assertStyled($this->get($page));
        }
    }

    public function test_validation_errors_and_old_input_are_still_shown(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/courses/create')
            ->followingRedirects()
            ->post('/courses', $this->courseData(['name' => '', 'fee' => '123.45', 'difficulty' => 'Hard']))
            ->assertSee('The name field is required.')
            ->assertSee('text-red-600', false)
            ->assertSee('value="123.45"', false)
            ->assertSeeInOrder(['value="Hard"', 'selected'], false);

        $this->assertSame(0, Course::count());
    }

    public function test_success_alert_is_still_shown_after_creating_a_course(): void
    {
        $this->actingAs(User::factory()->create())
            ->followingRedirects()
            ->post('/courses', $this->courseData())
            ->assertSee('bg-green-50', false);

        $this->assertSame(1, Course::count());
    }

    private function assertStyled($response): void
    {
        $response->assertOk()
            ->assertSee('min-h-screen', false)
            ->assertSee('name="viewport"', false)
            ->assertDontSee('css/app.css', false)
            ->assertDontSee('class="btn', false)
            ->assertDontSee('form-group', false);
    }

    private function courseData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Laravel Basics', 'description' => 'Intro course', 'duration' => 8,
            'fee' => 100, 'difficulty' => 'Easy', 'is_active' => 1,
        ], $overrides);
    }
}
