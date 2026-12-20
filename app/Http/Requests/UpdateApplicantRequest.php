<?php

namespace App\Http\Requests;

use App\Models\Applicant;
use Illuminate\Validation\Rule;

class UpdateApplicantRequest extends StoreApplicantRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = parent::rules();
        $applicant = $this->route('applicant');

        $rules['email'] = [
            'required',
            'string',
            'email:rfc',
            'max:254',
            Rule::unique('applicants', 'email')->ignore($applicant instanceof Applicant ? $applicant : null),
        ];
        $rules['lock_version'] = ['required', 'integer', 'min:0'];
        $rules['_index_name'] = ['nullable', 'string', 'max:100'];
        $rules['_index_job_position'] = ['nullable', 'string', 'exists:job_positions,code'];
        $rules['_index_status'] = ['nullable', 'string', 'exists:statuses,code'];
        $rules['_index_sort'] = ['nullable', 'string', Rule::in(['application_date_desc', 'interview_date_asc'])];
        $rules['_index_page'] = ['nullable', 'integer', 'min:1'];

        return $rules;
    }

    /** @return array<string, string|int> */
    public function indexParameters(): array
    {
        $validated = $this->validated();

        return array_filter([
            'name' => $validated['_index_name'] ?? null,
            'job_position' => $validated['_index_job_position'] ?? null,
            'status' => $validated['_index_status'] ?? null,
            'sort' => ($validated['_index_sort'] ?? null) === 'interview_date_asc' ? 'interview_date_asc' : null,
            'page' => ($validated['_index_page'] ?? 1) > 1 ? (int) $validated['_index_page'] : null,
        ], fn ($value) => $value !== null && $value !== '');
    }

    /** @return array<string, mixed> */
    public function applicantData(): array
    {
        return array_intersect_key($this->validated(), array_flip([
            'name', 'name_kana', 'email', 'phone', 'university', 'faculty', 'job_position_id',
            'application_date', 'status_id', 'interview_date', 'notes',
        ]));
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            ...parent::attributes(),
            'lock_version' => '更新情報',
            '_index_name' => '一覧の検索条件',
            '_index_job_position' => '一覧の職種条件',
            '_index_status' => '一覧のステータス条件',
            '_index_sort' => '一覧の並び順',
            '_index_page' => '一覧のページ番号',
        ];
    }
}
