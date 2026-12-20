<?php

namespace App\Http\Controllers;

use App\Actions\Applicants\UpdateApplicantSelection;
use App\Http\Requests\UpdateApplicantSelectionRequest;
use App\Models\Applicant;
use Illuminate\Http\RedirectResponse;

class ApplicantSelectionController extends Controller
{
    public function update(UpdateApplicantSelectionRequest $request, Applicant $applicant, UpdateApplicantSelection $updateSelection): RedirectResponse
    {
        $validated = $request->validated();
        $updateSelection->handle($applicant, (int) $validated['status_id'], $validated['interview_date'] ?? null, (int) $validated['lock_version']);

        return redirect()->route('applicants.show', ['applicant' => $applicant, ...$request->indexParameters()])
            ->with('success', '選考情報を更新しました。');
    }
}
