<?php

namespace App\Console\Concerns;

/**
 * For commands that write to the database, which the default connection can't
 */
trait ConnectsAsAdmin
{
    /**
     * Prepares the world-admin connection, asking for its password unless DB_ADMIN_PASSWORD is set
     */
    private function connectAsAdmin(): void
    {
        $admin = config('database.connections.world-admin');
        $admin['password'] ??= $this->secret("Password of the {$admin['username']} database role");
        config(['database.connections.world-admin' => $admin]);
    }
}
