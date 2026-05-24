<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Deduction;
use App\Models\MoneyReceived;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use App\Services\LedgerService;
use App\Services\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $roles = collect([
            'Super Admin',
            'Department Admin',
            'Accountant',
            'Approver / HOD',
            'Viewer / Auditor',
        ])->mapWithKeys(fn (string $name) => [$name => Role::firstOrCreate(['name' => $name], ['description' => $name])]);

        $permissions = collect([
            'view-dashboard',
            'manage-money-received',
            'manage-deductions',
            'approve-transactions',
            'view-ledger',
            'manage-categories',
            'view-audit-logs',
            'manage-settings',
            'manage-users',
        ])->mapWithKeys(fn (string $name) => [$name => Permission::firstOrCreate(['name' => $name], ['description' => $name])]);

        $roles['Super Admin']->permissions()->sync($permissions->pluck('id'));
        $roles['Department Admin']->permissions()->sync($permissions->only([
            'view-dashboard',
            'manage-money-received',
            'manage-deductions',
            'approve-transactions',
            'view-ledger',
            'manage-categories',
            'view-audit-logs',
            'manage-settings',
        ])->pluck('id'));
        $roles['Accountant']->permissions()->sync($permissions->only([
            'view-dashboard',
            'manage-money-received',
            'manage-deductions',
            'view-ledger',
        ])->pluck('id'));
        $roles['Approver / HOD']->permissions()->sync($permissions->only([
            'view-dashboard',
            'approve-transactions',
            'view-ledger',
        ])->pluck('id'));
        $roles['Viewer / Auditor']->permissions()->sync($permissions->only([
            'view-dashboard',
            'view-ledger',
            'view-audit-logs',
        ])->pluck('id'));

        $financeTenant = Tenant::updateOrCreate(
            ['slug' => 'finance-division'],
            [
                'name' => 'Finance Division',
                'code' => 'FIN',
                'status' => 'active',
                'contact_email' => 'finance@deptaccounts.local',
            ]
        );

        $worksTenant = Tenant::updateOrCreate(
            ['slug' => 'works-department'],
            [
                'name' => 'Works Department',
                'code' => 'WRK',
                'status' => 'active',
                'contact_email' => 'works@deptaccounts.local',
            ]
        );

        $admin = User::withoutGlobalScopes()->updateOrCreate(
            ['email' => 'admin@deptaccounts.local'],
            [
                'name' => 'Amina Yusuf',
                'password' => Hash::make('password123'),
                'tenant_id' => $financeTenant->id,
                'department' => 'Finance Division',
                'role_id' => $roles['Super Admin']->id,
                'is_active' => true,
            ]
        );

        $accountant = User::withoutGlobalScopes()->updateOrCreate(
            ['email' => 'accountant@deptaccounts.local'],
            [
                'name' => 'Kehinde Afolabi',
                'password' => Hash::make('password123'),
                'tenant_id' => $financeTenant->id,
                'department' => 'Finance Division',
                'role_id' => $roles['Accountant']->id,
                'is_active' => true,
            ]
        );

        $worksAdmin = User::withoutGlobalScopes()->updateOrCreate(
            ['email' => 'admin@works.local'],
            [
                'name' => 'Grace Nwosu',
                'password' => Hash::make('password123'),
                'tenant_id' => $worksTenant->id,
                'department' => 'Works Department',
                'role_id' => $roles['Department Admin']->id,
                'is_active' => true,
            ]
        );

        $expenseCategory = Category::firstOrCreate([
            'tenant_id' => $financeTenant->id,
            'name' => 'IT Services',
        ], [
            'type' => 'expense',
            'description' => 'Software, hosting, and infrastructure support.',
        ]);

        Category::firstOrCreate(['tenant_id' => $financeTenant->id, 'name' => 'Funding'], ['type' => 'income', 'description' => 'Grants and departmental releases.']);
        Category::firstOrCreate(['tenant_id' => $financeTenant->id, 'name' => 'Logistics'], ['type' => 'expense', 'description' => 'Transport and field operations.']);
        Category::firstOrCreate(['tenant_id' => $worksTenant->id, 'name' => 'Road Projects'], ['type' => 'expense', 'description' => 'Road repair and field maintenance.']);

        Setting::updateOrCreate(['tenant_id' => $financeTenant->id, 'key' => 'allow_overdraft'], ['value' => 'false']);
        Setting::updateOrCreate(['tenant_id' => $financeTenant->id, 'key' => 'large_transaction_threshold'], ['value' => '10000']);
        Setting::updateOrCreate(['tenant_id' => $worksTenant->id, 'key' => 'allow_overdraft'], ['value' => 'false']);
        Setting::updateOrCreate(['tenant_id' => $worksTenant->id, 'key' => 'large_transaction_threshold'], ['value' => '7500']);

        app(TenantContext::class)->setTenant($financeTenant);

        $moneyReceived = MoneyReceived::firstOrCreate(
            ['tenant_id' => $financeTenant->id, 'transaction_id' => 'MR-FIN-260524-0001'],
            [
                'tenant_id' => $financeTenant->id,
                'date_received' => now()->subDays(3)->toDateString(),
                'amount' => 450000,
                'source' => 'Federal Education Grant',
                'description' => 'HQ disbursement for operational support.',
                'payment_method' => 'Bank Transfer',
                'reference_number' => 'FED-001',
                'received_by' => 'Amina Yusuf',
                'status' => 'approved',
                'approved_by' => $admin->id,
                'approved_at' => now()->subDays(2),
                'created_by' => $admin->id,
            ]
        );

        $deduction = Deduction::firstOrCreate(
            ['tenant_id' => $financeTenant->id, 'transaction_id' => 'DED-FIN-260524-0002'],
            [
                'tenant_id' => $financeTenant->id,
                'date' => now()->subDay()->toDateString(),
                'amount' => 12450,
                'reason' => 'Annual server maintenance',
                'category_id' => $expenseCategory->id,
                'requested_by' => 'Kehinde Afolabi',
                'paid_to' => 'Global Tech Solutions Inc.',
                'payment_method' => 'Bank Transfer',
                'status' => 'approved',
                'approved_by' => $admin->id,
                'approved_at' => now()->subDay(),
                'created_by' => $admin->id,
            ]
        );

        $moneyReceived->approval()->updateOrCreate([], [
            'tenant_id' => $financeTenant->id,
            'status' => 'approved',
            'requested_by' => $admin->id,
            'approved_by' => $admin->id,
            'approved_at' => now()->subDays(2),
            'comment' => 'Seeded approved revenue entry.',
        ]);

        $deduction->approval()->updateOrCreate([], [
            'tenant_id' => $financeTenant->id,
            'status' => 'approved',
            'requested_by' => $admin->id,
            'approved_by' => $admin->id,
            'approved_at' => now()->subDay(),
            'comment' => 'Seeded approved deduction entry.',
        ]);

        app(LedgerService::class)->postApprovedEntry($moneyReceived);
        app(LedgerService::class)->postApprovedEntry($deduction);

        app(TenantContext::class)->setTenant($worksTenant);

        $worksRevenue = MoneyReceived::firstOrCreate(
            ['tenant_id' => $worksTenant->id, 'transaction_id' => 'MR-WRK-260524-0001'],
            [
                'tenant_id' => $worksTenant->id,
                'date_received' => now()->subDays(2)->toDateString(),
                'amount' => 120000,
                'source' => 'State Works Allocation',
                'description' => 'Quarterly maintenance allocation.',
                'payment_method' => 'Bank Transfer',
                'reference_number' => 'WRK-001',
                'received_by' => 'Grace Nwosu',
                'status' => 'approved',
                'approved_by' => $worksAdmin->id,
                'approved_at' => now()->subDay(),
                'created_by' => $worksAdmin->id,
            ]
        );

        $worksRevenue->approval()->updateOrCreate([], [
            'tenant_id' => $worksTenant->id,
            'status' => 'approved',
            'requested_by' => $worksAdmin->id,
            'approved_by' => $worksAdmin->id,
            'approved_at' => now()->subDay(),
            'comment' => 'Seeded works revenue entry.',
        ]);

        app(LedgerService::class)->postApprovedEntry($worksRevenue);
        app(TenantContext::class)->setTenant(null);
    }
}
