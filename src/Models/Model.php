<?php

namespace App\Models;

use App\Helpers\DB;
use Carbon\Carbon;
use App\Helpers\AppContext;
use Ramsey\Uuid\Uuid;
use function _\kebabCase;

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

    protected array $casts = [];

    protected array $globalScopes = [];

    public array $relations = [];

    public function has(
        array $where = [],
        array $join = [],
        string $column = '',
        bool $trashed = false
    ) {
        $preparedWhere = $this->prepareWhere($where, $join, $trashed);

        $column = $column ?: "{$this->table}.id";

        return empty($join)
            ? $this->db->has($this->table, $preparedWhere)
            : $this->db->has($this->table, $join, $column, $preparedWhere);
    }

    public function count(
        array $where = [],
        array $join = [],
        string $column = '',
        bool $trashed = false
    ) {
        $preparedWhere = $this->prepareWhere($where, $join, $trashed);

        $column = $column ?: "{$this->table}.id";

        return empty($join)
            ? $this->db->count($this->table, $preparedWhere)
            : $this->db->count($this->table, $join, $column, $preparedWhere);
    }

    public function max(
        string $column = '',
        array $where = [],
        array $join = [],
        bool $trashed = false
    ) {
        $column = $column ?: "{$this->table}.id";
        $preparedWhere = $this->prepareWhere($where, $join, $trashed);

        return empty($join)
            ? $this->db->max($this->table, $column, $preparedWhere)
            : $this->db->max($this->table, $join, $column, $preparedWhere);
    }

    public function min(
        string $column = '',
        array $where = [],
        array $join = [],
        bool $trashed = false
    ) {
        $column = $column ?: "{$this->table}.id";
        $preparedWhere = $this->prepareWhere($where, $join, $trashed);

        return empty($join)
            ? $this->db->min($this->table, $column, $preparedWhere)
            : $this->db->min($this->table, $join, $column, $preparedWhere);
    }

    public function sum(
        string $column = '',
        array $where = [],
        array $join = [],
        bool $trashed = false
    ) {
        $column = $column ?: "{$this->table}.id";
        $preparedWhere = $this->prepareWhere($where, $join, $trashed);

        return empty($join)
            ? $this->db->sum($this->table, $column, $preparedWhere)
            : $this->db->sum($this->table, $join, $column, $preparedWhere);
    }

    public function avg(
        string $column = '',
        array $where = [],
        array $join = [],
        bool $trashed = false
    ) {
        $column = $column ?: "{$this->table}.id";
        $preparedWhere = $this->prepareWhere($where, $join, $trashed);

        return empty($join)
            ? $this->db->avg($this->table, $column, $preparedWhere)
            : $this->db->avg($this->table, $join, $column, $preparedWhere);
    }

    public function get(array $where = [], mixed $select = '*', array $join = [], bool $sanitize = false, bool $trashed = false)
    {
        $preparedWhere = $this->prepareWhere($where, $join, $trashed);


        $row = empty($join)
            ? $this->db->get($this->table, $select, $preparedWhere)
            : $this->db->get($this->table, $join, $select, $preparedWhere);

        if (!$row) {
            return null;
        }

        if (is_array($select) || $select === '*') {
            return $this->sanitize($this->castRow($row), $sanitize);
        }

        if (isset($this->casts[$select]) && $row !== null) {
            return $this->castValue($row, $this->casts[$select]);
        }


        return $row;
    }

    public function select(array $where = [], mixed $select = '*', array $join = [],  bool $sanitize = false, bool $trashed = false)
    {
        $preparedWhere = $this->prepareWhere($where, $join, $trashed);


        $rows = empty($join)
            ? $this->db->select($this->table, $select, $preparedWhere)
            : $this->db->select($this->table, $join, $select, $preparedWhere);

        if (is_array($select) || $select === '*') {
            return array_map(
                fn($row) => $this->sanitize($this->castRow($row), $sanitize),
                $rows ?: []
            );
        }
        if (isset($this->casts[$select])) {
            return array_map(
                fn($value) => $this->castValue($value, $this->casts[$select]),
                $rows ?: []
            );
        }

        return $rows;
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
        return (bool) $updated->rowCount();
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

    protected function castRow(array|object $row): object
    {
        $row = (object) $row;

        foreach ($this->casts as $column => $type) {
            if (!property_exists($row, $column) || $row->$column === null) {
                continue;
            }
            $row->$column = $this->castValue($row->$column, $type);
        }

        return $row;
    }

    protected function castValue(mixed $value, string $type): mixed
    {
        if ($value === null) {
            return null;
        }

        return match ($type) {
            'int'    => (int) $value,
            'bool'   => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'float'  => (float) $value,
            'string' => (string) $value,
            'json'   => is_string($value) ? json_decode($value) : $value,
            default  => $value,
        };
    }
    protected function prepareWhere(
        array $where,
        array $join = [],
        bool $trashed = false
    ): ?array {
        if (!$trashed) {
            $where = array_merge($where, $this->globalScopes);
        }

        $tables = [$this->table];

        foreach ($join as $table => $condition) {
            $table = preg_replace('/^[<>|]*/', '', $table);
            $tables[] = $table;
        }

        foreach (array_unique($tables) as $table) {
            $deletedAt = "{$table}.deleted_at";

            if ($trashed) {
                unset($where[$deletedAt]);
            } else {
                $where[$deletedAt] = null;
            }
        }

        unset($where['deleted_at']);

        return empty($where) ? null : $where;
    }
    public function action(callable $callback): mixed
    {
        $pdo = $this->db->pdo;

        try {
            $pdo->beginTransaction();

            $result = $callback();

            $pdo->commit();

            return $result;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $e;
        }
    }

    public function getUuid()
    {

        return Uuid::uuid4()->toString();
    }

    public function getSlug(string $str): string
    {
        $slug = kebabCase($str);

        if (!$this->count(['slug' => $slug])) {
            return $slug;
        }

        $counter = 1;

        while ($this->count(['slug' => $slug . '-' . $counter])) {
            $counter++;
        }

        return $slug . '-' . $counter;
    }
public function nestRelations(object $item, array $relations): object
{
    foreach ($relations as $relation => $columns) {
        $nested = [];

        foreach ($columns as $key => $path) {
            $parts = explode('.', $path);
            $value = $item;

            foreach ($parts as $part) {
                $value = is_array($value)
                    ? ($value[$part] ?? null)
                    : (is_object($value) ? ($value->{$part} ?? null) : null);
            }

            $nested[$key] = $value;
        }

        $item->{$relation} = in_array(null, $nested, true)
            ? null
            : (object) $nested;

        // Remove the original source columns
        foreach ($columns as $path) {
            $parts = explode('.', $path);
            $last = array_pop($parts);

            $parent = $item;

            foreach ($parts as $part) {
                $parent = is_array($parent)
                    ? ($parent[$part] ?? null)
                    : (is_object($parent) ? ($parent->{$part} ?? null) : null);

                if ($parent === null) {
                    break;
                }
            }

            if (is_object($parent)) {
                unset($parent->{$last});
            } elseif (is_array($parent)) {
                unset($parent[$last]);
            }
        }
    }

    return $item;
}
}
