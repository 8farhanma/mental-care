<?php

namespace App\Traits;

/**
 * Restores soft-deleted rows (sets deleted_at back to NULL).
 * Add `use SoftRestoreTrait;` to any model that uses soft deletes.
 */
trait SoftRestoreTrait
{
    /**
     * Restore one ID or a list of IDs.
     *
     * @param int|array $id Primary key value(s)
     * @return bool True on success.
     */
    public function restore($id): bool
    {
        if (empty($id)) {
            return false;
        }

        $builder = $this->builder()->set('deleted_at', null);

        if (is_array($id)) {
            $builder->whereIn($this->primaryKey, $id);
        } else {
            $builder->where($this->primaryKey, $id);
        }

        return $builder->update();
    }
}
