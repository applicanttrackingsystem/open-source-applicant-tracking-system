<?php

namespace App\Services\Reports;

use App\Support\Terminology;
use Illuminate\Support\Carbon;

/**
 * The reports offered under Reports, grouped by category, and the code that runs each one.
 *
 * Every report returns: stats (label => value), chart (type, labels, datasets) and table (columns, rows).
 */
class ReportCatalog
{
    /**
     * @return array<string, array{label: string, description: string}>
     */
    public static function categories(): array
    {
        return [
            'candidates' => ['label' => 'Candidates', 'description' => 'Where candidates come from and who brings them in.'],
            'hiring-performance' => ['label' => 'Hiring Performance', 'description' => 'Matches, pipeline conversion, sources, speed and drops.'],
            'jobs' => ['label' => 'Jobs', 'description' => 'Jobs by status and by '.Terminology::organization().'.'],
            'leaderboard' => ['label' => 'Leaderboard', 'description' => 'How each team member is doing.'],
            'sales' => ['label' => 'Sales', 'description' => Terminology::organization().' pipeline and hires.'],
        ];
    }

    /**
     * @return array<string, array{category: string, group: string, title: string, description: string}>
     */
    public static function reports(): array
    {
        $r = fn (string $category, string $group, string $title, string $description) => [
            'category' => $category,
            'group' => Terminology::text($group),
            'title' => Terminology::text($title),
            'description' => Terminology::text($description),
        ];

        return [
            'candidates-created' => $r('candidates', 'Overview', 'Candidates created', 'New candidates per month.'),
            'candidates-by-source' => $r('candidates', 'Source', 'Candidates by source', 'Candidates grouped by where they came from.'),
            'candidates-by-application-channel' => $r('candidates', 'Source', 'Candidates by application channel', 'Candidates who are matched to a job, by channel.'),
            'candidates-by-sourcing-channel' => $r('candidates', 'Source', 'Candidates by sourcing channel', 'Candidates not yet matched to a job, by channel.'),
            'candidates-by-referrer' => $r('candidates', 'Source', 'Candidates by referrer', 'Candidates grouped by who referred them.'),
            'sourced-candidates-by-user' => $r('candidates', 'Source', 'Sourced candidates by user', 'Candidates added, per team member.'),
            'candidates-source-over-time' => $r('candidates', 'Source over time', 'Candidates by source over time', 'Monthly candidates per source.'),
            'applied-candidates-over-time-by-application-channel' => $r('candidates', 'Source over time', 'Applied candidates over time by channel', 'Monthly matched candidates per channel.'),
            'sourced-candidates-over-time-by-sourcing-channel' => $r('candidates', 'Source over time', 'Sourced candidates over time by channel', 'Monthly unmatched candidates per channel.'),
            'referred-candidates-over-time-by-referrer' => $r('candidates', 'Source over time', 'Referred candidates over time', 'Monthly referred candidates per referrer.'),
            'sourced-candidates-over-time-by-user' => $r('candidates', 'Source over time', 'Sourced candidates over time by user', 'Monthly candidates added per team member.'),

            'placements-made' => $r('hiring-performance', 'Overview', 'Hires made', 'Hires per month.'),
            'matches-created' => $r('hiring-performance', 'Overview', 'Matches created', 'New matches per month.'),
            'resumes-created' => $r('hiring-performance', 'Overview', 'Resumes added', 'Resumes uploaded per month.'),
            'recruitment-funnel' => $r('hiring-performance', 'Pipeline performance', 'Recruitment funnel', 'How many matches reach each key stage.'),
            'recruitment-performance-by-owner' => $r('hiring-performance', 'Pipeline performance', 'Recruitment performance by match owner', 'Key stages reached, per match owner.'),
            'recruitment-performance-by-job' => $r('hiring-performance', 'Pipeline performance', 'Recruitment performance by job', 'Key stages reached, per job.'),
            'key-stage-table' => $r('hiring-performance', 'Pipeline performance', 'Key pipeline stages by job', 'Matches per key stage and job.'),
            'submitted-to-interview-ratio' => $r('hiring-performance', 'Pipeline ratios', 'Submitted to interview ratio', 'Share of submitted matches that reach interview.'),
            'interview-to-offer-ratio' => $r('hiring-performance', 'Pipeline ratios', 'Interview to offer ratio', 'Share of interviewed matches that reach offer.'),
            'offer-to-placement-ratio' => $r('hiring-performance', 'Pipeline ratios', 'Offer to :hire ratio', 'Share of offers that end in a hire.'),
            'submitted-to-placement-ratio' => $r('hiring-performance', 'Pipeline ratios', 'Submitted to :hire ratio', 'Share of submitted matches that end in a hire.'),
            'added-to-submitted-ratio' => $r('hiring-performance', 'Pipeline ratios', 'Added to submitted ratio', 'Share of all matches that get submitted.'),
            'added-to-placement-ratio' => $r('hiring-performance', 'Pipeline ratios', 'Added to :hire ratio', 'Share of all matches that end in a hire.'),
            'application-channel-performance' => $r('hiring-performance', 'Source performance', 'Application channel performance', 'Matches and hires per application channel.'),
            'sourcing-channel-performance' => $r('hiring-performance', 'Source performance', 'Sourcing channel performance', 'Matches and hires per sourcing channel.'),
            'referrer-performance' => $r('hiring-performance', 'Source performance', 'Referrer performance', 'Matches and hires per referrer.'),
            'sourced-candidates-performance-by-user' => $r('hiring-performance', 'Source performance', 'Sourced candidates performance by user', 'Matches and hires per sourcing user.'),
            'avg-time-to-placement' => $r('hiring-performance', 'Velocity', 'Average time to :hire', 'Days from match to hire, per job.'),
            'dropped-candidates-by-reason' => $r('hiring-performance', 'Drops', 'Dropped candidates by reason', 'Dropped matches grouped by reason.'),
            'drop-reasons-over-time' => $r('hiring-performance', 'Drops', 'Drop reasons over time', 'Monthly drops per reason.'),
            'drop-reasons-by-stage' => $r('hiring-performance', 'Drops', 'Drop reasons by stage', 'Where in the pipeline each reason happens.'),

            'interview-ratio-by-source' => $r('hiring-performance', 'Interview ratios', 'Interview ratio by source', 'Share of matches reaching interview, per source.'),
            'interview-ratio-by-application-channel' => $r('hiring-performance', 'Interview ratios', 'Interview ratio by application channel', 'Share of matches reaching interview, for applied candidates.'),
            'interview-ratio-by-sourcing-channel' => $r('hiring-performance', 'Interview ratios', 'Interview ratio by sourcing channel', 'Share of matches reaching interview, for sourced candidates.'),
            'interview-ratio-by-referrer' => $r('hiring-performance', 'Interview ratios', 'Interview ratio by referrer', 'Share of matches reaching interview, per referrer.'),
            'placement-ratio-by-source' => $r('hiring-performance', ':Hire ratios', ':Hire ratio by source', 'Share of matches ending in a hire, per source.'),
            'placement-ratio-by-application-channel' => $r('hiring-performance', ':Hire ratios', ':Hire ratio by application channel', 'Share of matches ending in a hire, for applied candidates.'),
            'placement-ratio-by-sourcing-channel' => $r('hiring-performance', ':Hire ratios', ':Hire ratio by sourcing channel', 'Share of matches ending in a hire, for sourced candidates.'),
            'placement-ratio-by-referrer' => $r('hiring-performance', ':Hire ratios', ':Hire ratio by referrer', 'Share of matches ending in a hire, per referrer.'),

            'clients-by-stage' => $r('sales', 'CRM', Terminology::organization().'s by pipeline stage', 'Where each '.mb_strtolower(Terminology::organization()).' stands.'),
            'clients-by-user' => $r('sales', 'CRM', Terminology::organization().'s by user', 'Owners and pipeline stages.'),
            'placements-by-client' => $r('sales', 'Revenue', 'Hires by '.mb_strtolower(Terminology::organization()), 'Jobs, hires and salary placed.'),

            'jobs-by-status' => $r('jobs', 'Jobs', 'Jobs by status', 'Jobs grouped by current status.'),
            'job-table-by-organization' => $r('jobs', 'Jobs', 'Job table by '.mb_strtolower(Terminology::organization()), 'Jobs per status for each '.mb_strtolower(Terminology::organization()).'.'),

            'candidates-created-by-user' => $r('leaderboard', 'Candidate performance', 'Candidates created by user', 'Candidates added per team member.'),
            'candidates-owned-by-user' => $r('leaderboard', 'Candidate performance', 'Candidates owned by user', 'Candidates currently owned per team member.'),
            'matches-by-user' => $r('leaderboard', 'Recruitment performance', 'Matches by user', 'Matches owned per team member.'),
            'placements-by-user' => $r('leaderboard', 'Recruitment performance', 'Hires by user', 'Hires per match owner.'),
            'dropped-candidates-by-user' => $r('leaderboard', 'Recruitment performance', 'Dropped candidates by user', 'Dropped matches per match owner.'),
            'activity' => $r('leaderboard', 'Recruitment performance', 'Activity report by user', 'Activities, notes and attachments per team member.'),
            'candidates-most-advanced-stage-by-user' => $r('leaderboard', 'Job performance', 'Most advanced stage by user', 'Furthest key stage reached by each owner\'s matches.'),
            'job-status-by-user' => $r('leaderboard', 'Job performance', 'Job status by user', 'Jobs per status for each job owner.'),
        ];
    }

    /**
     * @return array{stats: array<string, int|float|string>, chart: ?array<string, mixed>, table: array{columns: array<string, string>, rows: array<int, array<string, mixed>>}}
     */
    public static function run(string $slug, Carbon $from, Carbon $until): array
    {
        abort_unless(isset(static::reports()[$slug]), 404);

        return (new ReportRunner($from, $until))->run($slug);
    }
}
