<?php

namespace App\Http\Resources\Api\V1;

class DashboardResource extends ApiResource
{
    /**
     * The resource instance.
     *
     * @var array
     */
    public $resource;

    protected function resourceArray(): array
    {
        return $this->resource;
    }
}