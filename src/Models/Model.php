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

    protected string $table;

    protected array $hidden = [];

    protected array $fillable = [];

    protected array $casts = [];

    protected array $globalScopes = [];

    public array $relations = [];

    /*
    |--------------------------------------------------------------------------
    | Fluent Query State
    |--------------------------------------------------------------------------
    */

    private mixed $queryColumns = '*';

    private array $queryWhere = [];

    private array $queryJoin = [];

    private bool $querySanitize = false;

    private bool $queryTrashed = false;

    private mixed $queryOrder = null;

    private mixed $queryLimit = null;

    private mixed $queryGroup = null;


    public function __construct()
    {
        parent::__construct();

        $this->accessor_id = AppContext::get('accessor_id', 1);
    }

    /*
    |--------------------------------------------------------------------------
    | Query Builder
    |--------------------------------------------------------------------------
    */

    public function columns(mixed $columns = '*'): static
    {
        $this->queryColumns = $columns;

        return $this;
    }

    public function where(array $where): static
    {
        $this->queryWhere = array_merge(
            $this->queryWhere,
            $where
        );

        return $this;
    }

    public function join(array $join): static
    {
        $this->queryJoin = array_merge(
            $this->queryJoin,
            $join
        );

        return $this;
    }

    public function order(mixed $order): static
    {
        $this->queryOrder = $order;

        return $this;
    }

    public function limit(int $offset = 0, int $limit = 0): static
    {
        $this->queryLimit =  [$offset, $limit];

        return $this;
    }

    public function group(string|array $group): static
    {
        $this->queryGroup = $group;

        return $this;
    }


    /**
     * Fluent usage:
     * $model->sanitize()->all();
     *
     * Direct usage:
     * $model->sanitize($object);
     */
    public function sanitize(
        object|bool $data = true,
        bool $enabled = true
    ): object {
        // Fluent query configuration.
        if (is_bool($data)) {
            $this->querySanitize = $data;

            return $this;
        }

        // Direct object sanitization.
        if (!$enabled) {
            return $data;
        }

        foreach ($this->hidden as $field) {
            unset($data->$field);
        }

        return $data;
    }

    public function trashed(bool $enabled = true): static
    {
        $this->queryTrashed = $enabled;

        return $this;
    }

    /*
    |--------------------------------------------------------------------------
    | Query Execution
    |--------------------------------------------------------------------------
    */

    public function all(): array
    {
        $query = $this->getQueryState();

        $query['columns'] = $this->resolveColumns(
            $query['columns'],
            $query['join']
        );

        try {
            $where = $this->prepareWhere(
                $this->applyQueryOptions(
                    $query['where'],
                    $query
                ),
                $query['join'],
                $query['trashed']
            );

            $rows = empty($query['join'])
                ? $this->db->select(
                    $this->table,
                    $query['columns'],
                    $where
                )
                : $this->db->select(
                    $this->table,
                    $query['join'],
                    $query['columns'],
                    $where
                );

            // Single-column selection.
            if (
                !is_array($query['columns']) &&
                $query['columns'] !== '*'
            ) {
                if (isset($this->casts[$query['columns']])) {
                    return array_map(
                        fn($value) => $this->castValue(
                            $value,
                            $this->casts[$query['columns']]
                        ),
                        $rows ?: []
                    );
                }

                return $rows ?: [];
            }

            return array_map(
                fn($row) => $this->sanitize(
                    $this->castRow($row),
                    $query['sanitize']
                ),
                $rows ?: []
            );
        } finally {
            $this->resetQuery();
        }
    }

    public function first(): mixed
    {
        $query = $this->getQueryState();
        $query['columns'] = $this->resolveColumns(
            $query['columns'],
            $query['join']
        );

        try {
            $where = $this->prepareWhere(
                $this->applyQueryOptions(
                    $query['where'],
                    $query,
                    true
                ),
                $query['join'],
                $query['trashed']
            );

            $row = empty($query['join'])
                ? $this->db->get(
                    $this->table,
                    $query['columns'],
                    $where
                )
                : $this->db->get(
                    $this->table,
                    $query['join'],
                    $query['columns'],
                    $where
                );

            if ($row === null || $row === false) {
                return null;
            }

            // Single-column selection.
            if (
                !is_array($query['columns']) &&
                $query['columns'] !== '*'
            ) {
                return isset($this->casts[$query['columns']])
                    ? $this->castValue(
                        $row,
                        $this->casts[$query['columns']]
                    )
                    : $row;
            }

            return $this->sanitize(
                $this->castRow($row),
                $query['sanitize']
            );
        } finally {
            $this->resetQuery();
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Aggregates
    |--------------------------------------------------------------------------
    */

    public function count(
        array $where = [],
        array $join = [],
        string $column = '',
        bool $trashed = false
    ): int {
        // Legacy usage: count($where, $join, $column, $trashed)
        if (func_num_args() > 0) {
            $preparedWhere = $this->prepareWhere(
                $where,
                $join,
                $trashed
            );

            $column = $column ?: "{$this->table}.id";

            return (int) (
                empty($join)
                ? $this->db->count(
                    $this->table,
                    $preparedWhere
                )
                : $this->db->count(
                    $this->table,
                    $join,
                    $column,
                    $preparedWhere
                )
            );
        }

        // Fluent usage: where(...)->count()
        return (int) $this->aggregate('count');
    }

    public function has(
        array $where = [],
        array $join = [],
        string $column = '',
        bool $trashed = false
    ): bool {
        if (func_num_args() > 0) {
            $preparedWhere = $this->prepareWhere(
                $where,
                $join,
                $trashed
            );

            $column = $column ?: "{$this->table}.id";

            return empty($join)
                ? $this->db->has(
                    $this->table,
                    $preparedWhere
                )
                : $this->db->has(
                    $this->table,
                    $join,
                    $column,
                    $preparedWhere
                );
        }

        return (bool) $this->aggregate('has');
    }

    public function sum(
        string $column = '',
        array $where = [],
        array $join = [],
        bool $trashed = false
    ): mixed {
        if (func_num_args() > 0) {
            $preparedWhere = $this->prepareWhere(
                $where,
                $join,
                $trashed
            );

            $column = $column ?: "{$this->table}.id";

            return empty($join)
                ? $this->db->sum(
                    $this->table,
                    $column,
                    $preparedWhere
                )
                : $this->db->sum(
                    $this->table,
                    $join,
                    $column,
                    $preparedWhere
                );
        }

        return $this->aggregate('sum');
    }

    public function avg(
        string $column = '',
        array $where = [],
        array $join = [],
        bool $trashed = false
    ): mixed {
        if (func_num_args() > 0) {
            $preparedWhere = $this->prepareWhere(
                $where,
                $join,
                $trashed
            );

            $column = $column ?: "{$this->table}.id";

            return empty($join)
                ? $this->db->avg(
                    $this->table,
                    $column,
                    $preparedWhere
                )
                : $this->db->avg(
                    $this->table,
                    $join,
                    $column,
                    $preparedWhere
                );
        }

        return $this->aggregate('avg');
    }

    public function max(
        string $column = '',
        array $where = [],
        array $join = [],
        bool $trashed = false
    ): mixed {
        if (func_num_args() > 0) {
            $preparedWhere = $this->prepareWhere(
                $where,
                $join,
                $trashed
            );

            $column = $column ?: "{$this->table}.id";

            return empty($join)
                ? $this->db->max(
                    $this->table,
                    $column,
                    $preparedWhere
                )
                : $this->db->max(
                    $this->table,
                    $join,
                    $column,
                    $preparedWhere
                );
        }

        return $this->aggregate('max');
    }

    public function min(
        string $column = '',
        array $where = [],
        array $join = [],
        bool $trashed = false
    ): mixed {
        if (func_num_args() > 0) {
            $preparedWhere = $this->prepareWhere(
                $where,
                $join,
                $trashed
            );

            $column = $column ?: "{$this->table}.id";

            return empty($join)
                ? $this->db->min(
                    $this->table,
                    $column,
                    $preparedWhere
                )
                : $this->db->min(
                    $this->table,
                    $join,
                    $column,
                    $preparedWhere
                );
        }

        return $this->aggregate('min');
    }

    private function aggregate(string $function): mixed
    {
        $query = $this->getQueryState();

        try {
            $where = $this->prepareWhere(
                $query['where'],
                $query['join'],
                $query['trashed']
            );

            $column = is_string($query['columns'])
                ? $query['columns']
                : "{$this->table}.id";

            if ($column === '*') {
                $column = "{$this->table}.id";
            }

            if ($function === 'has') {
                return empty($query['join'])
                    ? $this->db->has(
                        $this->table,
                        $where
                    )
                    : $this->db->has(
                        $this->table,
                        $query['join'],
                        $column,
                        $where
                    );
            }

            return empty($query['join'])
                ? $this->db->$function(
                    $this->table,
                    $column,
                    $where
                )
                : $this->db->$function(
                    $this->table,
                    $query['join'],
                    $column,
                    $where
                );
        } finally {
            $this->resetQuery();
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Insert / Update / Delete
    |--------------------------------------------------------------------------
    */

    public function insert(array $data): int
    {
        $data = $this->filterFillable($data);

        $data['created_by'] = $this->accessor_id;

        $this->db->insert($this->table, $data);

        return (int) $this->db->id();
    }

    public function update(array $data, array $where): bool
    {
        $data = $this->filterFillable($data);

        $data['updated_by'] = $this->accessor_id;

        $updated = $this->db->update(
            $this->table,
            $data,
            $where
        );

        return (bool) $updated->rowCount();
    }

    /**
     * Legacy usage: delete($where)
     * Fluent usage: where($where)->delete()
     */
    public function delete(?array $where = null): bool
    {
        if (func_num_args() > 0) {
            return $this->softDelete($where ?? []);
        }

        $query = $this->getQueryState();

        try {
            if (empty($query['where'])) {
                throw new \LogicException(
                    'A WHERE condition is required for fluent delete.'
                );
            }

            if (!empty($query['join'])) {
                throw new \LogicException(
                    'JOIN is not supported for fluent delete.'
                );
            }

            $where = $this->prepareWhere(
                $query['where'],
                [],
                $query['trashed']
            );

            return $this->softDelete($where ?? []);
        } finally {
            $this->resetQuery();
        }
    }

    private function softDelete(array $where): bool
    {
        $data = [
            'deleted_at' => Carbon::now()->toDateTimeString(),
            'deleted_by' => $this->accessor_id,
        ];

        $updated = $this->db->update(
            $this->table,
            $data,
            $where
        );

        return (bool) $updated->rowCount();
    }

    public function restore(array $where): bool
    {
        return $this->update(
            [
                'deleted_at' => null,
                'deleted_by' => null,
            ],
            $where
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Existing Get / Select / Find Methods
    |--------------------------------------------------------------------------
    */

    public function get(
        array $where = [],
        mixed $select = '*',
        array $join = [],
        bool $sanitize = false,
        bool $trashed = false
    ): mixed {
        $preparedWhere = $this->prepareWhere(
            $where,
            $join,
            $trashed
        );

        $row = empty($join)
            ? $this->db->get(
                $this->table,
                $select,
                $preparedWhere
            )
            : $this->db->get(
                $this->table,
                $join,
                $select,
                $preparedWhere
            );

        if ($row === null || $row === false) {
            return null;
        }

        if (is_array($select) || $select === '*') {
            return $this->sanitize(
                $this->castRow($row),
                $sanitize
            );
        }

        if (isset($this->casts[$select])) {
            return $this->castValue(
                $row,
                $this->casts[$select]
            );
        }

        return $row;
    }

    // Retained for backward compatibility.
    public function select(
        array $where = [],
        mixed $select = '*',
        array $join = [],
        bool $sanitize = false,
        bool $trashed = false
    ): array {
        $preparedWhere = $this->prepareWhere(
            $where,
            $join,
            $trashed
        );

        $rows = empty($join)
            ? $this->db->select(
                $this->table,
                $select,
                $preparedWhere
            )
            : $this->db->select(
                $this->table,
                $join,
                $select,
                $preparedWhere
            );

        if (is_array($select) || $select === '*') {
            return array_map(
                fn($row) => $this->sanitize(
                    $this->castRow($row),
                    $sanitize
                ),
                $rows ?: []
            );
        }

        if (isset($this->casts[$select])) {
            return array_map(
                fn($value) => $this->castValue(
                    $value,
                    $this->casts[$select]
                ),
                $rows ?: []
            );
        }

        return $rows ?: [];
    }

    public function find(
        int $id,
        array $join = [],
        bool $sanitize = false
    ): mixed {
        $where = [
            (empty($join) ? 'id' : $this->table . '.id') => $id,
        ];

        return $this->get(
            where: $where,
            join: $join,
            sanitize: $sanitize
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Query State Helpers
    |--------------------------------------------------------------------------
    */

    private function getQueryState(): array
    {
        return [
            'columns' => $this->queryColumns,
            'where' => $this->queryWhere,
            'join' => $this->queryJoin,
            'sanitize' => $this->querySanitize,
            'trashed' => $this->queryTrashed,
            'order' => $this->queryOrder,
            'limit' => $this->queryLimit,
            'group' => $this->queryGroup,
        ];
    }

    private function resetQuery(): void
    {
        $this->queryColumns = '*';
        $this->queryWhere = [];
        $this->queryJoin = [];
        $this->querySanitize = false;
        $this->queryTrashed = false;
        $this->queryOrder = null;
        $this->queryLimit = null;
        $this->queryGroup = null;
    }

    /*
    |--------------------------------------------------------------------------
    | Sanitization & Casting
    |--------------------------------------------------------------------------
    */

    // Optional aliases for explicit object sanitization.
    public function sanitizeRow(
        object $data,
        bool $enabled = true
    ): object {
        return $this->sanitize($data, $enabled);
    }

    public function sanitizeObject(
        object $data,
        bool $enabled = true
    ): object {
        return $this->sanitize($data, $enabled);
    }

    protected function castRow(array|object $row): object
    {
        $row = (object) $row;

        foreach ($this->casts as $column => $type) {
            if (
                !property_exists($row, $column) ||
                $row->$column === null
            ) {
                continue;
            }

            $row->$column = $this->castValue(
                $row->$column,
                $type
            );
        }

        return $row;
    }

    protected function castValue(
        mixed $value,
        string $type
    ): mixed {
        if ($value === null) {
            return null;
        }

        return match ($type) {
            'int' => (int) $value,

            'bool' => filter_var(
                $value,
                FILTER_VALIDATE_BOOLEAN
            ),

            'float' => (float) $value,

            'string' => (string) $value,

            'json' => is_string($value)
                ? json_decode($value)
                : $value,

            default => $value,
        };
    }

    /*
    |--------------------------------------------------------------------------
    | Global Scopes & Soft Delete Conditions
    |--------------------------------------------------------------------------
    */

    protected function prepareWhere(
        array $where,
        array $join = [],
        bool $trashed = false
    ): ?array {
        if (!$trashed) {
            $where = array_merge(
                $where,
                $this->globalScopes
            );
        }

        $tables = [$this->table];

        foreach ($join as $table => $condition) {
            $table = preg_replace(
                '/^[<>|]*/',
                '',
                $table
            );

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

    /*
    |--------------------------------------------------------------------------
    | Transactions
    |--------------------------------------------------------------------------
    */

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

    /*
    |--------------------------------------------------------------------------
    | UUID & Slug
    |--------------------------------------------------------------------------
    */

    public function getUuid(): string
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

        while (
            $this->count([
                'slug' => $slug . '-' . $counter,
            ])
        ) {
            $counter++;
        }

        return $slug . '-' . $counter;
    }

    /*
    |--------------------------------------------------------------------------
    | Relations
    |--------------------------------------------------------------------------
    */

    public function nestRelations(
        object $item,
        array $relations
    ): object {
        foreach ($relations as $relation => $columns) {
            $nested = [];

            foreach ($columns as $key => $path) {
                $parts = explode('.', $path);
                $value = $item;

                foreach ($parts as $part) {
                    $value = is_array($value)
                        ? ($value[$part] ?? null)
                        : (
                            is_object($value)
                            ? ($value->{$part} ?? null)
                            : null
                        );
                }

                $nested[$key] = $value;
            }

            $item->{$relation} = (object) $nested;

            // Remove original source columns.
            foreach ($columns as $path) {
                $parts = explode('.', $path);
                $last = array_pop($parts);

                $parent = $item;

                foreach ($parts as $part) {
                    $parent = is_array($parent)
                        ? ($parent[$part] ?? null)
                        : (
                            is_object($parent)
                            ? ($parent->{$part} ?? null)
                            : null
                        );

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

    /*
    |--------------------------------------------------------------------------
    | Fillable
    |--------------------------------------------------------------------------
    */

    protected function filterFillable(array $data): array
    {
        if (empty($this->fillable)) {
            return $data;
        }

        return array_intersect_key(
            $data,
            array_flip($this->fillable)
        );
    }


    private function applyQueryOptions(
        array $where,
        array $query,
        bool $first = false
    ): array {
        if ($query['group'] !== null) {
            $where['GROUP'] = $query['group'];
        }

        if ($query['order'] !== null) {
            $where['ORDER'] = $query['order'];
        }

        if ($first) {
            if (is_array($query['limit'])) {
                $where['LIMIT'] = [
                    $query['limit'][0],
                    1,
                ];
            } else {
                $where['LIMIT'] = 1;
            }
        } elseif ($query['limit'] !== null) {
            $where['LIMIT'] = $query['limit'];
        }

        return $where;
    }

   private function resolveColumns(mixed $columns, array $join = []): mixed
{
    if (empty($join) && $columns === '*') {
        return '*';
    }

    if(is_string($columns) && $columns !== '*'){
        return $columns;
    }

    if (!is_array($columns)) {
        $columns = [$columns];
    }

    $resolved = [];

    foreach ($columns as $column) {
        if (!is_string($column)) {
            $resolved[] = $column;
            continue;
        }

        if ($column === '*') {
            $column = $this->table . '.*';
        }

        if (preg_match('/^([a-zA-Z0-9_]+)\.\*$/', $column, $matches)) {
            $table = $matches[1];

            $tableColumns = $this->db->query(
                "DESCRIBE `{$table}`"
            )->fetchAll(\PDO::FETCH_COLUMN);

            foreach ($tableColumns as $tableColumn) {
                $resolved[] = "{$table}.{$tableColumn}";
            }

            continue;
        }

        $resolved[] = $column;
    }

    return $resolved;
}
}
