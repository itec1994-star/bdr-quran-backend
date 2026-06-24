<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTruthProgramRequest extends FormRequest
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
            'date' => 'required|date',
            'tarteel_pages' => 'required|numeric',
            'online_ini' => 'required|boolean',
            'prep_time' => 'required|numeric',
            'quranic_prayer_r_number' => 'required|integer',
            'quranic_prayer_pages' => 'nullable|numeric',
            'prep_repeat_records' => 'present|array',
            'prep_hifz_records' => 'present|array',
            'quranic_prayer_repeat_records' => 'present|array',
            'prep_repeat_records.*.id' => ['nullable', 'integer'],
            'prep_repeat_records.*.name' => ['required', 'string', 'max:255'],
            'prep_repeat_records.*.repeats' => ['required', 'integer', 'min:0'],
            'prep_repeat_records.*.last_repeat' => ['nullable', 'date'],
            'prep_repeat_records.*.date' => ['nullable', 'date'],
            'prep_repeat_records.*.mark' => ['nullable', 'numeric', 'min:0'],
            'prep_repeat_records.*.notes' => ['nullable', 'string', 'max:255'],
            'prep_repeat_records.*.method' => ['nullable', 'string', 'max:1', 'min:1', 'in:l,o,h,p,s,m'],
            'prep_repeat_records.*.reciter_id' => ['nullable', 'exists:students,id'],
            'prep_repeat_records.*.type' => ['nullable', 'string', 'in:normal,home'],
            'prep_repeat_records.*.status' => ['nullable', 'string', 'in:draft,accepted,declined'],
            'quranic_prayer_repeat_records.*.id' => ['nullable', 'integer'],
            'quranic_prayer_repeat_records.*.name' => ['required', 'string', 'max:255'],
            'quranic_prayer_repeat_records.*.repeats' => ['required', 'integer', 'min:0'],
            'quranic_prayer_repeat_records.*.last_repeat' => ['nullable', 'date'],
            'quranic_prayer_repeat_records.*.date' => ['nullable', 'date'],
            'quranic_prayer_repeat_records.*.mark' => ['nullable', 'numeric', 'min:0'],
            'quranic_prayer_repeat_records.*.notes' => ['nullable', 'string', 'max:255'],
            'quranic_prayer_repeat_records.*.method' => ['nullable', 'string', 'max:1', 'min:1', 'in:l,o,h,p,s,m'],
            'quranic_prayer_repeat_records.*.reciter_id' => ['nullable', 'exists:students,id'],
            'quranic_prayer_repeat_records.*.type' => ['nullable', 'string', 'in:normal,home'],
            'quranic_prayer_repeat_records.*.status' => ['nullable', 'string', 'in:draft,accepted,declined'],
            'prep_hifz_records.*.id' => ['nullable', 'integer'],
            'prep_hifz_records.*.student_id' => ['nullable', 'exists:students,id'],
            'prep_hifz_records.*.new_pages' => ['nullable', 'numeric', 'min:0'],
            'prep_hifz_records.*.old_pages' => ['nullable', 'numeric', 'min:0'],
            'prep_hifz_records.*.reciter_id' => ['nullable', 'exists:students,id'],
            'prep_hifz_records.*.date' => ['nullable', 'date'],
            'prep_hifz_records.*.name' => ['nullable', 'string', 'max:255'],
            'prep_hifz_records.*.details' => ['nullable', 'string', 'max:255'],
            'prep_hifz_records.*.type' => ['nullable', 'string', 'in:normal,home'],
            'prep_hifz_records.*.status' => ['nullable', 'string', 'in:draft,accepted,declined'],
            'truth_situations' => ['present', 'array'],
            'truth_situations.*.type' => ['required', 'string', 'in:parents,siblings,chores'],
            'truth_situations.*.is_positive' => ['required', 'boolean'],
            'truth_situations.*.description' => ['required', 'string'],
            'truth_situations.*.is_corrected' => ['required', 'boolean'],
            'truth_lost_time.hours' => ['required', 'numeric', 'min:0', 'max:24'],
            'truth_lost_time.description' => ['nullable', 'string'],
            'truth_normal_program.faraed' => ['required', 'integer', 'min:0', 'max:5'],
            'truth_normal_program.sunan' => ['required', 'integer', 'min:0', 'max:18'],
            'truth_normal_program.mokoth' => ['required', 'numeric', 'min:0', 'max:1'],
            'truth_normal_program.bakarah' => ['required', 'boolean'],
            'truth_normal_program.anaam' => ['required', 'boolean'],
        ];
    }
}
