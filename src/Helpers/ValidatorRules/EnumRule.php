<?php

namespace App\Helpers\ValidatorRules;

use Rakit\Validation\Rule;

class EnumRule extends Rule
{
    protected $message = ':attribute does not match';

    protected $fillableParams = ['values'];

    public function check($value): bool
    {
        $values = $this->parameter('values');

        $allowedValues = explode(';', strtolower($values));

        return in_array(strtolower((string) $value), $allowedValues, true);
    }
}
