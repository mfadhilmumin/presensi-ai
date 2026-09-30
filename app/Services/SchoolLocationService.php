<?php

namespace App\Services;

use App\Models\SchoolLocation;

class SchoolLocationService
{
    /**
     * Create a new school location.
     */
    public function create(array $data): SchoolLocation
    {
        // If this is set as default, unset other defaults
        if (! empty($data['is_default'])) {
            $this->unsetOtherDefaults();
        }

        return SchoolLocation::create($data);
    }

    /**
     * Update an existing school location.
     */
    public function update(SchoolLocation $location, array $data): SchoolLocation
    {
        // If this is set as default, unset other defaults
        if (! empty($data['is_default'])) {
            $this->unsetOtherDefaults($location->id);
        }

        $location->update($data);
        return $location->fresh();
    }

    /**
     * Delete a school location (soft delete).
     */
    public function delete(SchoolLocation $location): void
    {
        // Prevent deletion of default location
        if ($location->is_default) {
            throw new \InvalidArgumentException('Cannot delete the default school location.');
        }

        $location->delete();
    }

    /**
     * Get active school locations.
     */
    public function getActiveLocations()
    {
        return SchoolLocation::active()
            ->orderBy('name')
            ->get();
    }

    /**
     * Get the default school location.
     */
    public function getDefaultLocation(): ?SchoolLocation
    {
        return SchoolLocation::where('is_default', true)->where('is_active', true)->first();
    }

    /**
     * Check if location name already exists.
     */
    public function isNameDuplicate(string $name, ?int $excludeId = null): bool
    {
        $query = SchoolLocation::where('name', $name);

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }

    /**
     * Unset is_default on all other locations.
     */
    protected function unsetOtherDefaults(?int $excludeId = null): void
    {
        $query = SchoolLocation::where('is_default', true);

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        $query->update(['is_default' => false]);
    }

    /**
     * Toggle location active status.
     */
    public function toggleActive(SchoolLocation $location): SchoolLocation
    {
        // Prevent deactivating default location
        if ($location->is_default && ! $location->is_active) {
            throw new \InvalidArgumentException('Cannot deactivate the default school location.');
        }

        $location->update(['is_active' => ! $location->is_active]);
        return $location->fresh();
    }

    /**
     * Set a location as default.
     */
    public function setAsDefault(SchoolLocation $location): SchoolLocation
    {
        if (! $location->is_active) {
            throw new \InvalidArgumentException('Cannot set inactive location as default. Activate it first.');
        }

        $this->unsetOtherDefaults($location->id);
        $location->update(['is_default' => true]);
        return $location->fresh();
    }

    /**
     * Get the default school location, creating one if it doesn't exist.
     */
    public function getOrCreateDefault(): SchoolLocation
    {
        $location = $this->getDefaultLocation();

        if ($location) {
            return $location;
        }

        return SchoolLocation::create([
            'name' => 'Lokasi Utama',
            'latitude' => -6.200000,
            'longitude' => 106.816666,
            'radius_meters' => 100,
            'address' => 'Alamat sekolah belum dikonfigurasi',
            'is_active' => true,
            'is_default' => true,
        ]);
    }

    /**
     * Update the default school location with new coordinates.
     */
    public function updateDefault(array $data): SchoolLocation
    {
        $location = $this->getOrCreateDefault();
        return $this->update($location, $data);
    }
}