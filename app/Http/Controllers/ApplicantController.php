<?php

namespace App\Http\Controllers;

use App\Actions\Applicants\DeleteApplicant;
use App\Actions\Applicants\UpdateApplicant;
use App\Http\Requests\ApplicantIndexRequest;
use App\Http\Requests\DeleteApplicantRequest;
use App\Http\Requests\StoreApplicantRequest;
use App\Http\Requests\UpdateApplicantRequest;
use App\Models\Applicant;
use App\Models\JobPosition;
use App\Models\Status;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class ApplicantController extends Controller
{
    public function create(): View
    {
        return view('applicants.create', [
            'jobPositions' => JobPosition::query()->orderBy('sort_order')->get(),
            'statuses' => Status::query()->orderBy('sort_order')->get(),
            'interviewScheduledStatusId' => Status::query()->where('code', 'interview_scheduled')->firstOrFail()->getKey(),
        ]);
    }

    public function store(StoreApplicantRequest $request): RedirectResponse
    {
        $applicant = Applicant::query()->create($request->validated());

        return redirect()->route('applicants.show', $applicant)
            ->with('success', '応募者を登録しました。');
    }

    public function edit(ApplicantIndexRequest $request, Applicant $applicant): View
    {
        return view('applicants.create', [
            'applicant' => $applicant,
            'indexParameters' => $request->indexParameters(),
            'jobPositions' => JobPosition::query()->orderBy('sort_order')->get(),
            'statuses' => Status::query()->orderBy('sort_order')->get(),
            'interviewScheduledStatusId' => Status::query()->where('code', 'interview_scheduled')->firstOrFail()->getKey(),
        ]);
    }

    public function update(UpdateApplicantRequest $request, Applicant $applicant, UpdateApplicant $updateApplicant): RedirectResponse
    {
        $updateApplicant->handle($applicant, $request->applicantData(), (int) $request->validated('lock_version'));

        return redirect()->route('applicants.show', ['applicant' => $applicant, ...$request->indexParameters()])
            ->with('success', '応募者情報を更新しました。');
    }

    public function confirmDelete(ApplicantIndexRequest $request, Applicant $applicant): View
    {
        return view('applicants.delete', [
            'applicant' => $applicant,
            'indexParameters' => $request->indexParameters(),
        ]);
    }

    public function destroy(DeleteApplicantRequest $request, Applicant $applicant, DeleteApplicant $deleteApplicant): RedirectResponse
    {
        $deleteApplicant->handle($applicant, (int) $request->validated('lock_version'));

        return redirect()->route('applicants.index', $request->indexParameters())
            ->with('success', '応募者を削除しました。');
    }

    public function index(ApplicantIndexRequest $request): View|RedirectResponse
    {
        $filters = $request->filters();
        $query = Applicant::query()->with(['jobPosition', 'status'])
            ->when($filters['name'], fn ($query, string $name) => $query->where('name', 'like', '%'.addcslashes($name, '\\%_').'%'))
            ->when($filters['job_position'], fn ($query, string $code) => $query->whereHas('jobPosition', fn ($relation) => $relation->where('code', $code)))
            ->when($filters['status'], fn ($query, string $code) => $query->whereHas('status', fn ($relation) => $relation->where('code', $code)));

        if ($filters['sort'] === 'interview_date_asc') {
            $statusId = Status::query()->where('code', 'interview_scheduled')->firstOrFail()->getKey();
            $today = today()->toDateString();
            $query->orderByRaw('CASE WHEN status_id = ? AND interview_date < ? THEN 1 WHEN status_id = ? AND interview_date >= ? THEN 2 WHEN status_id <> ? AND interview_date IS NOT NULL THEN 3 ELSE 4 END', [$statusId, $today, $statusId, $today, $statusId])
                ->orderByRaw('CASE WHEN status_id = ? THEN interview_date END ASC', [$statusId])
                ->orderByRaw('CASE WHEN status_id <> ? AND interview_date IS NOT NULL THEN interview_date END DESC', [$statusId])
                ->orderByDesc('application_date')->orderByDesc('id');
        } else {
            $query->orderByDesc('application_date')->orderByDesc('id');
        }

        $applicants = $query->paginate(15)->withQueryString();
        $lastPage = max(1, $applicants->lastPage());
        $parameters = $request->indexParameters();
        unset($parameters['page']);

        if ((int) $filters['page'] > $lastPage) {
            return redirect()->route('applicants.index', [...$parameters, ...($lastPage > 1 ? ['page' => $lastPage] : [])]);
        }

        return view('applicants.index', [
            'applicants' => $applicants,
            'filters' => $filters,
            'indexParameters' => $request->indexParameters(),
            'jobPositions' => JobPosition::query()->orderBy('sort_order')->get(),
            'statuses' => Status::query()->orderBy('sort_order')->get(),
        ]);
    }

    public function show(ApplicantIndexRequest $request, Applicant $applicant): View
    {
        return view('applicants.show', [
            'applicant' => $applicant->load(['jobPosition', 'status']),
            'indexParameters' => $request->indexParameters(),
            'statuses' => Status::query()->orderBy('sort_order')->get(),
            'interviewScheduledStatusId' => Status::query()->where('code', 'interview_scheduled')->firstOrFail()->getKey(),
        ]);
    }
}
