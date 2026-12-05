<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Department;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DepartmentControllerTest extends TestCase
{
    use RefreshDatabase;

    public static function departmentStatuses(): array
    {
        return [
            'active departments' => ['active', 'Active Operations', 'Inactive Operations'],
            'inactive departments' => ['inactive', 'Inactive Operations', 'Active Operations'],
        ];
    }

    #[DataProvider('departmentStatuses')]
    public function test_index_filters_departments_by_status(
        string $status,
        string $visibleDepartment,
        string $hiddenDepartment
    ): void {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        Department::create([
            'name' => 'Active Operations',
            'code' => 'OPS-A',
            'is_active' => true,
        ]);

        Department::create([
            'name' => 'Inactive Operations',
            'code' => 'OPS-I',
            'is_active' => false,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('departments.index', ['status' => $status]));

        $response->assertOk()
            ->assertSeeText($visibleDepartment)
            ->assertDontSeeText($hiddenDepartment);
    }

    public function test_update_returns_an_info_message_when_department_is_unchanged(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        $department = Department::create([
            'name' => 'Operations',
            'code' => 'OPS',
            'description' => 'Operations department',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)
            ->put(route('departments.update', $department), [
                'form_type' => 'edit_department',
                'edit_department_id' => $department->id,
                'name' => $department->name,
                'code' => $department->code,
                'description' => $department->description,
            ]);

        $response->assertRedirect(route('departments.index'))
            ->assertSessionHas('info', 'No changes were made to the department.')
            ->assertSessionMissing('success');

        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_update_saves_department_changes_and_returns_success(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        $department = Department::create([
            'name' => 'Operations',
            'code' => 'OPS',
            'description' => 'Operations department',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)
            ->put(route('departments.update', $department), [
                'name' => $department->name,
                'code' => $department->code,
                'description' => 'Updated operations department',
            ]);

        $response->assertRedirect(route('departments.index'))
            ->assertSessionHas('success', 'Department updated successfully.');

        $this->assertDatabaseHas('departments', [
            'id' => $department->id,
            'description' => 'Updated operations department',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'updated',
            'module' => 'Department',
        ]);
    }

    public static function departmentStatusChanges(): array
    {
        return [
            'activate department' => [false, '1', true, 'activated'],
            'deactivate department' => [true, '0', false, 'deactivated'],
        ];
    }

    #[DataProvider('departmentStatusChanges')]
    public function test_update_changes_department_status_and_logs_the_action(
        bool $wasActive,
        string $submittedStatus,
        bool $isActive,
        string $action
    ): void {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        $department = Department::create([
            'name' => 'Operations',
            'code' => 'OPS',
            'is_active' => $wasActive,
        ]);

        $response = $this->actingAs($admin)
            ->put(route('departments.update', $department), [
                'name' => $department->name,
                'code' => $department->code,
                'is_active' => $submittedStatus,
            ]);

        $response->assertRedirect(route('departments.index'))
            ->assertSessionHas('success', 'Department updated successfully.');

        $this->assertDatabaseHas('departments', [
            'id' => $department->id,
            'is_active' => $isActive,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => $action,
            'module' => 'Department',
        ]);
    }

    public function test_update_rejects_an_invalid_department_status(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        $department = Department::create([
            'name' => 'Operations',
            'code' => 'OPS',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)
            ->put(route('departments.update', $department), [
                'name' => $department->name,
                'code' => $department->code,
                'is_active' => 'enabled',
            ]);

        $response->assertSessionHasErrors('is_active');

        $this->assertDatabaseHas('departments', [
            'id' => $department->id,
            'is_active' => true,
        ]);
        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_department_status_is_editable_in_the_edit_modal(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        $department = Department::create([
            'name' => 'Operations',
            'code' => 'OPS',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('departments.index'));

        $response->assertOk()
            ->assertSee('name="is_active"', false)
            ->assertSee('data-modal-field="isActive"', false)
            ->assertDontSee(route('departments.toggle-status', $department), false);
    }

    public function test_index_ignores_an_invalid_status_filter(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        Department::create([
            'name' => 'Active Operations',
            'code' => 'OPS-A',
            'is_active' => true,
        ]);
        Department::create([
            'name' => 'Inactive Operations',
            'code' => 'OPS-I',
            'is_active' => false,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('departments.index', ['status' => 'unknown']));

        $response->assertOk()
            ->assertSeeText('Active Operations')
            ->assertSeeText('Inactive Operations');
    }
}
