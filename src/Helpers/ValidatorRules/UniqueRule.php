<?php

namespace App\Helpers\ValidatorRules;

use App\Helpers\DB;
use Rakit\Validation\Rule;
use RuntimeException;

class UniqueRule extends Rule
{
    protected $message = ':attribute taken already';

    protected $fillableParams = [
        'table',
        'column',
        'omitColumn',
        'omitValue',
    ];

    public function check($value): bool
    {
        $table = $this->parameter('table');
        $column = $this->parameter('column');
        $omitColumn = $this->parameter('omitColumn');
        $omitValue = $this->parameter('omitValue');

        $db = new DB();

        if ($db->db === null) {
            throw new RuntimeException('Database connection is not initialized.');
        }

        $where = [
            $column => $value,
        ];

        if (!empty($omitColumn) && !empty($omitValue)) {
            $where[$omitColumn . '[!]'] = $omitValue;
        }

        return $db->db->count($table, $where) === 0;
    }
}
