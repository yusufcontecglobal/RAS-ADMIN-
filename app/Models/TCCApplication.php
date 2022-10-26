<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TCCApplication extends Model
{
    use HasFactory;
    protected $guarded = ['id'];

    public const APPROVED = 'approved';
    public const WITHHEADOFSTATION = 'with_head_of_station';
    public const WITHEXECUTIVECHAIRMAN = 'with_executive_chairman';
    public const WITHTAXOFFICER = 'with_tax_officer';
    public const WITHEXECUTIVEDIRECTOR = 'with_executive_director';
    public const DECLINED = 'declined';

    public const STATUSES = [
        self::APPROVED,
        self::WITHHEADOFSTATION,
        self::WITHEXECUTIVECHAIRMAN,
        self::DECLINED,
        self::WITHTAXOFFICER
    ];
}
