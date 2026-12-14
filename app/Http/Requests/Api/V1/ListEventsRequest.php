<?php

namespace App\Http\Requests\Api\V1;

use App\Data\EventFilters;
use App\Enums\EventCategory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListEventsRequest extends FormRequest
{
    /** Tris autorisés : liste blanche, le « - » inverse l'ordre. */
    public const SORTS = ['starts_at', '-starts_at', 'title', '-title', 'price', '-price'];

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
            'filter' => ['sometimes', 'array:city,category,starts_after,starts_before,price_max,available'],
            'filter.city' => ['sometimes', 'string', 'max:100'],
            'filter.category' => ['sometimes', Rule::enum(EventCategory::class)],
            'filter.starts_after' => ['sometimes', 'date'],
            'filter.starts_before' => [
                'sometimes',
                'date',
                Rule::when($this->filled('filter.starts_after'), 'after_or_equal:filter.starts_after'),
            ],
            'filter.price_max' => ['sometimes', 'integer', 'min:0'],
            'filter.available' => ['sometimes', 'boolean'],
            'q' => ['sometimes', 'string', 'min:3', 'max:100'],
            'sort' => ['sometimes', Rule::in(self::SORTS)],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ];
    }

    public function toFilters(): EventFilters
    {
        $city = $this->string('filter.city')->trim()->toString();
        $search = $this->string('q')->trim()->toString();

        return new EventFilters(
            city: $city !== '' ? $city : null,
            category: $this->enum('filter.category', EventCategory::class),
            startsAfter: $this->date('filter.starts_after')?->startOfDay(),
            startsBefore: $this->date('filter.starts_before')?->endOfDay(),
            priceMax: $this->filled('filter.price_max') ? $this->integer('filter.price_max') : null,
            availableOnly: $this->boolean('filter.available'),
            search: $search !== '' ? $search : null,
            sort: $this->string('sort', 'starts_at')->toString(),
            perPage: $this->integer('per_page', 15),
        );
    }
}
