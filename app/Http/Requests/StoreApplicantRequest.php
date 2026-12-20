<?php

namespace App\Http\Requests;

use App\Models\Status;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreApplicantRequest extends FormRequest
{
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
            'name' => ['required', 'string', 'max:100'],
            'name_kana' => ['required', 'string', 'max:100', 'regex:/\A[ァ-ヶー・\x{3000} ]+\z/u'],
            'email' => ['required', 'string', 'email:rfc', 'max:254', Rule::unique('applicants', 'email')],
            'phone' => ['nullable', 'string', 'max:30', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! is_string($value) || ! preg_match('/\A\+?[0-9()\- ]+\z/', $value)) {
                    $fail('電話番号は国内形式または+から始まる国際形式で入力してください。');

                    return;
                }

                $compact = preg_replace('/[()\- ]/', '', $value);

                if (! preg_match('/\A0\d{9,10}\z/', $compact) && ! preg_match('/\A\+\d{8,15}\z/', $compact)) {
                    $fail('電話番号は国内形式または+から始まる国際形式で入力してください。');
                }
            }],
            'university' => ['nullable', 'string', 'max:150'],
            'faculty' => ['nullable', 'string', 'max:150'],
            'job_position_id' => ['required', 'integer', 'exists:job_positions,id'],
            'application_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'status_id' => ['required', 'integer', 'exists:statuses,id'],
            'interview_date' => ['nullable', 'date_format:Y-m-d'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /** @return array<int, callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->has('status_id')) {
                return;
            }

            $isInterviewScheduled = (string) $this->input('status_id') === (string) Status::query()
                ->where('code', 'interview_scheduled')
                ->value('id');

            if (! $isInterviewScheduled) {
                return;
            }

            if (! $this->filled('interview_date')) {
                $validator->errors()->add('interview_date', '選考ステータスが「面接予定」の場合は、面接予定日を選択してください。');

                return;
            }

            if (! $validator->errors()->has('interview_date') && $this->date('interview_date')->isBefore(today())) {
                $validator->errors()->add('interview_date', '面接予定日は本日以降の日付を選択してください。');
            }
        }];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => ':attributeを入力してください。',
            'name_kana.regex' => 'フリガナは全角カタカナ、空白、中黒、長音符で入力してください。',
            'email.email' => 'メールアドレスを正しい形式で入力してください。',
            'email.unique' => 'このメールアドレスは、削除済みの応募者を含めて既に登録されています。',
            'exists' => '選択した:attributeは利用できません。',
            'application_date.before_or_equal' => '応募日は本日以前の日付を選択してください。',
            'date_format' => ':attributeを正しい日付で入力してください。',
            'max' => ':attributeは:max文字以内で入力してください。',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'name' => '氏名', 'name_kana' => 'フリガナ', 'email' => 'メールアドレス', 'phone' => '電話番号',
            'university' => '大学・学校名', 'faculty' => '学部・学科', 'job_position_id' => '応募職種',
            'application_date' => '応募日', 'status_id' => '選考ステータス', 'interview_date' => '面接予定日', 'notes' => '応募者メモ',
        ];
    }

    protected function prepareForValidation(): void
    {
        $phone = $this->normalizeOptionalString('phone');

        if ($phone !== null) {
            $phone = mb_convert_kana($phone, 'n', 'UTF-8');
            $phone = str_replace(['－', '−', '‐', '‑', '‒', '–', '—', '―'], '-', $phone);
        }

        $email = $this->normalizeOptionalString('email');

        $this->merge([
            'name' => $this->normalizeOptionalString('name'),
            'name_kana' => $this->normalizeOptionalString('name_kana'),
            'email' => $email === null ? null : Str::lower($email),
            'phone' => $phone,
            'university' => $this->normalizeOptionalString('university'),
            'faculty' => $this->normalizeOptionalString('faculty'),
            'notes' => $this->normalizeOptionalString('notes'),
        ]);
    }

    private function normalizeOptionalString(string $key): ?string
    {
        $value = $this->input($key);

        if (! is_string($value)) {
            return null;
        }

        $trimmed = preg_replace('/\A[\p{Z}\s]+|[\p{Z}\s]+\z/u', '', $value);

        return $trimmed === '' ? null : $trimmed;
    }
}
