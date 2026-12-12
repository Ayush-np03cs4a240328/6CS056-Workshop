<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_search_courses(): void
    {
        $response = $this->get(route('courses.search', ['search' => 'Laravel']));

        $response->assertRedirect(route('login'));
    }

    public function test_course_page_renders_search_input_and_csrf_meta(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('courses.index'));

        $response->assertOk()
            ->assertSee('id="course-search"', false)
            ->assertSee('id="course-results"', false)
            ->assertSee('name="csrf-token"', false);
    }

    public function test_normal_user_can_search_only_their_own_courses(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $matchingCourse = $this->createCourse($owner, 'Laravel Fundamentals');
        $this->createCourse($owner, 'Python Basics');
        $this->createCourse($otherUser, 'Laravel Advanced');

        $response = $this->actingAs($owner)->getJson(route('courses.search', ['search' => 'Laravel']));

        $response->assertOk()
            ->assertJsonCount(1)
            ->assertJsonFragment(['id' => $matchingCourse->id, 'name' => 'Laravel Fundamentals'])
            ->assertJsonMissing(['name' => 'Laravel Advanced'])
            ->assertJsonMissing(['name' => 'Python Basics']);
    }

    public function test_clearing_course_search_returns_all_user_courses(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $this->createCourse($owner, 'Laravel Fundamentals');
        $this->createCourse($owner, 'Python Basics');
        $this->createCourse($otherUser, 'Other Course');

        $response = $this->actingAs($owner)->getJson(route('courses.search', ['search' => '']));

        $response->assertOk()
            ->assertJsonCount(2)
            ->assertJsonMissing(['name' => 'Other Course']);
    }

    public function test_admin_user_can_search_all_courses(): void
    {
        $admin = User::factory()->create();
        $admin->role = 'admin';
        $admin->save();

        $userA = User::factory()->create(['name' => 'Alice']);
        $userB = User::factory()->create(['name' => 'Bob']);

        $this->createCourse($userA, 'Laravel Basics');
        $this->createCourse($userB, 'Laravel Mastery');
        $this->createCourse($userB, 'React Basics');

        $response = $this->actingAs($admin)->getJson(route('courses.search', ['search' => 'Laravel']));

        $response->assertOk()
            ->assertJsonCount(2)
            ->assertJsonFragment(['name' => 'Laravel Basics'])
            ->assertJsonFragment(['name' => 'Laravel Mastery'])
            ->assertJsonMissing(['name' => 'React Basics']);
    }

    private function createCourse(User $user, string $name): Course
    {
        return $user->courses()->create([
            'name' => $name,
            'description' => 'Course description',
            'duration' => 8,
            'fee' => 1500.00,
            'difficulty' => 'Medium',
            'is_active' => true,
        ]);
    }
}
