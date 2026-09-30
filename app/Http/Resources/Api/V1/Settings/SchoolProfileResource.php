<?php

namespace App\Http\Resources\Api\V1\Settings;

use App\Http\Resources\Api\V1\ApiResource;
use Illuminate\Support\Facades\Storage;

class SchoolProfileResource extends ApiResource
{
    public function __construct(
        $resource,
        ?\App\Models\SchoolLocation $schoolLocation = null
    ) {
        parent::__construct($resource);
        $this->schoolLocation = $schoolLocation;
    }

    protected ?\App\Models\SchoolLocation $schoolLocation = null;

    protected function resourceArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'logo' => $this->logo ? url(Storage::url($this->logo)) : null,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}