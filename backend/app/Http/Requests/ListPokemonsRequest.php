<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ListPokemonsRequest extends FormRequest
{
    /**
     * An empty value (`?page=`) arrives as null and means "use the default".
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'page' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:50'],
        ];
    }
}
