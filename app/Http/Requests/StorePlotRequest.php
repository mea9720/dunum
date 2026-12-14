<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StorePlotRequest extends FormRequest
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
        return [
            'project_id'     => [$this->isMethod('post') ? 'required' : 'nullable', 'exists:projects,id'],
            'block_id'       => ['nullable', 'exists:blocks,id'],
            'governorate_id' => ['required', 'exists:governorates,id'],
            'region_id'      => ['required', 'exists:regions,id'],
            'category'       => ['nullable', 'string', 'in:land,building'],
            'building_type'  => ['nullable', 'string', 'max:255'],
            'images'         => ['nullable', 'array'],
            'images.*'       => ['nullable', 'image', 'max:5120'], // Max 5MB per file
            'plot_number'    => [$this->isMethod('post') ? 'required' : 'nullable', 'string', 'max:255'],
            'usage_type'     => ['nullable', 'string', 'max:255'],
            'direction'      => ['nullable', 'string', 'max:255'],
            'declared_area'  => ['nullable', 'numeric', 'min:0'],
            'price'          => ['nullable', 'numeric', 'min:0'],
            'geometry'       => [$this->isMethod('post') ? 'required' : 'nullable', 'string'],
            'status'         => ['nullable', 'string', 'in:available,reserved,sold,draft'],
        ];
    }
}
