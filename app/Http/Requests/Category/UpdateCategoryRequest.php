<?php

declare(strict_types=1);

namespace App\Http\Requests\Category;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class UpdateCategoryRequest extends FormRequest
{
    /**
     * Determine whether the user can update categories.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('permission', 'categories.update');
    }

    /**
     * Define validation rules for updating a category.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'slug' => [
                'nullable',
                'string',
                'max:180',
                $this->slugUniquenessRule(),
            ],
            'description' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Provide readable names for validation attributes.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'category name',
            'slug' => 'category slug',
            'description' => 'category description',
            'is_active' => 'active status',
        ];
    }

    /**
     * Ensure the slug is unique, excluding the current category.
     */
    private function slugUniquenessRule(): Unique
    {
        $unique = Rule::unique('categories', 'slug');
        $category = $this->route('category');

        if ($category instanceof Model) {
            return $unique->ignore($category);
        }

        if (is_numeric($category)) {
            return $unique->ignore((int) $category);
        }

        if (is_string($category) && $category !== '') {
            return $unique->ignore($category, 'slug');
        }

        return $unique;
    }
}
