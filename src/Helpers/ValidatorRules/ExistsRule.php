<?php

namespace App\Helpers\ValidatorRules;

use App\Helpers\DB;
use Rakit\Validation\Rule;
use RuntimeException;

class ExistsRule extends Rule
{
    protected $message = ':attribute does not exist';

    protected $fillableParams = ['table', 'column'];

    public function check($value): bool
    {
        $table = $this->parameter('table');
        $column = $this->parameter('column');

        $db = new DB();

        if ($db->db === null) {
            throw new RuntimeException('Database connection is not initialized.');
        }

        $count = $db->db->count($table, [
            $column => $value,
        ]);

        return $count > 0;
    }
}
