<?php

namespace App;

use App\Models\Application;
use App\Models\Corporate;
use App\Models\EconomicActivity;
use App\Models\Individual;
use App\Models\IndustrySector;
use App\Models\Role;
use App\Models\TaxOffice;
use App\Rules\PhoneNumber;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\HasApiTokens;
use OwenIt\Auditing\Contracts\Auditable;
use Illuminate\Validation\Rule;

class User extends Authenticatable implements Auditable
{
    use Notifiable, HasApiTokens, \OwenIt\Auditing\Auditable;

    public const ACTIVE = 1;
    public const DEFAULT_PW_CHANGED = 1;

    protected $dates = ['last_login'];

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'application_id', 'corporate_id', 'taxpayer_type_id', 'password', 'phone', 'role_id', 'email',
        'activation_token', 'active', 'changed_default_password', 'tax_office_id',
        'name', 'has_valid_email', 'profile_image', 'login_count', 'last_login', 'individual_id'
    ];

    /**
     * Attributes to include in the Audit.
     *
     * @var array
     */
    protected $auditInclude = [
        'application_id', 'corporate_id', 'taxpayer_type_id', 'phone', 'role_id',
        'email', 'active', 'changed_default_password', 'tax_office_id',
        'name', 'has_valid_email', 'profile_image', 'individual_id'
    ];


    public static function createRules()
    {
        return [
            'taxpayer_type_id' => 'required|integer|max:255|exists:taxpayer_types,id',
            'role_id' => 'required|integer|min:1|exists:roles,id',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => ['required', new PhoneNumber],
            // 'tax_office_id' => 'required|integer|exists:tax_offices,id',
            'tax_office_id' => ['required_unless:role_id,' . Role::EXECUTIVE_CHAIRMAN, 'nullable', 'integer', 'exists:tax_offices,id'],
            'application_id' => 'required|integer|exists:applications,id',
            'name' => 'required|string|max:255',
        ];
    }

    public function hasRole($roleName)
    {
        return $this->role->name === $roleName;
    }

    public function actingForRevenue($roleName = null)
    {
        return ($this->role->name === 'revenue_super_admin' || $this->role->name === 'revenue_manager' || $this->role->name === 'revenue_editor' || $this->role->name === 'revenue_viewer' || $this->role->name === 'executive_chairman');
    }

    public function actingForCorporate($roleName = null)
    {
        return ($this->role->name === 'corporate_manager' || $this->role->name === 'corporate_editor' || $this->role->name === 'corporate_viewer');
    }

    public function actingForIndividual($roleName = null)
    {
        return ($this->role->name === 'individual_user');
    }

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password', 'remember_token', 'activation_token',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    /**
     * relation ship with Role
     */
    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * relation ship with Corporate
     */
    public function corporate()
    {
        return $this->belongsTo(Corporate::class);
    }

    public function individual()
    {
        return $this->belongsTo(Individual::class);
    }

    /**
     * relation ship with IndustrySector
     */
    public function industrySector()
    {
        return $this->belongsTo(IndustrySector::class);
    }

    /**
     * relation ship with TaxOffice
     */
    public function taxOffice()
    {
        return $this->belongsTo(TaxOffice::class);
    }

    /**
     * relation ship with EconomicActivity
     */
    public function economicActivity()
    {
        return $this->belongsTo(EconomicActivity::class);
    }

    public function monthlyScheduleComments()
    {
        return $this->hasMany(MonthlyScheduleComment::class);
    }

    /**
     * relation ship with Application
     */
    public function application()
    {
        return $this->belongsTo(Application::class);
    }
}
