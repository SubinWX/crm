<?php

namespace App\Providers;

use App\Http\Middleware\EnsurePortalEmailIsVerified;
use App\Http\Middleware\EnsurePortalUserIsActive;
use App\Http\Middleware\EnsureTwoFactorSetUp;
use App\Http\Middleware\EnsureUserIsActive;
use App\Models\Announcement;
use App\Models\Client;
use App\Models\ClientFile;
use App\Models\Equipment;
use App\Models\Expense;
use App\Models\HostingRecord;
use App\Models\Invoice;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Models\Lead;
use App\Models\LeaveRequest;
use App\Models\Payment;
use App\Models\Policy;
use App\Models\PortalUser;
use App\Models\Poster;
use App\Models\Project;
use App\Models\Quote;
use App\Models\QuoteTemplate;
use App\Models\Renewal;
use App\Models\Setting;
use App\Models\SupportTicket;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\User;
use App\Support\Branding;
use App\Support\MailSettings;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Relation::enforceMorphMap([
            'announcement' => Announcement::class,
            'policy' => Policy::class,
            'user' => User::class,
            'client' => Client::class,
            'client_file' => ClientFile::class,
            'hosting' => HostingRecord::class,
            'invoice' => Invoice::class,
            'payment' => Payment::class,
            'expense' => Expense::class,
            'poster' => Poster::class,
            'task' => Task::class,
            'equipment' => Equipment::class,
            'lead' => Lead::class,
            'quote' => Quote::class,
            'quote_template' => QuoteTemplate::class,
            'project' => Project::class,
            'renewal' => Renewal::class,
            'support_ticket' => SupportTicket::class,
            'portal_user' => PortalUser::class,
            'time_entry' => TimeEntry::class,
            'leave_request' => LeaveRequest::class,
            'job_vacancy' => JobVacancy::class,
            'job_application' => JobApplication::class,
        ]);

        // The app name set in Settings → Branding also names outgoing emails.
        $this->app->booted(function () {
            try {
                $name = Branding::name();
                config(['app.name' => $name, 'mail.from.name' => $name]);
                // The email server chosen in Settings → Email & WhatsApp, if one is connected.
                MailSettings::apply();
            } catch (\Throwable) {
                // settings table not migrated yet
            }
        });

        // Queue workers run for a long time: re-read the email server before each job so a change takes effect at once.
        Queue::before(function () {
            Setting::flush();
            MailSettings::apply();
        });

        // On the live site everything is HTTPS: links are generated as https and the sign-in cookie is never sent over plain http.
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
            if (config('session.secure') === null) {
                config(['session.secure' => true]);
            }
        }

        // These checks must also run on every Livewire action, not only when a page is first opened:
        // otherwise a deactivated person could keep working in a tab they already had open.
        Livewire::addPersistentMiddleware([
            EnsureUserIsActive::class, EnsurePortalUserIsActive::class,
            EnsureTwoFactorSetUp::class, EnsurePortalEmailIsVerified::class,
        ]);

        $this->registerGates();
        $this->registerAuthActivity();
    }

    protected function registerGates(): void
    {
        // Deactivated accounts lose every ability immediately.
        Gate::before(fn (User $user) => $user->is_active ? null : false);

        // Super Admin only: users, settings, activity log and everything financial
        // (invoices, payments, expenses and their attachments).
        Gate::define('admin', fn (User $user) => $user->isSuperAdmin());
        // Finance: Super Admins, and anyone given "Invoices, payments, expenses and GST reports".
        Gate::define('finance', fn (User $user) => $user->hasPermission('finance.manage'));

        foreach (array_keys(User::STAFF_PERMISSIONS) as $permission) {
            Gate::define($permission, fn (User $user) => $user->hasPermission($permission));
        }

        // Adding a client: Super Admins, Staff who manage clients, and Sub Admins.
        Gate::define('clients.create', fn (User $user) => $user->isSubAdmin() || $user->hasPermission('clients.manage'));

        // Opening one particular client. Sub Admins are limited to clients they added.
        Gate::define('client.access', fn (User $user, Client $client) => $user->hasPermission('clients.view')
            && (! $user->isSubAdmin() || (int) $client->created_by === $user->id));

        // Changing a client's details, contacts and files. Staff need clients.manage;
        // Sub Admins may do it for the clients they added. Archiving, deleting and renewals stay with clients.manage.
        Gate::define('client.update', fn (User $user, Client $client) => $user->hasPermission('clients.manage')
            || ($user->isSubAdmin() && (int) $client->created_by === $user->id));

        // Support portal accounts: Super Admins manage all of them; Sub Admins add and manage their own.
        Gate::define('portal-users.manage', fn (User $user) => $user->isSuperAdmin() || $user->isSubAdmin());

        // Staff accounts and their access: Super Admins and Admins. (Admin accounts themselves stay with Super Admins: the "admin" gate.)
        Gate::define('staff.manage', fn (User $user) => $user->isSuperAdmin() || $user->isSubAdmin());

        // Shared team areas (tasks, posters, the hosting overview): everyone except Sub Admins.
        Gate::define('workspace', fn (User $user) => ! $user->isSubAdmin());
        Gate::define('tasks.view', fn (User $user) => ! $user->isSubAdmin());
        Gate::define('posters.view', fn (User $user) => ! $user->isSubAdmin());
    }

    protected function registerAuthActivity(): void
    {
        // Only team sign-ins (the "web" guard) go in the activity log. Support portal
        // accounts use the "portal" guard and are tracked on the Portal Users screen instead.
        Event::listen(function (Login $event) {
            if ($event->guard !== 'web' || ! $event->user instanceof User) {
                return;
            }
            $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
            activity('login', $event->user->name.' signed in', $event->user, [], $event->user->id);
        });

        Event::listen(function (Logout $event) {
            if ($event->guard === 'web' && $event->user instanceof User) {
                activity('logout', $event->user->name.' signed out', $event->user, [], $event->user->id);
            }
        });

        Event::listen(function (Failed $event) {
            if ($event->guard !== 'web') {
                return;
            }
            $user = $event->user instanceof User ? $event->user : null;
            activity('login_failed', 'Failed sign-in attempt for '.($event->credentials['email'] ?? 'unknown'), $user, [], $user?->id);
        });

        Event::listen(function (PasswordReset $event) {
            if ($event->user instanceof User) {
                activity('password_reset', $event->user->name.' reset their password', $event->user, [], $event->user->id);
            }
        });
    }
}
