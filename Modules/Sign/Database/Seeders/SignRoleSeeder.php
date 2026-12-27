<?php

namespace Modules\Sign\Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Seeder 3 vai trò nền tảng của phân hệ Sign theo Modules/Sign/REQUIREMENTS.md (Mục 3):
 * - sign_initiator (Người khởi tạo)
 * - sign_signer    (Người ký / Người duyệt)
 * - sign_manager   (Quản lý hồ sơ)
 *
 * Chỉ tạo role/permission qua firstOrCreate; không tự gán cho user hay nâng Super Admin.
 */
class SignRoleSeeder extends Seeder
{
    public function run(): void
    {
        $guard = 'web';

        $permissions = [
            'access Sign',
            'sign.documents.create',
            'sign.documents.view',
            'sign.documents.route',
            'sign.documents.publish',
            'sign.invitations.issue',
            'sign.invitations.verify',
            'sign.decisions.sign',
            'sign.decisions.reject',
            'sign.workflow.manage',
            'sign.evidence.view',
            'sign.ai.request',
            'sign.ai.review',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => $guard,
            ]);
        }

        $roles = [
            'sign_initiator' => [
                'access Sign',
                'sign.documents.create',
                'sign.documents.view',
                'sign.documents.route',
                'sign.documents.publish',
                'sign.invitations.issue',
                'sign.ai.request',
                'sign.ai.review',
            ],
            'sign_signer' => [
                'access Sign',
                'sign.documents.view',
                'sign.invitations.verify',
                'sign.decisions.sign',
                'sign.decisions.reject',
                'sign.ai.request',
            ],
            'sign_manager' => [
                'access Sign',
                'sign.documents.view',
                'sign.workflow.manage',
                'sign.evidence.view',
                'sign.ai.request',
                'sign.ai.review',
            ],
        ];

        foreach ($roles as $roleName => $rolePermissions) {
            $role = Role::firstOrCreate([
                'name' => $roleName,
                'guard_name' => $guard,
            ]);
            $role->syncPermissions($rolePermissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
