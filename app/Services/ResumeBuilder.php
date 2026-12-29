<?php

namespace App\Services;

use App\Models\Candidate;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * Turns a candidate plus the Administration > Resumes settings into the
 * data a resume view needs: which sections, branding and font to use.
 */
class ResumeBuilder
{
    public const VERSIONS = ['original' => 'Original', 'branded' => 'Branded', 'custom' => 'Custom'];

    private const DEFAULT_SECTIONS = ['summary', 'experience', 'education', 'skills', 'languages', 'contact'];

    /**
     * @return array<string, mixed>
     */
    public function build(Candidate $candidate, string $version): array
    {
        $account = Auth::user()->account;
        $version = array_key_exists($version, self::VERSIONS) ? $version : 'original';

        $sections = self::DEFAULT_SECTIONS;
        $font = 'sans';
        $logo = null;
        $watermark = null;
        $sender = null;

        if ($version === 'custom') {
            $custom = $account->setting('resume.custom', []);
            $sections = $custom['sections'] ?? ['summary', 'experience', 'education', 'skills'];
            $font = $custom['font'] ?? 'sans';
            $sender = collect(['name', 'address', 'email', 'website'])->map(fn (string $key) => $custom["organization_{$key}"] ?? null)->filter()->implode(' · ');
        }

        if ($version === 'branded' && $account->setting('resume.branded.enabled')) {
            $branded = $account->setting('resume.branded', []);
            $logo = filled($branded['logo'] ?? null) ? Storage::disk('public')->url($branded['logo']) : null;
            $watermark = $branded['watermark'] ?? null;
        }

        if (! $account->setting('resume.general.show_contact_details', true)) {
            $sections = array_values(array_diff($sections, ['contact']));
        }

        return [
            'candidate' => $candidate->loadMissing(['experiences', 'educations', 'skills']),
            'sections' => $sections,
            'font' => $font,
            'logo' => $logo,
            'watermark' => $watermark,
            'sender' => $sender,
            'version' => $version,
        ];
    }
}
