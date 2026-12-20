<?php

namespace App\Http\Controllers;

use App\Models\Applicant;
use App\Models\Status;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $today = today();
        $scheduledStatus = Status::query()->where('code', 'interview_scheduled')->first();
        $statuses = Status::query()->withCount('applicants')->orderBy('sort_order')->get();

        $upcomingQuery = Applicant::query()->with('jobPosition')
            ->when($scheduledStatus, fn ($query) => $query->whereBelongsTo($scheduledStatus, 'status'), fn ($query) => $query->whereRaw('1 = 0'))
            ->whereDate('interview_date', '>=', $today)
            ->orderBy('interview_date')->orderByDesc('application_date')->orderByDesc('id');
        $overdueQuery = Applicant::query()->with('jobPosition')
            ->when($scheduledStatus, fn ($query) => $query->whereBelongsTo($scheduledStatus, 'status'), fn ($query) => $query->whereRaw('1 = 0'))
            ->whereDate('interview_date', '<', $today)
            ->orderBy('interview_date')->orderByDesc('application_date')->orderByDesc('id');

        $firstMonth = $today->copy()->startOfMonth()->subMonths(11);
        $monthlyCounts = Applicant::query()
            ->whereBetween('application_date', [$firstMonth->toDateString(), $today->toDateString()])
            ->selectRaw("DATE_FORMAT(application_date, '%Y-%m') as month_key, COUNT(*) as total")
            ->groupBy('month_key')->pluck('total', 'month_key');
        $monthlyApplications = collect(range(0, 11))->map(function (int $offset) use ($firstMonth, $monthlyCounts): array {
            $month = $firstMonth->copy()->addMonths($offset);
            $key = $month->format('Y-m');

            return ['key' => $key, 'label' => $month->format('Y年n月'), 'count' => (int) ($monthlyCounts[$key] ?? 0)];
        });

        return view('dashboard', [
            'summary' => [
                'total' => Applicant::query()->count(),
                'documentScreening' => (int) $statuses->firstWhere('code', 'document_screening')?->applicants_count,
                'upcomingInterviews' => (clone $upcomingQuery)->count(),
                'offered' => (int) $statuses->firstWhere('code', 'offered')?->applicants_count,
            ],
            'statuses' => $statuses,
            'upcomingInterviews' => (clone $upcomingQuery)->limit(5)->get(),
            'overdueCount' => (clone $overdueQuery)->count(),
            'overdueApplicants' => (clone $overdueQuery)->limit(5)->get(),
            'monthlyApplications' => $monthlyApplications,
        ]);
    }
}
