<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ApplicantIndexRequest extends FormRequest
{
    /** @return array{name: ?string, job_position: ?string, status: ?string, sort: string, page: int} */
    public function filters(): array
    {
        return array_merge([
            'name' => null,
            'job_position' => null,
            'status' => null,
            'sort' => 'application_date_desc',
            'page' => 1,
        ], $this->validated());
    }

    /** @return array<string, string|int> */
    public function indexParameters(): array
    {
        $filters = $this->filters();

        return array_filter([
            'name' => $filters['name'],
            'job_position' => $filters['job_position'],
            'status' => $filters['status'],
            'sort' => $filters['sort'] === 'application_date_desc' ? null : $filters['sort'],
            'page' => $filters['page'] > 1 ? $filters['page'] : null,
        ], fn ($value) => $value !== null && $value !== '');
    }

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
            'name' => ['nullable', 'string', 'max:100'],
            'job_position' => ['nullable', 'string', 'exists:job_positions,code'],
            'status' => ['nullable', 'string', 'exists:statuses,code'],
            'sort' => ['nullable', 'string', Rule::in(['application_date_desc', 'interview_date_asc'])],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /** @return array<int, callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if (array_diff(array_keys($this->query()), ['name', 'job_position', 'status', 'sort', 'page']) !== []) {
                $validator->errors()->add('query', '検索条件を確認してください。');
            }
        }];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('name')) {
            $name = trim((string) $this->input('name'));
            $this->merge(['name' => $name === '' ? null : $name]);
        }
    }

    protected function getRedirectUrl(): string
    {
        return route('applicants.index');
    }
}
