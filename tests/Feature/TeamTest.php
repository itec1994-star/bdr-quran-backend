<?php

use App\Models\Group;
use App\Models\GroupTeacherRole;
use App\Models\Student;
use App\Models\Team;

beforeEach(function () {
    $this->group = Group::factory()->create(['name' => 'team_test_group']);
    $this->teacher = Student::factory()->create([
        'name' => 'Teacher',
        'group' => 'team_test_group',
    ]);
    GroupTeacherRole::create([
        'group_id' => $this->group->id,
        'student_id' => $this->teacher->id,
        'role' => 'circle_teacher',
    ]);

    $this->otherGroup = Group::factory()->create(['name' => 'other_team_group']);
    $this->unauthorizedTeacher = Student::factory()->create([
        'name' => 'Unauthorized',
        'group' => 'other_team_group',
    ]);
    GroupTeacherRole::create([
        'group_id' => $this->otherGroup->id,
        'student_id' => $this->unauthorizedTeacher->id,
        'role' => 'circle_teacher',
    ]);
});

// ==================== CRUD ====================

it('lists teams in a group', function () {
    $team = Team::factory()->create(['group_id' => $this->group->id, 'name' => 'Alpha']);
    Student::factory()->count(2)->create(['group' => 'team_test_group', 'team_id' => $team->id]);

    $this->actingAs($this->teacher, 'student');

    $response = $this->getJson("/api/groups/{$this->group->id}/teams");

    $response->assertStatus(200);
    $response->assertJsonCount(1);
    $response->assertJsonFragment(['name' => 'Alpha', 'students_count' => 2]);
});

it('creates a team', function () {
    $this->actingAs($this->teacher, 'student');

    $response = $this->postJson("/api/groups/{$this->group->id}/teams", [
        'name' => 'Beta',
    ]);

    $response->assertStatus(201);
    $this->assertDatabaseHas('teams', [
        'group_id' => $this->group->id,
        'name' => 'Beta',
    ]);
});

it('prevents duplicate team name in same group', function () {
    Team::factory()->create(['group_id' => $this->group->id, 'name' => 'Alpha']);

    $this->actingAs($this->teacher, 'student');

    $response = $this->postJson("/api/groups/{$this->group->id}/teams", [
        'name' => 'Alpha',
    ]);

    $response->assertStatus(409);
});

it('allows same team name in different groups', function () {
    $this->actingAs($this->teacher, 'student');

    $response1 = $this->postJson("/api/groups/{$this->group->id}/teams", [
        'name' => 'Alpha',
    ]);
    $response1->assertStatus(201);

    // Authorize the other teacher for the other group
    $this->actingAs($this->unauthorizedTeacher, 'student');

    $response2 = $this->postJson("/api/groups/{$this->otherGroup->id}/teams", [
        'name' => 'Alpha',
    ]);
    $response2->assertStatus(201);
});

it('returns 422 when name missing', function () {
    $this->actingAs($this->teacher, 'student');

    $response = $this->postJson("/api/groups/{$this->group->id}/teams", []);

    $response->assertStatus(422);
});

it('updates a team name', function () {
    $team = Team::factory()->create(['group_id' => $this->group->id, 'name' => 'Alpha']);

    $this->actingAs($this->teacher, 'student');

    $response = $this->putJson("/api/groups/{$this->group->id}/teams/{$team->id}", [
        'name' => 'Alpha Updated',
    ]);

    $response->assertStatus(200);
    $this->assertDatabaseHas('teams', ['id' => $team->id, 'name' => 'Alpha Updated']);
});

it('deletes a team', function () {
    $team = Team::factory()->create(['group_id' => $this->group->id, 'name' => 'Alpha']);

    $this->actingAs($this->teacher, 'student');

    $response = $this->deleteJson("/api/groups/{$this->group->id}/teams/{$team->id}");

    $response->assertStatus(200);
    $this->assertDatabaseMissing('teams', ['id' => $team->id]);
});

it('nullifies student team_id when team deleted', function () {
    $team = Team::factory()->create(['group_id' => $this->group->id, 'name' => 'Alpha']);
    $student = Student::factory()->create(['group' => 'team_test_group', 'team_id' => $team->id]);

    $this->actingAs($this->teacher, 'student');

    $this->deleteJson("/api/groups/{$this->group->id}/teams/{$team->id}");

    $student->refresh();
    expect($student->team_id)->toBeNull();
});

it('returns 404 for team not in group', function () {
    $otherTeam = Team::factory()->create(['group_id' => $this->otherGroup->id, 'name' => 'Other']);

    $this->actingAs($this->teacher, 'student');

    $response = $this->putJson("/api/groups/{$this->group->id}/teams/{$otherTeam->id}", [
        'name' => 'Hijacked',
    ]);

    $response->assertStatus(404);
});

