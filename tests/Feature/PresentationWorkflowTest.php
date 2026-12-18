<?php

namespace Tests\Feature;

use App\Models\Challenge;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PresentationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_complete_presentation_workflow(): void
    {
        $this->seed();

        $this->get('/')->assertOk()->assertSee('Community SQLi Playground');

        $this->post('/register', [
            'name' => 'Acceptance Participant',
            'email' => 'acceptance@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $participant = User::query()->where('email', 'acceptance@example.com')->firstOrFail();
        $this->assertSame(User::ROLE_MEMBER, $participant->role);

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Welcome back, Acceptance Participant')
            ->assertSee('SQL Fundamentals');

        $this->get('/challenges')
            ->assertOk()
            ->assertSee('SQL Fundamentals')
            ->assertSee('Understanding SQL Injection')
            ->assertSee('Query Analysis')
            ->assertSee('Prepared Statements')
            ->assertSee('SQLi Remediation');

        $this->get('/challenges/sql-fundamentals')
            ->assertOk()
            ->assertSee('Learning Objectives')
            ->assertSee('Instructions')
            ->assertSee('Submit Flag');

        $this->post('/challenges/'.Challenge::query()->where('slug', 'sql-fundamentals')->value('id').'/submit', [
            'flag' => 'flag{definitely_wrong}',
        ])->assertSessionHas('submission_result.status', 'incorrect')
            ->assertSessionHas('submission_result.points', 0);

        $this->assertSame(0, $participant->totalPoints());

        $challengeId = Challenge::query()->where('slug', 'sql-fundamentals')->value('id');

        $this->post("/challenges/{$challengeId}/submit", [
            'flag' => 'flag{sql_fundamentals_101}',
        ])->assertSessionHas('submission_result.status', 'correct')
            ->assertSessionHas('submission_result.points', 10);

        $this->assertSame(10, $participant->fresh()->totalPoints());

        $this->post("/challenges/{$challengeId}/submit", [
            'flag' => 'flag{sql_fundamentals_101}',
        ])->assertSessionHas('submission_result.status', 'duplicate')
            ->assertSessionHas('submission_result.points', 0);

        $this->assertSame(10, $participant->fresh()->totalPoints());
        $this->assertDatabaseCount('progress', 2);

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('10')
            ->assertSee('Completed');

        $this->get('/leaderboard')
            ->assertOk()
            ->assertSee('Acceptance Participant')
            ->assertSee('10');

        $this->get('/profile')
            ->assertOk()
            ->assertSee('Acceptance Participant');

        $this->patch('/profile', [
            'name' => 'Acceptance Participant Updated',
            'bio' => 'Learning secure coding.',
        ])->assertRedirect(route('profile.show'));

        $this->assertSame('Acceptance Participant Updated', $participant->fresh()->name);

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();

        $this->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'Password123!',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $this->assertTrue(auth()->user()->isAdmin());

        $this->get('/admin')
            ->assertOk()
            ->assertSee('Administration')
            ->assertSee('Submissions')
            ->assertSee('Challenges');

        $this->post('/admin/challenges', [
            'title' => 'Presentation Challenge',
            'slug' => 'presentation-challenge',
            'category' => 'Defense',
            'difficulty' => 'intermediate',
            'description' => 'Created during the presentation workflow.',
            'learning_objectives' => 'Verify admin CRUD.',
            'instructions' => 'Submit the flag.',
            'educational_explanation' => 'Explanation.',
            'defensive_explanation' => 'Defense.',
            'remediation_guidance' => 'Remediation.',
            'points' => 30,
            'flag' => 'flag{presentation_demo}',
            'is_active' => '0',
        ])->assertRedirect(route('admin.challenges.index'));

        $created = Challenge::query()->where('slug', 'presentation-challenge')->firstOrFail();
        $this->assertFalse($created->is_active);

        $this->put("/admin/challenges/{$created->id}", [
            'title' => 'Presentation Challenge Edited',
            'slug' => 'presentation-challenge',
            'category' => 'Defense',
            'difficulty' => 'advanced',
            'description' => 'Edited during the presentation workflow.',
            'learning_objectives' => 'Verify admin edit.',
            'instructions' => 'Submit the flag.',
            'educational_explanation' => 'Explanation.',
            'defensive_explanation' => 'Defense.',
            'remediation_guidance' => 'Remediation.',
            'points' => 55,
            'flag' => '',
            'is_active' => '0',
        ])->assertRedirect(route('admin.challenges.index'));

        $this->patch("/admin/challenges/{$created->id}/publish")->assertRedirect();

        $created->refresh();
        $this->assertTrue($created->is_active);
        $this->assertSame('Presentation Challenge Edited', $created->title);
        $this->assertSame(55, $created->points);
        $this->assertSame('advanced', $created->difficulty);

        $this->get('/admin/submissions')->assertOk()->assertSee('Acceptance Participant');
        $this->get('/admin/audit-logs')->assertOk();
        $this->get('/admin/users')->assertOk()->assertSee('acceptance@example.com');

        $this->post('/logout');

        $this->post('/login', [
            'email' => 'acceptance@example.com',
            'password' => 'Password123!',
        ])->assertRedirect(route('dashboard'));

        $this->get('/challenges')
            ->assertOk()
            ->assertSee('Presentation Challenge Edited');

        $this->get('/challenges/presentation-challenge')
            ->assertOk()
            ->assertSee('Presentation Challenge Edited');
    }
}
