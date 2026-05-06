<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateRateLimitsTable extends AbstractMigration
{
    public function change(): void
    {
        $table = $this->table('rate_limits', ['id' => false, 'primary_key' => 'id']);
        
        $table->addColumn('id', 'uuid')
              ->addColumn('key', 'string', ['limit' => 255])
              ->addColumn('attempts', 'integer', ['default' => 0])
              ->addColumn('last_attempt_at', 'timestamp', ['null' => true])
              ->addColumn('blocked_until', 'timestamp', ['null' => true])
              ->addIndex(['key'])
              ->create();
    }
}
