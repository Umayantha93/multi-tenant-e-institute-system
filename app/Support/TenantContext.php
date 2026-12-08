<?php

namespace App\Support;

class TenantContext
{
    public ?int $tenantId = null;

    public bool $bypass = false;

    /**
     * Run a callback without the tenant scope.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public function unscoped(callable $callback): mixed
    {
        $previous = $this->bypass;
        $this->bypass = true;

        try {
            return $callback();
        } finally {
            $this->bypass = $previous;
        }
    }
}
