<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\EventCategory;
use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * BIL-302 — Modification partielle d'un événement (seuls les champs envoyés sont validés).
 * Le statut n'est pas modifiable ici : on publie avec POST /events/{event}/publish.
 */
class UpdateEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        $event = $this->route('event');

        return $event instanceof Event && ($this->user()?->can('update', $event) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'venue_id' => ['sometimes', 'integer', 'exists:venues,id'],
            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'category' => ['sometimes', Rule::enum(EventCategory::class)],
            'starts_at' => ['sometimes', 'date', 'after:now'],
            'ends_at' => [
                'sometimes', 'nullable', 'date',
                Rule::when($this->filled('starts_at'), 'after:starts_at'),
            ],
        ];
    }
}
