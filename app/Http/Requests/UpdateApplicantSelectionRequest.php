<?php

namespace App\Http\Requests;

use App\Models\Status;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateApplicantSelectionRequest extends FormRequest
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
            'status_id' => ['required', 'integer', 'exists:statuses,id'],
            'interview_date' => ['nullable', 'date_format:Y-m-d'],
            'lock_version' => ['required', 'integer', 'min:0'],
            '_index_name' => ['nullable', 'string', 'max:100'],
            '_index_job_position' => ['nullable', 'string', 'exists:job_positions,code'],
            '_index_status' => ['nullable', 'string', 'exists:statuses,code'],
            '_index_sort' => ['nullable', 'string', Rule::in(['application_date_desc', 'interview_date_asc'])],
            '_index_page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /** @return array<int, callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->has('status_id')) {
                return;
            }
            $scheduledId = Status::query()->where('code', 'interview_scheduled')->value('id');
            if ((string) $this->input('status_id') !== (string) $scheduledId) {
                return;
            }
            if (! $this->filled('interview_date')) {
                $validator->errors()->add('interview_date', '選考ステータスが「面接予定」の場合は、面接予定日を選択してください。');
            } elseif (! $validator->errors()->has('interview_date') && $this->date('interview_date')->isBefore(today())) {
                $validator->errors()->add('interview_date', '面接予定日は本日以降の日付を選択してください。');
            }
        }];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['status_id' => '選考ステータス', 'interview_date' => '面接予定日', 'lock_version' => '更新情報'];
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
