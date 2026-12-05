<?php

namespace App\Models;

use App\Helpers\DB;
use Carbon\Carbon;
use App\Helpers\AppContext;

class Model extends DB
{

    private int $accessor_id = 1;

    public function __construct()
    {
        parent::__construct();

       $this->accessor_id = AppContext::get('accessor_id', 1);
    }

    protected string $table;

    protected array $hidden = [];

     public function count(array $where = [], mixed $select = '*', array $join = [], bool $sanitize = false, bool $trashed = false)
    {
        if ($trashed) {
            unset($where['deleted_at']);
        } else {
            $where['deleted_at'] = null;
        }

        return $this->db->count($this->table, $where);
    }

    public function has(array $where = [], mixed $select = '*', array $join = [], bool $sanitize = false, bool $trashed = false)
    {
        if ($trashed) {
            unset($where['deleted_at']);
        } else {
            $where['deleted_at'] = null;
        }

        return $this->db->has($this->table, $where);
    }

    public function get(array $where = [], mixed $select = '*', array $join = [], bool $sanitize = false, bool $trashed = false)
    {
        if ($trashed) {
            unset($where['deleted_at']);
        } else {
            $where['deleted_at'] = null;
        }

        $row = empty($join)
            ? $this->db->get($this->table, $select, $where)
            : $this->db->get($this->table, $join, $select, $where);

        if (!$row) {
            return null;
        }

        if (is_array($select) || $select === '*') {
            return $this->sanitize((object) $row, $sanitize);
        }

        return $row;
    }

    public function select(array $where = [], mixed $select = '*', array $join = [],  bool $sanitize = false, bool $trashed = false)
    {
        if ($trashed) {
            unset($where['deleted_at']);
        } else {
            $where['deleted_at'] = null;
        }

        $rows = empty($join)
            ? $this->db->select($this->table, $select, $where)
            : $this->db->select($this->table, $join, $select, $where);

        if (is_array($select) || $select === '*') {
            return array_map(
                fn($row) => $this->sanitize((object) $row, $sanitize),
                $rows ?: []
            );
        } else {
            return $rows;
        }
    }

    public function find(int $id, array $join = [], bool $sanitize = false)
    {
        $where = [
            (empty($join) ? 'id' : $this->table . '.id') => $id
        ];

        return $this->get(
            where: $where,
            join: $join,
            sanitize: $sanitize
        );
    }

    public function insert(array $data)
    {
        $data['created_by'] = $this->accessor_id;
        $this->db->insert($this->table, $data);

        return (int) $this->db->id();
    }


    public function update(array $data, array $where)
    {
        $data['updated_by'] = $this->accessor_id;
        $updated = $this->db->update($this->table, $data, $where);
        return $updated->rowCount();
    }

    public function restore(array $where)
    {
        return $this->update(['deleted_at' => null, 'deleted_by' => null], $where);
    }

    public function delete(array $where)
    {
        $delete = ['deleted_at' => Carbon::now()->toDateTimeString(), 'deleted_by' => $this->accessor_id];
        return $this->update($delete, $where);
    }

    public function sanitize(object $data, bool $enabled = true): object
    {
        if (!$enabled) {
            return $data;
        }

        foreach ($this->hidden as $field) {
            unset($data->$field);
        }

        return $data;
    }
}
