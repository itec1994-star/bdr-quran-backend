<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateQuranRecordRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            '*.student_id' => ['required', 'exists:students,id'],
            '*.new_pages' => ['nullable', 'numeric', 'min:0'],
            '*.old_pages' => ['nullable', 'numeric', 'min:0'],
            '*.rabt_pages' => ['nullable', 'numeric', 'min:0'],
            '*.finish_hw' => ['nullable', 'integer', 'min:0'],
            '*.finish_repeats_hw' => ['nullable', 'integer', 'min:0'],
            '*.reciter_id' => ['nullable', 'exists:students,id'],
            '*.date' => ['required', 'date'],
            '*.name' => ['required', 'string', 'max:255'],
            '*.details' => ['nullable', 'string', 'max:255'],
            '*.onlines' => ['nullable', 'integer', 'min:0'],
            '*.type' => ['nullable', 'string', 'in:normal,home'],
            '*.status' => ['nullable', 'string', 'in:draft,accepted,declined'],
        ];
    }
}
