<?php

namespace App\Http\Requests;

use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListEventsRequest extends FormRequest
{
    public const SORTABLE = ['starts_at', 'title', 'capacity', 'created_at'];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $sorts = array_merge(self::SORTABLE, array_map(fn ($f) => '-'.$f, self::SORTABLE));

        return [
            'filter' => ['sometimes', 'array:category,search,available'],   // any other key is a 422
            'filter.category' => ['sometimes', Rule::in(Event::CATEGORIES)],
            'filter.search' => ['sometimes', 'string', 'max:100'],
            'filter.available' => ['sometimes', 'boolean'],
            'sort' => ['sometimes', Rule::in($sorts)],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ];
    }

    public function messages(): array
    {
        return [
            'filter.array' => 'Unsupported filter. Allowed: category, search, available.',
            'sort.in' => 'Unsupported sort field. Allowed: '.implode(', ', self::SORTABLE).' (prefix with - for descending).',
        ];
    }
}
