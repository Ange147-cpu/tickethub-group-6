<?php

namespace App\Http\Requests\Api\V1;

use App\Data\EventFilters;
use App\Enums\EventCategory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListEventsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Liste blanche des paramètres acceptés : tout le reste est refusé avec une 422.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'filter' => ['sometimes', 'array:city,category,starts_after,starts_before'],
            'filter.city' => ['sometimes', 'string', 'max:100'],
            'filter.category' => ['sometimes', Rule::enum(EventCategory::class)],
            'filter.starts_after' => ['sometimes', 'date'],
            'filter.starts_before' => [
                'sometimes',
                'date',
                Rule::when($this->filled('filter.starts_after'), 'after_or_equal:filter.starts_after'),
            ],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ];
    }

    public function toFilters(): EventFilters
    {
        $city = $this->string('filter.city')->trim()->toString();

        return new EventFilters(
            city: $city !== '' ? $city : null,
            category: $this->enum('filter.category', EventCategory::class),
            startsAfter: $this->date('filter.starts_after')?->startOfDay(),
            startsBefore: $this->date('filter.starts_before')?->endOfDay(),
            perPage: $this->integer('per_page', 15),
        );
    }
}
