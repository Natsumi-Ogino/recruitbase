<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DeleteApplicantRequest extends FormRequest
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
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'lock_version' => ['required', 'integer', 'min:0'],
            '_index_name' => ['nullable', 'string', 'max:100'],
            '_index_job_position' => ['nullable', 'string', 'exists:job_positions,code'],
            '_index_status' => ['nullable', 'string', 'exists:statuses,code'],
            '_index_sort' => ['nullable', 'string', Rule::in(['application_date_desc', 'interview_date_asc'])],
            '_index_page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['lock_version' => '削除情報'];
    }

    /** @return array<string, string|int> */
    public function indexParameters(): array
    {
        $data = $this->validated();

        return array_filter([
            'name' => $data['_index_name'] ?? null,
            'job_position' => $data['_index_job_position'] ?? null,
            'status' => $data['_index_status'] ?? null,
            'sort' => ($data['_index_sort'] ?? null) === 'interview_date_asc' ? 'interview_date_asc' : null,
            'page' => ($data['_index_page'] ?? 1) > 1 ? (int) $data['_index_page'] : null,
        ], fn ($value) => $value !== null && $value !== '');
    }
}
