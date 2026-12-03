<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'category_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('categories', 'id')
                    ->where(fn ($query) =>
                        $query->where('user_id', $this->user()->id)
                    ),
            ],
            'name' => [ 'sometimes', 'required', 'string', 'max:255', ],
            'description' => [ 'sometimes', 'nullable', 'string', ],
            'price' => [ 'sometimes', 'required', 'numeric', 'min:0', ],
            'stock' => [ 'sometimes', 'required', 'integer', 'min:0', ],
            'image' => [ 'sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', ],
        ];
    }
}
