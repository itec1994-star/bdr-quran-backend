<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateRepeatRecordRequest extends FormRequest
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
            '*.id' => ['nullable', 'integer'],
            '*.name' => ['required', 'string', 'max:255'],
            '*.repeats' => ['required', 'integer', 'min:0'],
            '*.last_repeat' => ['required', 'date'],
            '*.mark' => ['nullable', 'numeric', 'min:0'],
            '*.notes' => ['nullable', 'string', 'max:255'],
            '*.method' => ['nullable', 'string', 'max:1', 'min:1', 'in:l,o,h,p,s,m'],
            '*.reciter_id' => ['nullable', 'exists:students,id'],
            '*.type' => ['nullable', 'string', 'in:normal,home'],
            '*.status' => ['nullable', 'string', 'in:draft,accepted,declined'],
        ];
    }
}
