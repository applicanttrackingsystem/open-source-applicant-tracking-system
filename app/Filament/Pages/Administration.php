<?php

namespace App\Filament\Pages;

use App\Filament\Pages\Administration\AccountSettings;
use App\Filament\Pages\Administration\AiSettingsPage;
use App\Filament\Pages\Administration\ArchiveData;
use App\Filament\Pages\Administration\CareerPageSettings;
use App\Filament\Pages\Administration\Customization\Sections\CustomizationHub;
use App\Filament\Pages\Administration\Features;
use App\Filament\Pages\Administration\JobBoards;
use App\Filament\Pages\Administration\MailSettingsPage;
use App\Filament\Pages\Administration\ManageAccount;
use App\Filament\Pages\Administration\OutsideServicesPage;
use App\Filament\Pages\Administration\Resumes\BrandedResume;
use App\Filament\Pages\Administration\Resumes\CustomResume;
use App\Filament\Pages\Administration\Resumes\GeneralResume;
use App\Filament\Pages\Administration\SubscriptionDetails;
use App\Filament\Pages\Administration\Support;
use App\Filament\Resources\Administration\ActivityLogs\ActivityLogsResource;
use App\Filament\Resources\Administration\ApiTokens\ApiTokensResource;
use App\Filament\Resources\Administration\AuditLogs\AuditLogsResource;
use App\Filament\Resources\Administration\Automations\AutomationsResource;
use App\Filament\Resources\Administration\CustomFields\CustomFieldsResource;
use App\Filament\Resources\Administration\DataImports\DataImportsResource;
use App\Filament\Resources\Administration\DropReasons\DropReasonsResource;
use App\Filament\Resources\Administration\EmailIntegrations\EmailIntegrationsResource;
use App\Filament\Resources\Administration\EmailTemplates\EmailTemplatesResource;
use App\Filament\Resources\Administration\Gdpr\GdprTrackingResource;
use App\Filament\Resources\Administration\Industries\IndustriesResource;
use App\Filament\Resources\Administration\JobTemplates\JobTemplatesResource;
use App\Filament\Resources\Administration\Pipelines\PipelinesResource;
use App\Filament\Resources\Administration\Roles\RolesResource;
use App\Filament\Resources\Administration\Skills\SkillsResource;
use App\Filament\Resources\Administration\Tags\TagsResource;
use App\Filament\Resources\Administration\UserGroups\UserGroupsResource;
use App\Filament\Resources\Administration\Users\UsersResource;
use App\Filament\Resources\Administration\Webhooks\WebhooksResource;
use App\Filament\Support\AdministrationOnly;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class Administration extends Page
{
    use AdministrationOnly;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|\UnitEnum|null $navigationGroup = 'Setup & Insights';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Administration';

    protected static ?string $title = 'Administration';

    protected static ?string $slug = 'administration';

    public function getBreadcrumbs(): array
    {
        return [];
    }

    /**
     * @param  array<string, string>  $links  label => url
     */
    protected function tile(string $title, string $description, string $icon, array $links): Section
    {
        return Section::make($title)
            ->description($description)
            ->icon($icon)
            ->schema([
                Actions::make(collect($links)->map(
                    fn (string $url, string $label): Action => Action::make(str($label)->slug()->toString())->label($label)->url($url)->link()
                )->values()->all()),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Text::make('Account overview, data, integrations and the way your workspace is customised.'),
            Grid::make(['default' => 1, 'md' => 2])->schema([
                $this->tile('People & Access', 'Account details, users, roles, groups and guests.', 'heroicon-o-user-group', [
                    'Account details' => AccountSettings::getUrl(),
                    'Users' => UsersResource::getUrl(),
                    'Roles' => RolesResource::getUrl(),
                    'Groups' => UserGroupsResource::getUrl(),
                    'Overview' => ManageAccount::getUrl(),
                ]),
                ...(AiSettingsPage::canAccess() ? [$this->tile('AI', 'Choose the AI provider and model Copilot uses.', 'heroicon-o-sparkles', [
                    'AI settings' => AiSettingsPage::getUrl(),
                ])] : []),
                $this->tile('Data & Logs', 'Track activity logs and import data.', 'heroicon-o-circle-stack', [
                    'Data import' => DataImportsResource::getUrl(),
                    'Logs' => ActivityLogsResource::getUrl(),
                    'Security log' => AuditLogsResource::getUrl(),
                    'GDPR tracking' => GdprTrackingResource::getUrl(),
                    'Archived data' => ArchiveData::getUrl(),
                ]),
                $this->tile('Connections', 'Email, SMS and other outside services, API keys and webhooks.', 'heroicon-o-puzzle-piece', [
                    'Mailboxes' => EmailIntegrationsResource::getUrl(),
                    'Email templates' => EmailTemplatesResource::getUrl(),
                    'Mail server' => MailSettingsPage::getUrl(),
                    ...(OutsideServicesPage::canAccess() ? ['Outside services' => OutsideServicesPage::getUrl()] : []),
                    ...(ApiTokensResource::canAccess() ? ['Open API' => ApiTokensResource::getUrl(), 'Webhooks' => WebhooksResource::getUrl()] : []),
                ]),
                ...(AutomationsResource::canAccess() ? [$this->tile('Automations', 'Rules that notify, tag, email or create tasks for you.', 'heroicon-o-bolt', [
                    'Automations' => AutomationsResource::getUrl(),
                ])] : []),
                $this->tile('Features', 'Switch parts of the workspace on or off.', 'heroicon-o-sparkles', [
                    'Features' => Features::getUrl(),
                ]),
                $this->tile('Resumes', 'How resumes look when shared.', 'heroicon-o-document-text', [
                    'General' => GeneralResume::getUrl(),
                    'Branded resume' => BrandedResume::getUrl(),
                    'Custom resume' => CustomResume::getUrl(),
                ]),
                $this->tile('Support', 'Guides, system status and who to ask for help.', 'heroicon-o-lifebuoy', [
                    'Support' => Support::getUrl(),
                ]),
                $this->tile('Plan & Billing', 'Your plan, seats and what this account holds.', 'heroicon-o-credit-card', [
                    'Subscription' => SubscriptionDetails::getUrl(),
                ]),
                $this->tile('Careers Site', 'Switch on and design your career page.', 'heroicon-o-globe-alt', [
                    'Career page' => CareerPageSettings::getUrl(),
                ]),
                $this->tile('Job Posting', 'Where your jobs are published.', 'heroicon-o-briefcase', [
                    'Job boards' => JobBoards::getUrl(),
                ]),
                $this->tile('Workspace Setup', 'Custom fields, pipelines, tags, skills, industries and drop reasons.', 'heroicon-o-adjustments-horizontal', [
                    'Customization' => CustomizationHub::getUrl(),
                    'Custom fields' => CustomFieldsResource::getUrl(),
                    'Pipelines' => PipelinesResource::getUrl(),
                    'Job templates' => JobTemplatesResource::getUrl(),
                    'Tags' => TagsResource::getUrl(),
                    'Skills' => SkillsResource::getUrl(),
                    'Industries' => IndustriesResource::getUrl(),
                    'Drop reasons' => DropReasonsResource::getUrl(),
                ]),
            ]),
        ]);
    }
}
