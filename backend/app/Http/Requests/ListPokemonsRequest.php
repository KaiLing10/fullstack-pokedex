<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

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
            // Checked after normalising, so this is the form PokeAPI names use.
            'search' => ['nullable', 'string', 'max:30', 'regex:/\A[a-z0-9-]+\z/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'search.regex' => 'The search field may only contain letters, numbers, spaces, hyphens, periods, apostrophes and colons.',
        ];
    }

    /**
     * Turns what a user types into PokeAPI's name format, e.g. "Mr. Mime" → "mr-mime".
     * The frontend applies the same rules; both sides have the same test cases.
     */
    protected function prepareForValidation(): void
    {
        $search = $this->input('search');

        // Anything but a string (e.g. ?search[]=a) is left for the `string` rule to reject.
        if (is_string($search)) {
            $this->merge(['search' => $this->normaliseSearch($search)]);
        }
    }

    private function normaliseSearch(string $search): ?string
    {
        // Punctuation goes first, so ". mime" trims to "mime" rather than "-mime".
        $search = str_replace(['.', "'", '’', ':'], '', $search);
        // Str::trim, not trim(): it also strips Unicode spaces such as a no-break space, as the
        // frontend's trim() does. (It strips zero-width characters too; the frontend rejects them.)
        $search = mb_strtolower(Str::trim($search));
        // null only on a regex engine error: keep the input so validation still sees it.
        $search = preg_replace('/\s+/u', '-', $search) ?? $search;

        return $search === '' ? null : $search;
    }
}
