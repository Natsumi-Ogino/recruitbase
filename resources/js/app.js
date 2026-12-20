const applicantForm = document.querySelector('[data-applicant-form]');

if (applicantForm) {
    const statusSelect = applicantForm.querySelector('[data-status-select]');
    const interviewField = applicantForm.querySelector('[data-interview-field]');
    const interviewDate = applicantForm.querySelector('#interview_date');
    const interviewRequirement = applicantForm.querySelector('[data-interview-requirement]');
    const submitButton = applicantForm.querySelector('[data-submit-button]');

    const updateInterviewRequirement = () => {
        const isInterviewScheduled = statusSelect.value === interviewField.dataset.interviewScheduledId;

        interviewDate.required = isInterviewScheduled;
        interviewRequirement.textContent = isInterviewScheduled ? '必須' : '任意';
        interviewRequirement.classList.toggle('text-red-700', isInterviewScheduled);
        interviewRequirement.classList.toggle('font-normal', ! isInterviewScheduled);
        interviewRequirement.classList.toggle('text-slate-600', ! isInterviewScheduled);
    };

    statusSelect.addEventListener('change', updateInterviewRequirement);
    updateInterviewRequirement();

    applicantForm.addEventListener('submit', () => {
        submitButton.disabled = true;
        submitButton.textContent = '送信中…';
    });
}

const deleteDialog = document.querySelector('[data-delete-dialog]');

if (deleteDialog) {
    const openButton = document.querySelector('[data-delete-open]');
    const cancelButton = deleteDialog.querySelector('[data-delete-cancel]');

    openButton.addEventListener('click', () => {
        deleteDialog.showModal();
        cancelButton.focus();
    });
    cancelButton.addEventListener('click', () => {
        deleteDialog.close();
        openButton.focus();
    });
    deleteDialog.addEventListener('cancel', () => openButton.focus());
}
import Chart from 'chart.js/auto';

const monthlyChart = document.querySelector('[data-monthly-chart]');

if (monthlyChart) {
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    new Chart(monthlyChart, {
        type: 'bar',
        data: {
            labels: JSON.parse(monthlyChart.dataset.labels),
            datasets: [{
                data: JSON.parse(monthlyChart.dataset.counts),
                backgroundColor: '#16857B',
                hoverBackgroundColor: '#0F5F59',
                borderRadius: 6,
                borderSkipped: false,
                maxBarThickness: 56,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: prefersReducedMotion ? false : undefined,
            plugins: {
                legend: { display: false },
                tooltip: {
                    displayColors: false,
                    callbacks: {
                        label: (context) => `応募者数 ${context.parsed.y}人`,
                    },
                },
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { color: '#475569' },
                },
                y: {
                    beginAtZero: true,
                    border: { display: false },
                    grid: { color: '#E2E8F0' },
                    ticks: { color: '#64748B', precision: 0 },
                },
            },
        },
    });
}
