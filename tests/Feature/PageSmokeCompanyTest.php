<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Support\Terminology;

/**
 * Same smoke run as PageSmokeTest, but with the account switched to company mode.
 */
class PageSmokeCompanyTest extends PageSmokeTest
{
    protected function setUp(): void
    {
        parent::setUp();

        Account::query()->update(['account_type' => 'company']);
        app()->forgetInstance('terminology');
    }

    public function test_company_account_uses_department_wording(): void
    {
        $this->actingAs($this->admin);

        $this->get('/clients')->assertSuccessful();
        $this->assertFalse(Terminology::isAgency());
    }
}
