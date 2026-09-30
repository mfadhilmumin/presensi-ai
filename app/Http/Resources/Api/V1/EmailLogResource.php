<?php

namespace App\Http\Resources\Api\V1;

class EmailLogResource extends ApiResource
{
    protected function resourceArray(): array
    {
        return [
            'id' => $this->id,
            'student_id' => $this->student_id,
            'parent_id' => $this->parent_id,
            'recipient_email' => $this->recipient_email,
            'subject' => $this->subject,
            'body' => $this->body,
            'type' => $this->type,
            'status' => $this->status,
            'message_id' => $this->message_id,
            'error_message' => $this->error_message,
            'sent_at' => $this->sent_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'student' => $this->whenLoaded('student', function () {
                return [
                    'id' => $this->student->id,
                    'nis' => $this->student->nis,
                    'name' => $this->student->user->name ?? null,
                ];
            }),
            'parent' => $this->whenLoaded('parent', function () {
                return [
                    'id' => $this->parent->id,
                    'name' => $this->parent->name,
                    'email' => $this->parent->email,
                ];
            }),
        ];
    }
}