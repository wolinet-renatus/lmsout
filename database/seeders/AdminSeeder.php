<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

/**
 * Admin seeder — seeds baseline institutional, RBAC, or reference records.
 *
 * @author Renatus Bernardo
 */
class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $accounts = config('demo_accounts.roles', []);

        // Remove retired demo accounts (roles remain available in RoleSeeder for future use)
        $retiredDemoEmails = [
            'director@lsmout.ac.tz',
            'deputy.director@lsmout.ac.tz',
            'branch.manager@lsmout.ac.tz',
            'staff@lsmout.ac.tz',
        ];
        User::whereIn('email', $retiredDemoEmails)->each(function (User $u) {
            $u->syncRoles([]);
            $u->delete();
        });

        // Legacy email prefixes that should be migrated cleanly to @lsmout.ac.tz
        $legacyDomainMap = [
            'sysadmin@lsmout.ac.tz'   => ['admin@out.ac.tz', 'admin@edux.com', 'admin@eduex.com'],
            'instructor@lsmout.ac.tz' => ['instructor@out.ac.tz', 'instructor@edux.com', 'instructor@eduex.com'],
            'student@lsmout.ac.tz'    => ['student@out.ac.tz', 'student@edux.com', 'student@eduex.com'],
        ];

        $branchesByName = Branch::pluck('id', 'name');
        $fallbackBranchId = Branch::orderBy('id')->value('id');

        foreach ($accounts as $account) {
            $email = $account['email'];

            if (! User::where('email', $email)->exists() && isset($legacyDomainMap[$email])) {
                $legacyUser = User::whereIn('email', $legacyDomainMap[$email])->first();
                if ($legacyUser) {
                    $legacyUser->update(['email' => $email]);
                }
            }

            $branchId = null;
            if (! empty($account['branch_name'])) {
                $branchId = $branchesByName[$account['branch_name']] ?? $fallbackBranchId;
            }

            $attributes = [
                'name' => $account['name'],
                'password' => Hash::make($account['password'] ?? 'password'),
                'role' => $account['role'],
                'branch_id' => $branchId,
                'is_approved' => true,
                'is_blocked' => false,
                'blocked_at' => null,
                'blocked_reason' => null,
                'failed_login_attempts' => 0,
                'lockout_count' => 0,
                'locked_until' => null,
                'force_password_reset' => false,
                'email_verified_at' => now(),
            ];

            if ($account['spatie_role'] === 'instructor') {
                $attributes['bio'] = 'Passionate instructor ready to share knowledge.';
            }

            $user = User::updateOrCreate(['email' => $email], $attributes);

            $spatieRole = Role::where('name', $account['spatie_role'])->first();
            if ($account['email'] === 'sysadmin@lsmout.ac.tz') {
                $sysRoles = Role::whereIn('name', ['super-admin', 'admin', 'system-administrator'])->pluck('name')->all();
                if (!empty($sysRoles)) {
                    $user->syncRoles($sysRoles);
                }
            } elseif ($spatieRole) {
                $user->syncRoles([$spatieRole->name]);
            }

            if ($this->command) {
                $this->command->info(sprintf(
                    '[%s] demo user ensured: %s / %s (branch_id=%s)',
                    $account['spatie_role'],
                    $email,
                    $account['password'] ?? 'password',
                    $branchId ?? 'ALL'
                ));
            }
        }

        // Remove merged/retired demo accounts safely after migrating any authored courses to sysadmin
        $sysAdminUser = User::where('email', 'sysadmin@lsmout.ac.tz')->first();
        $retiredDemoEmails = [
            'superadmin@lsmout.ac.tz',
            'admin@lsmout.ac.tz',
            'director@lsmout.ac.tz',
            'deputy.director@lsmout.ac.tz',
            'branch.manager@lsmout.ac.tz',
            'staff@lsmout.ac.tz',
        ];
        User::whereIn('email', $retiredDemoEmails)->each(function (User $u) use ($sysAdminUser) {
            if ($sysAdminUser) {
                \App\Models\Course::where('instructor_id', $u->id)->update(['instructor_id' => $sysAdminUser->id]);
            }
            $u->syncRoles([]);
            $u->delete();
        });
    }
}
