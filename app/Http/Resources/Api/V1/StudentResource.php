<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Student;

class StudentResource extends ApiResource
{
    protected function resourceArray(): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'nis' => $this->nis,
            'nisn' => $this->nisn,
            'gender' => $this->gender,
            'birth_date' => $this->birth_date?->toDateString(),
            'address' => $this->address,
            'phone' => $this->phone,
            'enrollment_date' => $this->enrollment_date?->toDateString(),
            'status' => $this->status,
            'class_id' => $this->class_id,
            'parent_id' => $this->parent_id,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
            'user' => $this->whenLoaded('user', function () {
                return [
                    'id' => $this->user->id,
                    'name' => $this->user->name,
                    'email' => $this->user->email,
                    'role' => $this->user->role,
                ];
            }),
            'class' => $this->whenLoaded('class', function () {
                return [
                    'id' => $this->class->id,
                    'name' => $this->class->name,
                    'grade' => $this->class->grade,
                    'major' => $this->class->major,
                    'academic_year' => $this->class->academic_year,
                ];
            }),
            'parent' => $this->whenLoaded('parent', function () {
                return [
                    'id' => $this->parent->id,
                    'name' => $this->parent->name,
                    'email' => $this->parent->email,
                    'phone' => $this->parent->phone,
                    'relationship' => $this->parent->relationship,
                ];
            }),
            'face_registered' => $this->whenLoaded('faceEmbedding', function () {
                $emb = $this->faceEmbedding;
                if (! $emb) return false;
                return $emb->is_active && $emb->quality_score > 0.500;
            }, false),
            'face_ready' => $this->whenLoaded('faceEmbedding', function () {
                $emb = $this->faceEmbedding;
                if (! $emb) return false;
                return $emb->is_active && $emb->quality_score > 0.500;
            }, false),
        ];
    }
}