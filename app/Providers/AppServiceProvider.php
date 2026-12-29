<?php

namespace App\Providers;

use App\Models\Activity;
use App\Models\Candidate;
use App\Models\Contact;
use App\Models\EmailMessage;
use App\Models\Folder;
use App\Models\Job;
use App\Models\JobMatch;
use App\Models\Organization;
use App\Models\User;
use App\Support\DisplayPreferences;
use App\Support\FormCustomization;
use App\Support\NotificationEvents;
use App\Support\RecordEvents;
use Filament\Forms\Components\Field;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        NotificationEvents::register();
        RecordEvents::register();

        $display = function ($component): void {
            $component->defaultDateDisplayFormat(fn (): string => DisplayPreferences::date())
                ->defaultDateTimeDisplayFormat(fn (): string => DisplayPreferences::dateTime());
        };
        Table::configureUsing($display);
        Schema::configureUsing($display);

        // Livewire's own limit is 12 MB; resumes are allowed up to 20 MB.
        config(['livewire.temporary_file_upload.rules' => ['required', 'file', 'max:20480']]);

        // Admin-chosen hidden fields on create forms (see Customization > Creation form).
        Field::configureUsing(
            fn (Field $field) => $field->hidden(fn (Field $component): bool => FormCustomization::isHidden($component))
        );

        Relation::enforceMorphMap([
            'candidate' => Candidate::class,
            'job' => Job::class,
            'organization' => Organization::class,
            'contact' => Contact::class,
            'match' => JobMatch::class,
            'activity' => Activity::class,
            'folder' => Folder::class,
            'email' => EmailMessage::class,
            'user' => User::class,
        ]);

        Gate::before(function (User $user, string $ability, array $arguments = []) {
            if ($user->roles()->where('is_system', true)->where('name', 'Admin')->exists()) {
                return true;
            }

            $subject = $arguments[0] ?? null;

            if (is_string($subject) && class_exists($subject)) {
                $subject = new $subject;
            }

            if (! $subject instanceof Model) {
                return null;
            }

            $permission = static::permissionFor($subject, $ability);

            if (! $permission) {
                return null;
            }

            return $user->hasPermission($permission);
        });
    }

    public static function permissionFor(Model $model, string $ability): ?string
    {
        $entity = match (true) {
            $model instanceof Candidate => 'candidates',
            $model instanceof Job => 'jobs',
            $model instanceof Organization => 'organizations',
            $model instanceof Contact => 'contacts',
            $model instanceof JobMatch => 'matches',
            $model instanceof Activity => 'activities',
            $model instanceof Folder => 'folders',
            default => null,
        };

        if (! $entity) {
            return null;
        }

        $action = match ($ability) {
            'viewAny', 'view' => 'view',
            'create', 'replicate' => 'create',
            'update', 'restore', 'reorder' => 'edit',
            'delete', 'deleteAny', 'forceDelete', 'forceDeleteAny' => 'delete',
            'export' => 'export',
            'import' => 'import',
            default => null,
        };

        return $action ? "{$entity}.{$action}" : null;
    }
}
