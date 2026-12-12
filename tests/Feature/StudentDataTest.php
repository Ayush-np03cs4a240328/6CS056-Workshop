<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_student_data(): void
    {
        $response = $this->get(route('students.data'));

        $response->assertRedirect(route('login'));
    }

    public function test_student_index_renders_view_without_embedding_student_records(): void
    {
        $user = User::factory()->create();
        $student = Student::create([
            'name' => 'Unique Student Name',
            'email' => 'unique@example.com',
            'phone' => '9800000000',
        ]);

        $response = $this->actingAs($user)->get(route('students.index'));

        $response->assertOk()
            ->assertSee('id="student-search"', false)
            ->assertSee('id="student-table-body"', false)
            ->assertSee('id="student-previous"', false)
            ->assertSee('id="student-next"', false)
            ->assertSee('id="student-page"', false)
            ->assertDontSee($student->name);
    }

    public function test_student_data_endpoint_paginates_students(): void
    {
        $user = User::factory()->create();

        for ($i = 1; $i <= 25; $i++) {
            Student::create([
                'name' => "Student {$i}",
                'email' => "student{$i}@example.com",
                'phone' => sprintf('980000%04d', $i),
            ]);
        }

        $page1 = $this->actingAs($user)->getJson(route('students.data', ['page' => 1]));
        $page1->assertOk()
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('last_page', 3)
            ->assertJsonCount(10, 'students');

        $page3 = $this->actingAs($user)->getJson(route('students.data', ['page' => 3]));
        $page3->assertOk()
            ->assertJsonPath('current_page', 3)
            ->assertJsonPath('last_page', 3)
            ->assertJsonCount(5, 'students');
    }

    public function test_student_data_endpoint_filters_and_paginates_search_results(): void
    {
        $user = User::factory()->create();

        for ($i = 1; $i <= 12; $i++) {
            Student::create([
                'name' => "John Doe {$i}",
                'email' => "john{$i}@example.com",
                'phone' => sprintf('981111%04d', $i),
            ]);
        }

        Student::create([
            'name' => 'Jane Smith',
            'email' => 'jane@example.com',
            'phone' => '9822220001',
        ]);

        $response = $this->actingAs($user)->getJson(route('students.data', [
            'search' => 'John',
            'page' => 2,
        ]));

        $response->assertOk()
            ->assertJsonPath('current_page', 2)
            ->assertJsonPath('last_page', 2)
            ->assertJsonCount(2, 'students')
            ->assertJsonMissing(['name' => 'Jane Smith']);
    }

    public function test_student_data_endpoint_handles_no_results(): void
    {
        $user = User::factory()->create();

        Student::create([
            'name' => 'Alice',
            'email' => 'alice@example.com',
            'phone' => '9833330001',
        ]);

        $response = $this->actingAs($user)->getJson(route('students.data', [
            'search' => 'NonExistentStudent',
            'page' => 1,
        ]));

        $response->assertOk()
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('last_page', 1)
            ->assertJsonCount(0, 'students');
    }
}
