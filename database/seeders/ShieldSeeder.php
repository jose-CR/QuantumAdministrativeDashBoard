<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use BezhanSalleh\FilamentShield\Support\Utils;
use Spatie\Permission\PermissionRegistrar;

class ShieldSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $tenants = '[]';
        $users = '[]';
        $userTenantPivot = '[]';
        $rolesWithPermissions = '[{"name":"super_admin","guard_name":"web","permissions":["ViewAny:Bank","View:Bank","Create:Bank","Update:Bank","Delete:Bank","DeleteAny:Bank","Reorder:Bank","ViewAny:Inflow","View:Inflow","Create:Inflow","Update:Inflow","Delete:Inflow","DeleteAny:Inflow","Reorder:Inflow","ViewAny:Outflow","View:Outflow","Create:Outflow","Update:Outflow","Delete:Outflow","DeleteAny:Outflow","Reorder:Outflow","ViewAny:Customer","View:Customer","Create:Customer","Update:Customer","Delete:Customer","DeleteAny:Customer","Reorder:Customer","ViewAny:Installment","View:Installment","Create:Installment","Update:Installment","Delete:Installment","DeleteAny:Installment","Reorder:Installment","ViewAny:Credit","View:Credit","Create:Credit","Update:Credit","Delete:Credit","DeleteAny:Credit","Reorder:Credit","ViewAny:PaymentHistory","View:PaymentHistory","Create:PaymentHistory","Update:PaymentHistory","Delete:PaymentHistory","DeleteAny:PaymentHistory","Reorder:PaymentHistory","ViewAny:ArticleUnit","View:ArticleUnit","Create:ArticleUnit","Update:ArticleUnit","Delete:ArticleUnit","DeleteAny:ArticleUnit","Reorder:ArticleUnit","ViewAny:Article","View:Article","Create:Article","Update:Article","Delete:Article","DeleteAny:Article","Reorder:Article","ViewAny:Category","View:Category","Create:Category","Update:Category","Delete:Category","DeleteAny:Category","Reorder:Category","ViewAny:Transportation","View:Transportation","Create:Transportation","Update:Transportation","Delete:Transportation","DeleteAny:Transportation","Reorder:Transportation","ViewAny:Tag","View:Tag","Create:Tag","Update:Tag","Delete:Tag","DeleteAny:Tag","Reorder:Tag","ViewAny:User","View:User","Create:User","Update:User","Delete:User","DeleteAny:User","Reorder:User","ViewAny:Role","View:Role","Create:Role","Update:Role","Delete:Role","DeleteAny:Role","Reorder:Role","ViewAny:LanguageLine","View:LanguageLine","Create:LanguageLine","Update:LanguageLine","Delete:LanguageLine","DeleteAny:LanguageLine","Reorder:LanguageLine","View:Dashboard","View:QuickTranslate","View:CashFlowIncomesWidget","View:CashFlowOutflowsWidget","View:SalespeopleSalesWidget","View:OutflowsByAreaWidget","View:CreditsStatsWidget","View:CustomersStatsWidget","View:ArticlesStatsWidget","View:OverdueCreditsWidget","ViewAny:ClientReference","View:ClientReference","Create:ClientReference","Update:ClientReference","Delete:ClientReference","DeleteAny:ClientReference","Reorder:ClientReference","View:Apps","ViewAny:Employee","View:Employee","Create:Employee","Update:Employee","Delete:Employee","DeleteAny:Employee","Reorder:Employee","View:DataTransfer","ViewAny:PayrollPeriod","View:PayrollPeriod","Create:PayrollPeriod","Update:PayrollPeriod","Delete:PayrollPeriod","DeleteAny:PayrollPeriod","Reorder:PayrollPeriod","ViewAny:DocumentType","View:DocumentType","Create:DocumentType","Update:DocumentType","Delete:DocumentType","DeleteAny:DocumentType","Reorder:DocumentType","View:CreditsDueByTagWidget","View:CreditsCollectedByTagWidget","View:CashInvoicesWidget","ViewAny:GalleryImage","View:GalleryImage","Create:GalleryImage","Update:GalleryImage","Delete:GalleryImage","DeleteAny:GalleryImage","Reorder:GalleryImage","Publish:Media","ViewAny:Attachment","View:Attachment","Create:Attachment","Update:Attachment","Delete:Attachment","DeleteAny:Attachment","Reorder:Attachment","Use:CreateCredit","Use:RefinanceCredit","Use:PayInstallment","Use:CashReport","Use:AccountStatement","Use:OverdueStatement","Use:AttachFile","Use:ManageTags","Use:GeneratePayroll","Use:PayrollSettings","Use:PayslipsExcel","Use:EmployeeSettings","Use:ExportExcel","Use:ExportCsv","Use:Import","ViewAny:AttachmentUploadBatch","View:AttachmentUploadBatch","Create:AttachmentUploadBatch","Update:AttachmentUploadBatch","Delete:AttachmentUploadBatch","DeleteAny:AttachmentUploadBatch","Reorder:AttachmentUploadBatch","View:Companies","Update:Companies","View:Areas","Update:Areas","Use:ReturnCredit","ViewAny:Gestion","View:Gestion","Create:Gestion","Update:Gestion","Delete:Gestion","DeleteAny:Gestion","Reorder:Gestion","Use:CreateGestion","Use:GestionHistory","Use:CreateFingerprint","View:CreditsDueWidget","View:CreditsCollectedWidget","ViewAny:PartConsumption","View:PartConsumption","Create:PartConsumption","Update:PartConsumption","Delete:PartConsumption","DeleteAny:PartConsumption","Reorder:PartConsumption"]},{"name":"Administrativo","guard_name":"web","permissions":["Delete:Customer","DeleteAny:Customer","Reorder:Customer","ViewAny:Installment","View:Installment","Create:Installment","Update:Installment","Delete:Installment","DeleteAny:Installment","Reorder:Installment","ViewAny:Credit","View:Credit","Create:Credit","Update:Credit","Delete:Credit","DeleteAny:Credit","Reorder:Credit","ViewAny:PaymentHistory","View:PaymentHistory","Create:PaymentHistory","Update:PaymentHistory","Delete:PaymentHistory","DeleteAny:PaymentHistory","Reorder:PaymentHistory","ViewAny:ArticleUnit","View:ArticleUnit","Create:ArticleUnit","Update:ArticleUnit","Delete:ArticleUnit","DeleteAny:ArticleUnit","Reorder:ArticleUnit","ViewAny:Article","View:Article","Create:Article","Update:Article","Delete:Article","DeleteAny:Article","Reorder:Article","ViewAny:Category","View:Category","Create:Category","Update:Category","Delete:Category","DeleteAny:Category","Reorder:Category","ViewAny:Transportation","View:Transportation","Create:Transportation","Update:Transportation","Delete:Transportation","DeleteAny:Transportation","Reorder:Transportation","ViewAny:Tag","View:Tag","Create:Tag","Update:Tag","Delete:Tag","DeleteAny:Tag","Reorder:Tag","View:Apps","View:DataTransfer","View:Dashboard","View:CashFlowIncomesWidget","View:CashFlowOutflowsWidget","View:SalespeopleSalesWidget","View:OutflowsByAreaWidget","View:CreditsStatsWidget","View:CustomersStatsWidget","View:ArticlesStatsWidget","View:OverdueCreditsWidget","View:CashInvoicesWidget","ViewAny:ClientReference","View:ClientReference","Create:ClientReference","Update:ClientReference","DeleteAny:ClientReference","Reorder:ClientReference","Delete:ClientReference","ViewAny:Employee","View:Employee","Create:Employee","Update:Employee","Delete:Employee","DeleteAny:Employee","Reorder:Employee","ViewAny:PayrollPeriod","View:PayrollPeriod","Create:PayrollPeriod","Update:PayrollPeriod","Delete:PayrollPeriod","DeleteAny:PayrollPeriod","Reorder:PayrollPeriod","ViewAny:DocumentType","View:DocumentType","Create:DocumentType","Update:DocumentType","Delete:DocumentType","DeleteAny:DocumentType","Reorder:DocumentType","Use:CreateCredit","Use:RefinanceCredit","Use:PayInstallment","Use:ReturnCredit","Use:CashReport","Use:AccountStatement","Use:OverdueStatement","Use:AttachFile","Use:ManageTags","Use:GeneratePayroll","Use:PayrollSettings","Use:PayslipsExcel","Use:EmployeeSettings","Use:ExportExcel","Use:ExportCsv","Use:Import","ViewAny:AttachmentUploadBatch","View:AttachmentUploadBatch","View:Companies","Update:Companies","View:Areas","Update:Areas","ViewAny:Attachment","View:Attachment","Create:Attachment","Update:Attachment","Delete:Attachment","DeleteAny:Attachment","Reorder:Attachment","ViewAny:Gestion","View:Gestion","Create:Gestion","Update:Gestion","Delete:Gestion","DeleteAny:Gestion","Use:CreateGestion","Use:GestionHistory","Use:CreateFingerprint","View:CreditsDueWidget","View:CreditsCollectedWidget","ViewAny:Bank","View:Bank","Create:Bank","Update:Bank","Delete:Bank","DeleteAny:Bank","Reorder:Bank","ViewAny:Inflow","View:Inflow","Create:Inflow","Update:Inflow","Delete:Inflow","DeleteAny:Inflow","Reorder:Inflow","ViewAny:Outflow","View:Outflow","Create:Outflow","Update:Outflow","Delete:Outflow","DeleteAny:Outflow","Reorder:Outflow","ViewAny:Customer","View:Customer","Create:Customer","Update:Customer"]},{"name":"ventas","guard_name":"web","permissions":["ViewAny:Customer","View:Customer","ViewAny:Credit","View:Credit","View:Dashboard","View:Apps","Use:AccountStatement","Use:AttachFile"]}]';
        $directPermissions = '[]';

        // 1. Seed tenants first (if present)
        if (! blank($tenants) && $tenants !== '[]') {
            static::seedTenants($tenants);
        }

        // 2. Seed roles with permissions
        static::makeRolesWithPermissions($rolesWithPermissions);

        // 3. Seed direct permissions
        static::makeDirectPermissions($directPermissions);

        // 4. Seed users with their roles/permissions (if present)
        if (! blank($users) && $users !== '[]') {
            static::seedUsers($users);
        }

        // 5. Seed user-tenant pivot (if present)
        if (! blank($userTenantPivot) && $userTenantPivot !== '[]') {
            static::seedUserTenantPivot($userTenantPivot);
        }

        $this->command->info('Shield Seeding Completed.');
    }

    protected static function seedTenants(string $tenants): void
    {
        if (blank($tenantData = json_decode($tenants, true))) {
            return;
        }

        $tenantModel = '';
        if (blank($tenantModel)) {
            return;
        }

        foreach ($tenantData as $tenant) {
            $tenantModel::firstOrCreate(
                ['id' => $tenant['id']],
                $tenant
            );
        }
    }

    protected static function seedUsers(string $users): void
    {
        if (blank($userData = json_decode($users, true))) {
            return;
        }

        $userModel = 'App\Models\User';
        $tenancyEnabled = false;

        foreach ($userData as $data) {
            // Extract role/permission data before creating user
            $roles = $data['roles'] ?? [];
            $permissions = $data['permissions'] ?? [];
            $tenantRoles = $data['tenant_roles'] ?? [];
            $tenantPermissions = $data['tenant_permissions'] ?? [];
            unset($data['roles'], $data['permissions'], $data['tenant_roles'], $data['tenant_permissions']);

            $user = $userModel::firstOrCreate(
                ['email' => $data['email']],
                $data
            );

            // Handle tenancy mode - sync roles/permissions per tenant
            if ($tenancyEnabled && (! empty($tenantRoles) || ! empty($tenantPermissions))) {
                foreach ($tenantRoles as $tenantId => $roleNames) {
                    $contextId = $tenantId === '_global' ? null : $tenantId;
                    setPermissionsTeamId($contextId);
                    $user->syncRoles($roleNames);
                }

                foreach ($tenantPermissions as $tenantId => $permissionNames) {
                    $contextId = $tenantId === '_global' ? null : $tenantId;
                    setPermissionsTeamId($contextId);
                    $user->syncPermissions($permissionNames);
                }
            } else {
                // Non-tenancy mode
                if (! empty($roles)) {
                    $user->syncRoles($roles);
                }

                if (! empty($permissions)) {
                    $user->syncPermissions($permissions);
                }
            }
        }
    }

    protected static function seedUserTenantPivot(string $pivot): void
    {
        if (blank($pivotData = json_decode($pivot, true))) {
            return;
        }

        $pivotTable = '';
        if (blank($pivotTable)) {
            return;
        }

        foreach ($pivotData as $row) {
            $uniqueKeys = [];

            if (isset($row['user_id'])) {
                $uniqueKeys['user_id'] = $row['user_id'];
            }

            $tenantForeignKey = 'team_id';
            if (! blank($tenantForeignKey) && isset($row[$tenantForeignKey])) {
                $uniqueKeys[$tenantForeignKey] = $row[$tenantForeignKey];
            }

            if (! empty($uniqueKeys)) {
                DB::table($pivotTable)->updateOrInsert($uniqueKeys, $row);
            }
        }
    }

    protected static function makeRolesWithPermissions(string $rolesWithPermissions): void
    {
        if (blank($rolePlusPermissions = json_decode($rolesWithPermissions, true))) {
            return;
        }

        /** @var \Illuminate\Database\Eloquent\Model $roleModel */
        $roleModel = Utils::getRoleModel();
        /** @var \Illuminate\Database\Eloquent\Model $permissionModel */
        $permissionModel = Utils::getPermissionModel();

        $tenancyEnabled = false;
        $teamForeignKey = 'team_id';

        foreach ($rolePlusPermissions as $rolePlusPermission) {
            $tenantId = $rolePlusPermission[$teamForeignKey] ?? null;

            // Set tenant context for role creation and permission sync
            if ($tenancyEnabled) {
                setPermissionsTeamId($tenantId);
            }

            $roleData = [
                'name' => $rolePlusPermission['name'],
                'guard_name' => $rolePlusPermission['guard_name'],
            ];

            // Include tenant ID in role data (can be null for global roles)
            if ($tenancyEnabled && ! blank($teamForeignKey)) {
                $roleData[$teamForeignKey] = $tenantId;
            }

            $role = $roleModel::firstOrCreate($roleData);

            if (! blank($rolePlusPermission['permissions'])) {
                $permissionModels = collect($rolePlusPermission['permissions'])
                    ->map(fn ($permission) => $permissionModel::firstOrCreate([
                        'name' => $permission,
                        'guard_name' => $rolePlusPermission['guard_name'],
                    ]))
                    ->all();

                $role->syncPermissions($permissionModels);
            }
        }
    }

    public static function makeDirectPermissions(string $directPermissions): void
    {
        if (blank($permissions = json_decode($directPermissions, true))) {
            return;
        }

        /** @var \Illuminate\Database\Eloquent\Model $permissionModel */
        $permissionModel = Utils::getPermissionModel();

        foreach ($permissions as $permission) {
            if ($permissionModel::whereName($permission['name'])->doesntExist()) {
                $permissionModel::create([
                    'name' => $permission['name'],
                    'guard_name' => $permission['guard_name'],
                ]);
            }
        }
    }
}
