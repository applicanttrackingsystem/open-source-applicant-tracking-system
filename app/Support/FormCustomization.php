<?php

namespace App\Support;

use App\Models\Candidate;
use App\Models\Contact;
use App\Models\Job;
use App\Models\Organization;
use Filament\Forms\Components\Field;
use Illuminate\Support\Facades\Auth;

/**
 * Optional create-form fields an admin may hide, per record type.
 * Only fields listed here can be hidden; required ones never appear.
 */
class FormCustomization
{
    /**
     * @return array<string, array{label: string, model: class-string, fields: array<string, string>}>
     */
    public static function entities(): array
    {
        return [
            'candidate' => ['label' => 'Candidate', 'model' => Candidate::class, 'fields' => [
                'gender' => 'Gender', 'birthdate' => 'Birth date', 'address' => 'Address', 'nationalities' => 'Nationalities', 'languages' => 'Languages',
                'current_company' => 'Current company', 'current_position' => 'Current position', 'current_department' => 'Current department',
                'years_of_experience' => 'Years of experience', 'notice_period' => 'Notice period', 'current_salary' => 'Current salary', 'expected_salary' => 'Expected salary',
                'diploma' => 'Diploma', 'university' => 'University', 'graduation_date' => 'Graduation date', 'skype' => 'Skype', 'other_contact' => 'Other contact',
                'referrer_name' => 'Referrer', 'vendor_name' => 'Vendor', 'reference_name' => 'Reference', 'description' => 'Description',
            ]],
            'job' => ['label' => 'Job', 'model' => Job::class, 'fields' => [
                'reference' => 'Reference', 'headcount' => 'Headcount', 'experience_level' => 'Experience level', 'office_address' => 'Office address',
                'min_salary' => 'Minimum salary', 'max_salary' => 'Maximum salary', 'open_date' => 'Open date', 'expected_close_date' => 'Expected close date',
                'package_details' => 'Package details', 'requirements' => 'Requirements',
            ]],
            'organization' => ['label' => Terminology::organization(), 'model' => Organization::class, 'fields' => [
                'website' => 'Website', 'address' => 'Address', 'description' => 'Description', 'industry_id' => 'Industry', 'location' => 'Location',
            ]],
            'contact' => ['label' => 'Contact', 'model' => Contact::class, 'fields' => [
                'display_name' => 'Display name', 'phone' => 'Phone', 'location' => 'Location', 'gender' => 'Gender', 'linkedin_url' => 'LinkedIn URL', 'description' => 'Description',
            ]],
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function hiddenFields(string $entity): array
    {
        return Auth::user()?->account?->setting("hidden_fields.{$entity}", []) ?? [];
    }

    public static function isHidden(Field $field): bool
    {
        if ($field->getRecord() !== null) {
            return false;
        }

        $model = $field->getModel();

        foreach (static::entities() as $key => $entity) {
            if ($entity['model'] === $model && array_key_exists($field->getName(), $entity['fields'])) {
                return in_array($field->getName(), static::hiddenFields($key), true);
            }
        }

        return false;
    }
}
