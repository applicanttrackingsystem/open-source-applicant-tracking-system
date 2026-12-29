<?php

namespace App\Filament\Resources\Contacts;

use App\Enums\GuestStatus;
use App\Filament\Guest\GuestActions;
use App\Models\Candidate;
use App\Models\Contact;
use App\Models\Job;
use App\Models\Organization;
use App\Support\Options;
use App\Support\Terminology;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;

/**
 * Actions shared by the contact list and the contact page.
 */
class ContactActions
{
    public static function newContact(): CreateAction
    {
        return CreateAction::make('newContact')
            ->model(Contact::class)
            ->label('New Contact')
            ->icon('heroicon-o-identification')
            ->modalHeading('Create Contact')
            ->modalDescription('Contacts are people at your '.strtolower(Terminology::organization()).'s. You can convert them into guests later.')
            ->modalWidth('2xl')
            ->createAnother(false)
            ->schema(fn (): array => ContactForm::components())
            ->mutateDataUsing(fn (array $data): array => self::stamp($data))
            ->successRedirectUrl(fn (Contact $record): string => ContactResource::getUrl('view', ['record' => $record]));
    }

    public static function newGuest(): CreateAction
    {
        return CreateAction::make('newGuest')
            ->model(Contact::class)
            ->label('New Guest')
            ->icon('heroicon-o-user-plus')
            ->modalHeading('Create Guest')
            ->modalDescription('The guest is mailed a sign-in link to follow the jobs you choose.')
            ->modalWidth('2xl')
            ->createAnother(false)
            ->schema(fn (): array => [...ContactForm::components(emailRequired: true), ...self::accessFields()])
            ->using(function (array $data): Contact {
                $access = ['access_level' => $data['access_level'], 'job_ids' => $data['job_ids'] ?? []];
                unset($data['access_level'], $data['job_ids']);

                $contact = Contact::query()->create(self::stamp($data));
                self::grant($contact, $access);
                GuestActions::deliver($contact);

                return $contact;
            })
            ->successRedirectUrl(fn (Contact $record): string => ContactResource::getUrl('view', ['record' => $record]));
    }

    public static function convertToGuest(): Action
    {
        return Action::make('convertToGuest')
            ->label('Convert to Guest')
            ->icon('heroicon-o-user-plus')
            ->visible(fn (Contact $record): bool => ! $record->isGuest() && self::mayEdit($record))
            ->modalDescription('The contact is mailed a sign-in link to follow the jobs you choose.')
            ->schema(fn (Contact $record): array => self::accessFields($record->organization_id))
            ->action(function (Contact $record, array $data): void {
                if (blank($record->email)) {
                    Notification::make()->title('Add an email address first')->danger()->send();

                    return;
                }

                self::grant($record, $data);
                GuestActions::deliver($record);
            });
    }

    public static function linkCandidate(): Action
    {
        return Action::make('linkCandidate')
            ->label('Link to Candidate')
            ->icon('heroicon-o-link')
            ->visible(fn (Contact $record): bool => self::mayEdit($record) && (bool) auth()->user()?->hasPermission('candidates.view'))
            ->fillForm(fn (Contact $record): array => ['linked_candidate_id' => $record->linked_candidate_id])
            ->schema([
                Select::make('linked_candidate_id')
                    ->label('Candidate')
                    ->helperText('Leave empty to remove the link.')
                    ->searchable()
                    ->getSearchResultsUsing(fn (string $search): array => Candidate::query()->where('full_name', 'like', "%{$search}%")->limit(50)->pluck('full_name', 'id')->all())
                    ->getOptionLabelUsing(fn ($value): ?string => Candidate::query()->find($value)?->full_name)
                    ->options(fn (): array => Candidate::query()->orderBy('full_name')->limit(50)->pluck('full_name', 'id')->all()),
            ])
            ->action(function (Contact $record, array $data): void {
                $id = $data['linked_candidate_id'] ?? null;
                abort_if($id && ! Candidate::query()->whereKey($id)->exists(), 404);
                $record->update(['linked_candidate_id' => $id]);
            });
    }

    public static function move(): Action
    {
        return Action::make('move')
            ->label('Move')
            ->icon('heroicon-o-arrows-right-left')
            ->visible(fn (Contact $record): bool => self::mayEdit($record))
            ->modalHeading('Move to another '.strtolower(Terminology::organization()))
            ->modalDescription(fn (Contact $record): ?string => $record->isGuest() ? 'Guest access to the current jobs is removed. Convert to guest again after moving.' : null)
            ->fillForm(fn (Contact $record): array => ['organization_id' => $record->organization_id])
            ->schema([
                Select::make('organization_id')->label(Terminology::organization())->required()->searchable()
                    ->options(fn (): array => Organization::query()->orderBy('name')->pluck('name', 'id')->all()),
            ])
            ->action(function (Contact $record, array $data): void {
                $organization = Organization::query()->findOrFail($data['organization_id']);

                if ($organization->id === $record->organization_id) {
                    return;
                }

                $record->guestAccess()->delete();
                $record->update(['organization_id' => $organization->id, 'guest_status' => GuestStatus::NotConverted]);
                Notification::make()->title('Moved to '.$organization->name)->success()->send();
            });
    }

    public static function mayEdit(Contact $record): bool
    {
        return (bool) auth()->user()?->can('update', $record);
    }

    /** @return array<int, Select> */
    private static function accessFields(?int $organizationId = null): array
    {
        return [
            Select::make('access_level')
                ->label('Access level')
                ->options(Options::guestAccessLevels())
                ->default(fn () => auth()->user()?->account?->setting('guest_defaults.access_level') ?: 'all')
                ->required()
                ->live()
                ->native(false),
            Select::make('job_ids')
                ->label('Jobs')
                ->multiple()
                ->required()
                ->visible(fn (Get $get): bool => $get('access_level') === 'specific')
                ->options(fn (Get $get): array => Job::query()
                    ->where('organization_id', $organizationId ?? $get('organization_id'))
                    ->orderBy('position_name')->pluck('position_name', 'id')->all()),
        ];
    }

    /** Records the jobs a contact may follow and marks them as invited. */
    private static function grant(Contact $contact, array $data): void
    {
        $account = auth()->user()->account;
        $row = [
            'access_level' => $data['access_level'],
            'can_see_notes' => (bool) $account?->setting('guest_defaults.can_see_notes'),
            'can_see_attachments' => (bool) $account?->setting('guest_defaults.can_see_attachments'),
            'invited_at' => now(),
        ];
        // Only jobs of the contact's own client can be shared.
        $jobs = $data['access_level'] === 'specific'
            ? Job::query()->where('organization_id', $contact->organization_id)->whereKey($data['job_ids'] ?? [])->pluck('id')->all()
            : [null];

        $contact->guestAccess()->delete();

        foreach ($jobs as $jobId) {
            $contact->guestAccess()->create($row + ['job_id' => $jobId]);
        }

        $contact->update(['guest_status' => GuestStatus::Invited]);
    }

    private static function stamp(array $data): array
    {
        return $data + [
            'account_id' => auth()->user()->account_id,
            'created_by' => auth()->id(),
            'owner_id' => auth()->id(),
        ];
    }
}
