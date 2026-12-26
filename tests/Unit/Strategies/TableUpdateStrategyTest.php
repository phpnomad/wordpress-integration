<?php

namespace PHPNomad\Integrations\WordPress\Tests\Unit\Strategies;

use Mockery;
use PHPNomad\Database\Factories\Column;
use PHPNomad\Database\Interfaces\Table;
use PHPNomad\Integrations\WordPress\Strategies\TableUpdateStrategy;
use PHPNomad\Integrations\WordPress\Tests\TestCase;

/**
 * @covers \PHPNomad\Integrations\WordPress\Strategies\TableUpdateStrategy
 */
class TableUpdateStrategyTest extends TestCase
{
    /** @var object The stand-in for wpdb. It records every statement. */
    private object $wpdb;

    protected function setUp(): void
    {
        parent::setUp();

        $this->wpdb = new class () {
            public string $last_error = '';
            /** @var array<int, array<string, string>> */
            public array $columns = [];
            /** @var string[] */
            public array $reads = [];
            /** @var string[] */
            public array $writes = [];

            public function prepare(string $query, ...$args): string
            {
                return vsprintf(str_replace(['%s', '%i'], ["'%s'", '`%s`'], $query), $args);
            }

            public function get_results(string $query, $output = null): array
            {
                $this->reads[] = $query;

                return $this->columns;
            }

            public function query(string $query): void
            {
                $this->writes[] = $query;
            }
        };
        $this->wpdb->columns = [
            ['COLUMN_NAME' => 'title', 'COLUMN_TYPE' => 'varchar(100)'],
            ['COLUMN_NAME' => 'addedByNewerCode', 'COLUMN_TYPE' => 'text'],
        ];
        $GLOBALS['wpdb'] = $this->wpdb;
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['wpdb']);
        Mockery::close();
        parent::tearDown();
    }

    private function table(Column ...$columns): Table
    {
        $table = Mockery::mock(Table::class);
        $table->shouldReceive('getName')->andReturn('posts');
        $table->shouldReceive('getColumns')->andReturn($columns);

        return $table;
    }

    public function testSyncLeavesAColumnItDoesNotKnow(): void
    {
        (new TableUpdateStrategy())->syncColumns($this->table(new Column('title', 'VARCHAR', [100])));

        $this->assertSame([], $this->wpdb->writes);
    }

    public function testSyncStillAddsAndChangesColumns(): void
    {
        (new TableUpdateStrategy())->syncColumns($this->table(
            new Column('title', 'VARCHAR', [255]),
            new Column('slug', 'VARCHAR', [50])
        ));

        $this->assertCount(1, $this->wpdb->writes);
        $this->assertStringContainsString('MODIFY COLUMN `title` VARCHAR(255)', $this->wpdb->writes[0]);
        $this->assertStringContainsString('ADD COLUMN `slug` VARCHAR(50)', $this->wpdb->writes[0]);
        $this->assertStringNotContainsString('addedByNewerCode', $this->wpdb->writes[0]);
    }

    public function testOnlyTheExplicitCallDropsAColumn(): void
    {
        (new TableUpdateStrategy())->syncColumnsAllowingDrops($this->table(new Column('title', 'VARCHAR', [100])));

        $this->assertCount(1, $this->wpdb->writes);
        $this->assertStringContainsString('DROP COLUMN `addedByNewerCode`', $this->wpdb->writes[0]);
        $this->assertStringNotContainsString('title', $this->wpdb->writes[0]);
    }

    public function testItReadsTheTableOfTheCurrentDatabaseOnly(): void
    {
        (new TableUpdateStrategy())->syncColumns($this->table(new Column('title', 'VARCHAR', [100])));

        $this->assertStringContainsString("TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'posts'", $this->wpdb->reads[0]);
    }
}
