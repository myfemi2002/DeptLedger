<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FinanceWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function authHeaders(User $user, string $plainToken = 'test-token'): array
    {
        $user->forceFill(['api_token' => Hash::make($plainToken)])->save();

        return ['Authorization' => 'Bearer '.$plainToken];
    }

    protected function seedAccess(): array
    {
        $tenant = Tenant::create([
            'name' => 'Test Tenant',
            'slug' => 'test-tenant',
            'code' => 'TST',
            'status' => 'active',
        ]);

        $role = Role::create(['name' => 'Super Admin', 'description' => 'Full access']);
        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role_id' => $role->id,
            'is_active' => true,
        ]);

        Setting::create(['tenant_id' => $tenant->id, 'key' => 'allow_overdraft', 'value' => 'false']);
        $category = Category::create([
            'tenant_id' => $tenant->id,
            'name' => 'IT Services',
            'type' => 'expense',
            'description' => 'Technology services',
        ]);

        return compact('user', 'category', 'tenant');
    }

    public function test_approved_money_received_updates_ledger_balance(): void
    {
        ['user' => $user] = $this->seedAccess();

        $createResponse = $this->withHeaders($this->authHeaders($user))->postJson('/api/money-received', [
            'date_received' => now()->toDateString(),
            'amount' => 5000,
            'source' => 'Grant payment',
            'description' => 'Quarterly grant',
            'payment_method' => 'Transfer',
            'reference_number' => 'GRANT-001',
            'received_by' => 'Finance Desk',
        ]);

        $createResponse->assertCreated();
        $transactionId = $createResponse->json('transaction_id');

        $approveResponse = $this->withHeaders($this->authHeaders($user, 'approve-token'))->postJson("/api/transactions/{$transactionId}/approve");

        $approveResponse->assertOk()
            ->assertJsonPath('status', 'approved');

        $this->getJson('/api/ledger', $this->authHeaders($user, 'ledger-token'))
            ->assertOk()
            ->assertJsonPath('summary.closing_balance', '5000.00');
    }

    public function test_deduction_above_available_balance_is_blocked_when_overdraft_disabled(): void
    {
        ['user' => $user, 'category' => $category] = $this->seedAccess();

        $response = $this->withHeaders($this->authHeaders($user))->postJson('/api/deductions', [
            'date' => now()->toDateString(),
            'amount' => 1200,
            'reason' => 'Hosting payment',
            'category_id' => $category->id,
            'requested_by' => 'Account Unit',
            'paid_to' => 'Hosting Vendor',
            'payment_method' => 'Transfer',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['amount']);
    }
}
