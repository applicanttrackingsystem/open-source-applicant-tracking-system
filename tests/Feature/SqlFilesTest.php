<?php

namespace Tests\Feature;

use Tests\TestCase;

class SqlFilesTest extends TestCase
{
    /** People who import the SQL files must get the same tables as people who run the migrations. */
    public function test_schema_file_is_up_to_date(): void
    {
        $sql = file_get_contents(database_path('sql/schema.sql'));

        foreach (glob(database_path('migrations/*.php')) as $file) {
            $this->assertStringContainsString("'".basename($file, '.php')."'", $sql, 'Make database/sql/schema.sql again. See CONTRIBUTING.md.');
        }

        // A named database user would stop the import on another server.
        $this->assertStringNotContainsString('DEFINER=', $sql);
    }
}
