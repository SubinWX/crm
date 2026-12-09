<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, LogsActivity, Notifiable;

    public const ROLE_SUPER_ADMIN = 'super_admin';

    public const ROLE_STAFF = 'staff';

    /** Minimal access: may add clients and see only the clients they added. */
    public const ROLE_SUB_ADMIN = 'sub_admin';

    /** The middle role is shown to people as "Admin"; in the code it is still called sub_admin. */
    public const ROLES = [self::ROLE_SUPER_ADMIN => 'Super Admin', self::ROLE_SUB_ADMIN => 'Admin', self::ROLE_STAFF => 'Staff'];

    /**
     * Access a Super Admin can switch on for each person, set in the user form.
     * Users, settings and the activity log always stay with Super Admins.
     */
    public const STAFF_PERMISSIONS = [
        'clients.view' => 'View clients',
        'clients.manage' => 'Add and edit clients',
        'projects.view' => 'View projects',
        'projects.manage' => 'Add and edit projects',
        'hosting.view' => 'View hosting and renewals',
        'hosting.manage' => 'Add and edit hosting and renewals',
        'tasks.manage' => 'Create and update tasks',
        'posters.manage' => 'Upload and edit posters',
        'support.manage' => 'Support tickets',
        'sales.manage' => 'Leads, quotes and proposals',
        'careers.manage' => 'Vacancies and applications',
        'finance.manage' => 'Invoices, payments, expenses, GST',
        'team.manage' => 'Approve leave, manage attendance',
    ];

    /** A longer explanation of each option, shown under its switch in the user form. */
    public const PERMISSION_HINTS = [
        'clients.view' => 'Open the client list, client profiles, contacts and files.',
        'clients.manage' => 'Add, edit, archive and import clients, and upload their files.',
        'projects.view' => 'Open Projects & Services and each project page.',
        'projects.manage' => 'Add, edit and delete projects and their team.',
        'hosting.view' => 'Open Hosting & Renewals and see renewal dates.',
        'hosting.manage' => 'Add and edit hosting records and renewals, and mark them renewed.',
        'tasks.manage' => 'Add tasks and change any task. Everyone can already see tasks.',
        'posters.manage' => 'Upload, edit and delete social media posters.',
        'support.manage' => 'Answer and manage support tickets from clients.',
        'sales.manage' => 'Manage leads, follow-ups, quotes and proposals.',
        'careers.manage' => 'Manage job vacancies and the applications received.',
        'finance.manage' => 'Invoices, payments, expenses and GST reports.',
        'team.manage' => 'Approve leave, manage attendance and holidays, see everyone’s timesheets.',
    ];

    /** The same options grouped the way the menu is, for the user form. */
    public const PERMISSION_GROUPS = [
        'Clients' => ['clients.view', 'clients.manage'],
        'Projects' => ['projects.view', 'projects.manage', 'tasks.manage'],
        'Hosting' => ['hosting.view', 'hosting.manage'],
        'Office' => ['posters.manage'],
        'Sales' => ['sales.manage'],
        'Support' => ['support.manage'],
        'Careers' => ['careers.manage'],
        'Finance' => ['finance.manage'],
        'Team' => ['team.manage'],
    ];

    /**
     * Extra areas a Sub Admin may be given on top of their own clients. These areas show every
     * record in them, not only the Sub Admin's clients, so they are off unless switched on.
     */
    public const SUB_ADMIN_PERMISSIONS = ['sales.manage', 'support.manage', 'careers.manage', 'finance.manage'];

    /**
     * Areas an Admin can only pass on to staff when a Super Admin has given that area to the Admin.
     * The everyday staff areas (clients, tasks, posters) are always theirs to give.
     */
    public const GUARDED_PERMISSIONS = ['sales.manage', 'support.manage', 'careers.manage', 'finance.manage', 'team.manage'];

    /**
     * Areas only a Super Admin can switch on for staff. An Admin sees just the clients they added, so they must not
     * be able to hand out (or, through a staff account, obtain) access to every client, project and hosting record.
     */
    public const SUPER_ADMIN_ONLY_PERMISSIONS = ['clients.view', 'clients.manage', 'projects.view', 'projects.manage', 'hosting.view', 'hosting.manage'];

    /**
     * The access options $this person may tick for someone with the given role.
     * Super Admins may tick anything that exists for the role. Admins manage Staff only, and cannot
     * hand out a guarded area they have not been given themselves.
     */
    public function assignablePermissions(string $role): array
    {
        if ($this->isSuperAdmin()) {
            return self::grantable($role);
        }
        if (! $this->isSubAdmin() || $role !== self::ROLE_STAFF) {
            return [];
        }

        return array_values(array_filter(self::grantable($role), fn ($permission) => ! in_array($permission, self::SUPER_ADMIN_ONLY_PERMISSIONS, true)
            && (! in_array($permission, self::GUARDED_PERMISSIONS, true) || $this->hasPermission($permission))));
    }

    /** The options that can be ticked for a role. Super Admins have everything, so nothing is ticked for them. */
    public static function grantable(string $role): array
    {
        return match ($role) {
            self::ROLE_STAFF => array_keys(self::STAFF_PERMISSIONS),
            self::ROLE_SUB_ADMIN => self::SUB_ADMIN_PERMISSIONS,
            default => [],
        };
    }

    protected $fillable = [
        'name', 'email', 'password', 'phone', 'alt_phone', 'date_of_birth', 'joined_on', 'avatar_path',
        'gender', 'personal_email', 'address', 'city', 'state', 'pincode', 'nationality', 'blood_group',
        'emergency_name', 'emergency_relation', 'emergency_phone', 'emergency_alt_phone', 'role', 'job_role_id', 'is_active', 'permissions',
        'invitation_token', 'invited_at', 'invited_by', 'last_login_at',
    ];

    protected $hidden = ['password', 'remember_token', 'invitation_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'invited_at' => 'datetime',
            'last_login_at' => 'datetime',
            'date_of_birth' => 'date',
            'joined_on' => 'date',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'permissions' => 'array',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'team_chat_read_at' => 'datetime',
            'tour_seen_at' => 'datetime',
        ];
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    /** Someone who looks after other people: Super Admins, Admins and staff who manage the team. */
    public function isManager(): bool
    {
        return $this->isSuperAdmin() || ($this->is_active && ($this->isSubAdmin() || $this->hasPermission('team.manage')));
    }

    public function isSubAdmin(): bool
    {
        return $this->role === self::ROLE_SUB_ADMIN;
    }

    public function hasPermission(string $permission): bool
    {
        if (! $this->is_active) {
            return false;
        }
        if ($this->isSuperAdmin()) {
            return true;
        }
        $granted = $this->permissions ?? [];
        if ($this->isSubAdmin()) {
            // Always their own clients and those clients' hosting (which ones is decided by the "client.access" gate), plus any extra area switched on for them.
            return in_array($permission, ['clients.view', 'hosting.view'], true)
                || (in_array($permission, self::SUB_ADMIN_PERMISSIONS, true) && in_array($permission, $granted, true));
        }
        // Being able to change an area implies being able to see it.
        if (str_ends_with($permission, '.view') && in_array(substr($permission, 0, -5).'.manage', $granted, true)) {
            return true;
        }

        return in_array($permission, $granted, true);
    }

    /** Two-step login is on once the authenticator app has been confirmed with a code. */
    public function hasTwoFactor(): bool
    {
        return $this->two_factor_confirmed_at !== null && filled($this->two_factor_secret);
    }

    /** A Super Admin who still has to set it up because "Require two-step login for Super Admins" is on. */
    public function mustSetUpTwoFactor(): bool
    {
        return $this->isSuperAdmin() && ! $this->hasTwoFactor() && setting('require_two_factor') === '1';
    }

    /** Each recovery code signs in once. Returns false when the code is not one of the unused ones. */
    public function useRecoveryCode(string $code): bool
    {
        $code = strtolower(preg_replace('/\s+/', '', $code));
        $codes = $this->two_factor_recovery_codes ?? [];
        foreach ($codes as $index => $stored) {
            if (hash_equals($stored, $code)) {
                unset($codes[$index]);
                $this->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();

                return true;
            }
        }

        return false;
    }

    public function clearTwoFactor(): void
    {
        $this->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null])->save();
    }

    /** Projects this person is on the team of. */
    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class);
    }

    public function timeEntries(): HasMany
    {
        return $this->hasMany(TimeEntry::class);
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    /** Super Admins and Staff are the working team for timesheets, leave and attendance. Sub Admins are outside it. */
    public function scopeTeam(Builder $query): Builder
    {
        return $query->where('role', '!=', self::ROLE_SUB_ADMIN);
    }

    /** What the person does (Manager, Developer…). Their access level is the separate "role" column. */
    public function jobRole(): BelongsTo
    {
        return $this->belongsTo(Lookup::class, 'job_role_id');
    }

    /** The job role when one is set, otherwise the access level: the short label shown under a person's name. */
    public function getTitleLabelAttribute(): string
    {
        return $this->jobRole?->name ?? $this->role_label;
    }

    public function equipment(): HasMany
    {
        return $this->hasMany(Equipment::class);
    }

    /** Notes of meetings held with this person. */
    public function meetingNotes(): HasMany
    {
        return $this->hasMany(MeetingNote::class);
    }

    /** The other people whose profile, meeting notes and documents $this person looks after. See managesProfileOf(). */
    public function managedPeople(): Builder
    {
        $query = static::query()->where('id', '!=', $this->id);
        if ($this->isSuperAdmin()) {
            return $query;
        }

        return $this->is_active && ($this->isSubAdmin() || $this->hasPermission('team.manage')) ? $query->where('role', self::ROLE_STAFF) : $query->whereRaw('1 = 0');
    }

    public const GENDERS = ['male' => 'Male', 'female' => 'Female', 'other' => 'Other'];

    public const BLOOD_GROUPS = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

    /**
     * Whether $this person may open and edit $other's profile and write meeting notes about them:
     * Super Admins for anyone, Admins for Staff, and leave/attendance managers for the working team.
     */
    public function managesProfileOf(User $other): bool
    {
        if (! $this->is_active || $this->is($other)) {
            return false;
        }

        return $this->isSuperAdmin()
            || ($this->isSubAdmin() && $other->role === self::ROLE_STAFF)
            || ($this->hasPermission('team.manage') && $other->role === self::ROLE_STAFF);
    }

    /** Which sign-in page this account uses: "admin" (/login, Super Admins and Sub Admins) or "staff" (/staff). */
    public function loginArea(): string
    {
        return $this->role === self::ROLE_STAFF ? 'staff' : 'admin';
    }

    public function loginUrl(): string
    {
        return $this->loginArea() === 'staff' ? route('staff.login') : route('login');
    }

    public function hasPendingInvitation(): bool
    {
        return $this->password === null;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeSuperAdmins(Builder $query): Builder
    {
        return $query->where('role', self::ROLE_SUPER_ADMIN);
    }

    /** Active Super Admins: recipients of every internal notification and valid "Payment To" choices. */
    public static function activeSuperAdmins()
    {
        return static::query()->active()->superAdmins()->orderBy('name')->get();
    }

    /** URL of the headshot, or null. The timestamp busts the browser cache after a replacement. */
    public function avatarUrl(): ?string
    {
        return $this->avatar_path ? route('users.avatar', ['user' => $this->id, 'v' => $this->updated_at?->timestamp]) : null;
    }

    public function getRoleLabelAttribute(): string
    {
        return self::ROLES[$this->role] ?? $this->role;
    }
}
