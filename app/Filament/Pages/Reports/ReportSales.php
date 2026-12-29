<?php

namespace App\Filament\Pages\Reports;

use App\Support\Terminology;

class ReportSales extends ReportCategoryPage
{
    protected static string $category = 'sales';

    public function mount(): void
    {
        abort_unless(Terminology::isAgency(), 404);
    }
}
