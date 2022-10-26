<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\Rule;

/**
 * 
 * Makes phone number validation rules
 */
class PhoneNumber implements Rule
{

    private $msg;

    public $messages = [
        'same' => 'The :attribute and :other must match.',
        'size' => 'The :attribute must be exactly :size.',
        'between' => 'The :attribute value :input is not between :min - :max.',
        'in' => 'The :attribute must be one of the following types: :values',
    ];

    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Determine if the validation rule passes.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    public function passes($attribute, $value)
    {
        $validFormat = preg_match('%^(?:(?:\(?(?:00|\+)([1-4]\d\d|[1-9]\d?)\)?)?[\-\.\ \\\/]?)?((?:\(?\d{1,}\)?[\-\.\ \\\/]?){0,})(?:[\-\.\ \\\/]?(?:#|ext\.?|extension|x)[\-\.\ \\\/]?(\d+))?$%i', $value);

        if(!$validFormat && strlen($value) != 11) $this->msg = 'The :attribute must be a valid mobile phone number.';
        elseif(!$validFormat) $this->msg = 'The :attribute must be a valid mobile phone number.';
        if(strlen($value) != 11) $this->msg = 'The :attribute must be 11 digits.';

        return $validFormat && strlen($value) == 11;
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        return $this->msg;
    }
}
