<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateUsersTable extends AbstractMigration
{
    public function change(): void
    {
        // UUID in PostgreSQL
        $table = $this->table('users', ['id' => false, 'primary_key' => 'id']);
        
        $table->addColumn('id', 'uuid')
              ->addColumn('email', 'string', ['limit' => 255])
              ->addColumn('password', 'text')
              ->addColumn('name', 'string', ['limit' => 255, 'null' => true])
              ->addColumn('is_active', 'boolean', ['default' => true])
              ->addColumn('created_at', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
              ->addColumn('updated_at', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
              ->addIndex(['email'], ['unique' => true])
              ->create();
    }
}
