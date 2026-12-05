<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ReportControllerTest extends TestCase
{
    use RefreshDatabase;

    public static function reportAllowedRoles(): array
    {
        return [
            'admin' => [User::ROLE_ADMIN],
            'staff' => [User::ROLE_STAFF],
            'viewer' => [User::ROLE_VIEWER],
        ];
    }

    #[DataProvider('reportAllowedRoles')]
    public function test_all_roles_can_view_and_print_reports(string $role): void
    {
        $user = User::factory()->create(['role' => $role, 'is_active' => true]);

        $this->actingAs($user)
            ->get(route('stock-transactions.index'))
            ->assertOk()
            ->assertSeeText('Generate Report');

        $reportResponse = $this->actingAs($user)
            ->get(route('stock-transactions.report'))
            ->assertOk();

        $this->assertSame(
            2,
            substr_count($reportResponse->getContent(), 'Streamlined%20Business%20Operations%20Icon.png')
        );
        $reportResponse->assertSeeText('Company Supplies Inventory System');

        $response = $this->actingAs($user)
            ->post(route('stock-transactions.report.print'));

        $response->assertNoContent();

        $this->assertDatabaseHas('activity_logs', [
            'user_name' => $user->name,
            'action' => 'report_print_requested',
            'description' => 'Requested to print a stock movement report.',
            'module' => 'Reports',
        ]);
    }
}
