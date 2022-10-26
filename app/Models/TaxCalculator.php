<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class TaxCalculator extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    
    protected $fillable = [
        'rule_step', 'next_rule_step', 
        'operator', 'operand', 
        'amount', 'multiplication_factor',
        'exit', 'tax_type',
    ];

    public static function defaults() {
        return [
            [
                'rule_step' => 1, // unique
                'next_rule_step' => 2,

                // if input value
                "operator" => "<",
                //this
                'operand' => 300000,
                // multiply 
                // amount ? amount : the value
                'amount' => null,
                // by
                'multiplication_factor' => 0.01,

                'exit' => true,
                'tax_type' => 'paye',
            ],

            [
                'rule_step' => 2,
                'next_rule_step' => 3,

                // if input value
                "operator" => ">",
                //this
                'operand' => 0,
                // multiply 
                'amount' => 300000,
                // by
                'multiplication_factor' => 0.07,
                
                'exit' => false,
                'tax_type' => 'paye',
            ],

            [
                'rule_step' => 3,
                'next_rule_step' => 4,

                // if input value
                "operator" => ">",
                //this
                'operand' => 0,
                // multiply 
                'amount' => 300000,
                // by
                'multiplication_factor' => 0.11,
                
                'exit' => false,
                'tax_type' => 'paye',
            ],

            [
                'rule_step' => 4,
                'next_rule_step' => 5,

                // if input value
                "operator" => ">",
                //this
                'operand' => 0,
                // multiply 
                'amount' => 500000,
                // by
                'multiplication_factor' => 0.15,
                
                'exit' => false,
                'tax_type' => 'paye',
            ],

            [
                'rule_step' => 5,
                'next_rule_step' => 6,

                // if input value
                "operator" => ">",
                //this
                'operand' => 0,
                // multiply 
                'amount' => 500000,
                // by
                'multiplication_factor' => 0.19,
                
                'exit' => false,
                'tax_type' => 'paye',
            ],

            [
                'rule_step' => 6,
                'next_rule_step' => 7,

                // if input value
                "operator" => ">",
                //this
                'operand' => 0,
                // multiply 
                'amount' => 1600000,
                // by
                'multiplication_factor' => 0.21,
                
                'exit' => false,
                'tax_type' => 'paye',
            ],

            [
                'rule_step' => 7,
                'next_rule_step' => null,

                // if input value
                "operator" => ">",
                //this
                'operand' => 0,
                // multiply 
                'amount' => null,
                // by
                'multiplication_factor' => 0.24,
                
                'exit' => true,
                'tax_type' => 'paye',
            ],
        ];
    }
}
