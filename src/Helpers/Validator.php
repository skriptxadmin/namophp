<?php

namespace App\Helpers;

use App\Helpers\ValidatorRules\EnumRule;
use App\Helpers\ValidatorRules\ExistsRule;
use App\Helpers\ValidatorRules\StringRule;
use App\Helpers\ValidatorRules\UniqueRule;
use Rakit\Validation\Validator as RakitValidator;

class Validator
{
    public ?object $validData = null;

    /**
     * Validate input data against the supplied rules.
     *
     * Returns true on success or an array of validation errors.
     */
    public function make(
        array $data,
        array $rules,
        array $messages = []
    ): bool|array {
        $validator = new RakitValidator();

        $validator->addValidator('enum', new EnumRule());
        $validator->addValidator('unique', new UniqueRule());
        $validator->addValidator('string', new StringRule());
        $validator->addValidator('exists', new ExistsRule());

        $validation = $validator->make($data, $rules);

        if (!empty($messages)) {
            $validation->setMessages($messages);
        }

        $validation->validate();

        if ($validation->fails()) {
            return $validation->errors()->all();
        }

        $this->validData = (object) $validation->getValidData();

        return true;
    }
}
