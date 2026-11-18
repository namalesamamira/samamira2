<?php

namespace App\Http\Requests\Admin;

use App\Services\CategoryTreeService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateCategoryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $category = $this->route('category');

        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('categories', 'slug')->ignore($category)],
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function ($validator) {
            $service = app(CategoryTreeService::class);
            $category = $this->route('category');
            $parentId = $this->integer('parent_id') ?: null;

            if ($service->wouldCreateCycle($category, $parentId)) {
                $validator->errors()->add('parent_id', 'A category cannot be its own ancestor.');
            } elseif ($service->exceedsMaxDepth($parentId)) {
                $validator->errors()->add('parent_id', 'This would exceed the maximum category depth.');
            }
        });
    }
}
