<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class Role extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    // Roles                        Ref. ID
    public const SYSTEM                 = 0;
    public const REVENU_SUPER_ADMIN     = 1;
    public const REVENU_MANAGER         = 2;
    public const REVENU_EDITOR          = 3;
    public const REVENU_VIEWER          = 4;
    public const CORPORATE_MANAGER      = 5;
    public const CORPORATE_EDITOR       = 6;
    public const CORPORATE_VIEWER       = 7;
    public const INDIVIDUAL_TAXPAYER    = 8;
    public const EXECUTIVE_CHAIRMAN    = 10;
    public const EXECUTIVE_DIRECTOR    = 11;
    public const DIRECTOR    = 12;


    public const TO_EDITOR  = 1;
    public const TO_MANAGER = 2;

    protected $fillable = ['application_id', 'name', 'display_name', 'reference_id', 'active'];

    /**
     * relation ship with Application
     */
    public function application()
    {
        return $this->belongsTo(Application::class);
    }

    public const USER_ROLES = [
        // admin
        'revenue_super_admin'       => 1,
        'revenue_manager'           => 2,
        'revenue_editor'            => 3,
        'revenue_viewer'            => 4,
        'executive_chairman'        => 10,
        'executive_director'        => 11,
        'director'                  => 12,

        // taxpayers
        'corporate_manager'         => 5,
        'corporate_editor'          => 6,
        'corporate_viewer'          => 7,

        // system
        'system'                    => 9,

        // Individual
        'individual_user'           => 8
    ];

    public static function default_display_name()
    {
        return [
            // admin
            'revenue_super_admin'       => 'Revenue Super Admin',
            'revenue_manager'           => 'Head of Station',
            'revenue_editor'            => 'Tax Officer',
            'revenue_viewer'            => 'Revenue Viewer',
            'executive_chairman'        => 'Executive Chairman',
            'executive_director'        => 'Executive Director',
            'director'                  => 'Director',

            // taxpayers
            'corporate_manager'         => 'Corporate Manager',
            'corporate_editor'          => 'Corporate Editor',
            'corporate_viewer'          => 'Corporate Viewer',

            // system
            'system'                    => 'System',

            // Individual
            'individual_user'           => 'Individual User'
        ];
    }
}
