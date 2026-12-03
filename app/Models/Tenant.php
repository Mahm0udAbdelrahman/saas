<?php

namespace App\Models;

use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Concerns\HasDomains;
use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;

/**
 * A tutoring center (سنتر) or solo teacher. Lives in the central database;
 * every tenant gets its own database for students, groups, payments, etc.
 *
 * @property string $id   the center's slug, also used in the X-Tenant header
 * @property string $name
 */
class Tenant extends BaseTenant implements TenantWithDatabase
{
    use HasDatabase, HasDomains;

    // The id is the slug chosen at signup, not an auto-increment number.
    public $incrementing = false;

    protected $keyType = 'string';

    public function getIncrementing()
    {
        return false;
    }

    public static function getCustomColumns(): array
    {
        return ['id', 'name'];
    }
}
