<div class="space-y-4 text-sm">
    <p>Send the key in the <code>Authorization</code> header. Answers are JSON. The limit is 120 requests a minute.</p>
    <pre class="overflow-x-auto rounded-lg bg-gray-100 p-3 dark:bg-white/5">curl -H "Authorization: Bearer YOUR_KEY" "{{ $base }}/candidates?search=laravel"</pre>
    <table class="w-full text-left">
        <thead><tr><th class="py-1 pe-4">Request</th><th class="py-1">What it does</th></tr></thead>
        <tbody>
            @foreach ([
                'GET /candidates, /jobs, /clients, /matches' => 'List, newest first. Optional: search, page, per_page (up to 100). Matches also take job_id.',
                'GET /candidates/{id} and the same for the others' => 'One record.',
                'POST /candidates' => 'Add a candidate. Needs full_name. Optional: email, phone, location, current_position, current_company, description.',
                'POST /matches' => 'Put a candidate on a job. Needs candidate_id and job_id.',
            ] as $request => $text)
                <tr class="border-t border-gray-200 align-top dark:border-white/10"><td class="py-2 pe-4 font-mono text-xs">{{ $request }}</td><td class="py-2">{{ $text }}</td></tr>
            @endforeach
        </tbody>
    </table>
    <p>Adding records needs a key with "May add records" switched on.</p>
</div>
