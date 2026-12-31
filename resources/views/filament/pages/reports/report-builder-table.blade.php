<div>
    <x-filament::section>
        <x-slot name="heading">
            Preview
            <span style="font-weight:400;color:rgb(107 114 128)">· {{ count($rows) }} {{ $grouped ? 'group(s)' : 'row(s)' }}</span>
        </x-slot>

        @if (count($rows) === 0)
            <p style="color:rgb(107 114 128);font-size:.875rem">No records match the current filters.</p>
        @else
            <div style="overflow-x:auto">
                <table style="width:100%;border-collapse:collapse;font-size:.875rem">
                    <thead>
                        <tr>
                            @foreach ($headers as $header)
                                <th style="text-align:left;padding:.5rem .75rem;border-bottom:1px solid rgb(229 231 235);white-space:nowrap;font-weight:600">{{ $header }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr>
                                @foreach ($row as $cell)
                                    <td style="padding:.5rem .75rem;border-bottom:1px solid rgb(243 244 246);white-space:nowrap">{{ $cell === null || $cell === '' ? '—' : $cell }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @unless ($grouped)
                <p style="margin-top:.75rem;color:rgb(107 114 128);font-size:.75rem">Showing up to 1000 rows. Use Export CSV for the full set within the date range.</p>
            @endunless
        @endif
    </x-filament::section>
</div>
