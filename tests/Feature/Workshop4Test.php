<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Workshop4Test extends TestCase
{
    use RefreshDatabase;

    private function courseData(array $overrides = []): array
    {
        return array_merge([
            'name'        => 'Laravel Basics',
            'description' => 'Intro course',
            'duration'    => 4,
            'fee'         => 199.99,
            'difficulty'  => 'Easy',
            'is_active'   => 1,
        ], $overrides);
    }

    private function makeUser(string $role = 'user'): User
    {
        return User::factory()->create(['role' => $role, 'password' => 'Password123']);
    }

    // 1. Register successfully
    public function test_register_successfully(): void
    {
        $this->post('/register', [
            'name' => 'Alice',
            'email' => 'alice@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])->assertRedirect(route('courses.index'));

        $this->assertDatabaseHas('users', ['email' => 'alice@example.com']);
        $this->assertAuthenticated();
    }

    // 2. Registration validation
    public function test_registration_validation(): void
    {
        $this->makeUser()->update(['email' => 'taken@example.com']);

        $this->post('/register', ['name' => 'X', 'email' => 'taken@example.com',
            'password' => 'Password123', 'password_confirmation' => 'Password123'])
            ->assertSessionHasErrors('email');

        $this->post('/register', ['name' => 'X', 'email' => 'not-an-email',
            'password' => 'Password123', 'password_confirmation' => 'Password123'])
            ->assertSessionHasErrors('email');

        $this->post('/register', [])
            ->assertSessionHasErrors(['name', 'email', 'password']);

        $this->post('/register', ['name' => 'X', 'email' => 'x@example.com',
            'password' => 'Password123', 'password_confirmation' => 'Different123'])
            ->assertSessionHasErrors('password');

        $this->assertGuest();
    }

    // 3. Default role (and role=admin is ignored)
    public function test_default_role_is_user_and_admin_cannot_be_self_assigned(): void
    {
        $this->post('/register', [
            'name' => 'Mallory',
            'email' => 'mallory@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'role' => 'admin',
        ]);

        $this->assertSame('user', User::where('email', 'mallory@example.com')->value('role'));
    }

    // 4. Login successfully
    public function test_login_successfully(): void
    {
        $user = $this->makeUser();

        $this->post('/login', ['email' => $user->email, 'password' => 'Password123'])
            ->assertRedirect(route('courses.index'));

        $this->assertAuthenticatedAs($user);
    }

    // 5. Invalid login (same generic message for wrong password and unknown email)
    public function test_invalid_login_is_rejected(): void
    {
        $user = $this->makeUser();
        $msg = 'The provided credentials do not match our records.';

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertSessionHasErrors(['email' => $msg]);

        $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'wrong'])
            ->assertSessionHasErrors(['email' => $msg]);

        $this->assertGuest();
    }

    // 6. Protected routes
    public function test_guests_cannot_access_courses_or_students(): void
    {
        foreach (['/courses', '/courses/create', '/students', '/students/create'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
        $this->post('/courses', $this->courseData())->assertRedirect(route('login'));
        $this->assertDatabaseCount('courses', 0);
    }

    // 7. Logout successfully
    public function test_logout_blocks_protected_pages(): void
    {
        $this->actingAs($this->makeUser())->get('/courses')->assertOk();

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();

        $this->get('/courses')->assertRedirect(route('login'));
    }

    public function test_logout_requires_post(): void
    {
        $this->actingAs($this->makeUser())->get('/logout')->assertStatus(405);
    }

    // 8. Session is regenerated on login
    public function test_session_is_regenerated_on_login(): void
    {
        $user = $this->makeUser();
        $this->startSession();
        $before = session()->getId();

        $this->post('/login', ['email' => $user->email, 'password' => 'Password123']);

        $this->assertNotSame($before, session()->getId());
    }

    // 9. Password security
    public function test_passwords_are_hashed(): void
    {
        $this->post('/register', [
            'name' => 'Bob',
            'email' => 'bob@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ]);

        $stored = User::where('email', 'bob@example.com')->first()->getAttributes()['password'];
        $this->assertNotSame('Password123', $stored);
        $this->assertTrue(Hash::check('Password123', $stored));
    }

    // 10. Owner isolation
    public function test_user_cannot_access_another_users_course(): void
    {
        $owner = $this->makeUser();
        $other = $this->makeUser();
        $course = $owner->courses()->create($this->courseData());

        $this->actingAs($other);
        $this->get("/courses/{$course->id}")->assertForbidden();
        $this->get("/courses/{$course->id}/edit")->assertForbidden();
        $this->put("/courses/{$course->id}", $this->courseData(['name' => 'Hacked']))->assertForbidden();
        $this->delete("/courses/{$course->id}")->assertForbidden();
        $this->get('/courses')->assertDontSee('Laravel Basics');

        $this->assertDatabaseHas('courses', ['id' => $course->id, 'name' => 'Laravel Basics']);
    }

    public function test_owner_can_manage_own_course(): void
    {
        $owner = $this->makeUser();
        $course = $owner->courses()->create($this->courseData());

        $this->actingAs($owner);
        $this->get('/courses')->assertSee('Laravel Basics');
        $this->get("/courses/{$course->id}")->assertOk();
        $this->get("/courses/{$course->id}/edit")->assertOk();
        $this->put("/courses/{$course->id}", $this->courseData(['name' => 'Renamed']))->assertRedirect();
        $this->delete("/courses/{$course->id}")->assertRedirect(route('courses.index'));
        $this->assertDatabaseCount('courses', 0);
    }

    // 11. Admin has all access
    public function test_admin_can_manage_every_users_courses(): void
    {
        $this->seed(AdminSeeder::class);
        $admin = User::where('email', 'admin@example.com')->first();
        $this->assertSame('admin', $admin->role);

        $course = $this->makeUser()->courses()->create($this->courseData());

        $this->actingAs($admin);
        $this->get('/courses')->assertSee('Laravel Basics');
        $this->get("/courses/{$course->id}")->assertOk();
        $this->get("/courses/{$course->id}/edit")->assertOk();
        $this->put("/courses/{$course->id}", $this->courseData(['name' => 'Admin Edit']))->assertRedirect();
        $this->assertDatabaseHas('courses', ['id' => $course->id, 'name' => 'Admin Edit']);
        $this->delete("/courses/{$course->id}")->assertRedirect(route('courses.index'));
        $this->assertDatabaseCount('courses', 0);
    }

    // 12. Correct owner id set (user_id from request is ignored)
    public function test_course_is_saved_with_authenticated_users_id(): void
    {
        $user = $this->makeUser();
        $victim = $this->makeUser();

        $this->actingAs($user)
            ->post('/courses', $this->courseData(['user_id' => $victim->id]))
            ->assertRedirect(route('courses.index'));

        $this->assertSame($user->id, Course::first()->user_id);
    }

    // Students are shared by all registered users
    public function test_students_are_shared_between_users(): void
    {
        $student = Student::create([
            'name' => 'Sam', 'email' => 'sam@example.com', 'phone' => '123',
        ]);

        $this->actingAs($this->makeUser())->get("/students/{$student->id}")->assertOk();
        $this->actingAs($this->makeUser())->get("/students/{$student->id}/edit")->assertOk();
    }
}