// ==================== AUTHORIZATION ====================

it('blocks unauthorized teacher from store', function () {
    $this->actingAs($this->unauthorizedTeacher, 'student');

    $response = $this->postJson("/api/groups/{$this->group->id}/teams", [
        'name' => 'Blocked',
    ]);

    $response->assertStatus(403);
});

it('blocks unauthorized teacher from update', function () {
    $team = Team::factory()->create(['group_id' => $this->group->id, 'name' => 'Alpha']);

    $this->actingAs($this->unauthorizedTeacher, 'student');

    $response = $this->putJson("/api/groups/{$this->group->id}/teams/{$team->id}", [
        'name' => 'Blocked',
    ]);

    $response->assertStatus(403);
});

it('blocks unauthorized teacher from delete', function () {
    $team = Team::factory()->create(['group_id' => $this->group->id, 'name' => 'Alpha']);

    $this->actingAs($this->unauthorizedTeacher, 'student');

    $response = $this->deleteJson("/api/groups/{$this->group->id}/teams/{$team->id}");

    $response->assertStatus(403);
});

it('blocks unauthorized teacher from addMembers', function () {
    $team = Team::factory()->create(['group_id' => $this->group->id, 'name' => 'Alpha']);

    $this->actingAs($this->unauthorizedTeacher, 'student');

    $response = $this->postJson("/api/groups/{$this->group->id}/teams/{$team->id}/members", [
        'student_ids' => [1],
    ]);

    $response->assertStatus(403);
});

it('blocks unauthorized teacher from removeMembers', function () {
    $team = Team::factory()->create(['group_id' => $this->group->id, 'name' => 'Alpha']);

    $this->actingAs($this->unauthorizedTeacher, 'student');

    $response = $this->deleteJson("/api/groups/{$this->group->id}/teams/{$team->id}/members", [
        'student_ids' => [1],
    ]);

    $response->assertStatus(403);
});

// ==================== MEMBERSHIP ====================

it('adds students to a team', function () {
    $team = Team::factory()->create(['group_id' => $this->group->id, 'name' => 'Alpha']);
    $s1 = Student::factory()->create(['group' => 'team_test_group']);
    $s2 = Student::factory()->create(['group' => 'team_test_group']);

    $this->actingAs($this->teacher, 'student');

    $response = $this->postJson("/api/groups/{$this->group->id}/teams/{$team->id}/members", [
        'student_ids' => [$s1->id, $s2->id],
    ]);

    $response->assertStatus(200);
    $s1->refresh();
    $s2->refresh();
    expect($s1->team_id)->toBe($team->id);
    expect($s2->team_id)->toBe($team->id);
});

it('only adds students belonging to this group', function () {
    $team = Team::factory()->create(['group_id' => $this->group->id, 'name' => 'Alpha']);
    $sameGroup = Student::factory()->create(['group' => 'team_test_group']);
    $otherGroupStudent = Student::factory()->create(['group' => 'other_team_group']);

    $this->actingAs($this->teacher, 'student');

    $this->postJson("/api/groups/{$this->group->id}/teams/{$team->id}/members", [
        'student_ids' => [$sameGroup->id, $otherGroupStudent->id],
    ]);

    $sameGroup->refresh();
    $otherGroupStudent->refresh();
    expect($sameGroup->team_id)->toBe($team->id);
    expect($otherGroupStudent->team_id)->toBeNull();
});

it('removes students from a team', function () {
    $team = Team::factory()->create(['group_id' => $this->group->id, 'name' => 'Alpha']);
    $s1 = Student::factory()->create(['group' => 'team_test_group', 'team_id' => $team->id]);

    $this->actingAs($this->teacher, 'student');

    $response = $this->deleteJson("/api/groups/{$this->group->id}/teams/{$team->id}/members", [
        'student_ids' => [$s1->id],
    ]);

    $response->assertStatus(200);
    $s1->refresh();
    expect($s1->team_id)->toBeNull();
});

it('does not affect students in different team when removing', function () {
    $teamA = Team::factory()->create(['group_id' => $this->group->id, 'name' => 'Alpha']);
    $teamB = Team::factory()->create(['group_id' => $this->group->id, 'name' => 'Beta']);
    $studentInA = Student::factory()->create(['group' => 'team_test_group', 'team_id' => $teamA->id]);
    $studentInB = Student::factory()->create(['group' => 'team_test_group', 'team_id' => $teamB->id]);

    $this->actingAs($this->teacher, 'student');

    $this->deleteJson("/api/groups/{$this->group->id}/teams/{$teamA->id}/members", [
        'student_ids' => [$studentInA->id, $studentInB->id],
    ]);

    $studentInA->refresh();
    $studentInB->refresh();
    expect($studentInA->team_id)->toBeNull();
    expect($studentInB->team_id)->toBe($teamB->id);
});
