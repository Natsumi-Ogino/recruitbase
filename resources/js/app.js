import Chart from 'chart.js/auto';

const demoCredentials = document.querySelector('[data-demo-credentials]');

if (demoCredentials) {
    const emailText = demoCredentials.querySelector('#demo-email');
    const passwordText = demoCredentials.querySelector('#demo-password');
    const copyStatus = demoCredentials.querySelector('#credential-copy-status');
    const fillButton = demoCredentials.querySelector('[data-fill-demo-credentials]');
    const emailInput = document.querySelector('#email');
    const passwordInput = document.querySelector('#password');
    const submitButton = document.querySelector('button[type="submit"]');

    fillButton.addEventListener('click', () => {
        emailInput.value = emailText.textContent.trim();
        passwordInput.value = passwordText.textContent;
        submitButton.focus();
    });

    demoCredentials.querySelectorAll('[data-copy-credential]').forEach((copyButton) => {
        copyButton.addEventListener('click', async () => {
            const target = document.getElementById(copyButton.dataset.copyTarget);
            const shouldTrim = copyButton.dataset.copyTrim === 'true';
            const value = shouldTrim ? target.textContent.trim() : target.textContent;

            if (! window.isSecureContext || ! navigator.clipboard) {
                copyStatus.textContent = 'コピーできませんでした。表示されている文字列を選択してコピーしてください。';

                return;
            }

            copyButton.disabled = true;

            try {
                await navigator.clipboard.writeText(value);
                copyStatus.textContent = `${copyButton.dataset.copyLabel}をコピーしました。`;
            } catch {
                copyStatus.textContent = 'コピーできませんでした。表示されている文字列を選択してコピーしてください。';
            } finally {
                copyButton.disabled = false;
            }
        });
    });
}

const applicantForm = document.querySelector('[data-applicant-form]');

if (applicantForm) {
    const statusSelect = applicantForm.querySelector('[data-status-select]');
    const interviewField = applicantForm.querySelector('[data-interview-field]');
    const interviewDate = applicantForm.querySelector('#interview_date');
    const interviewRequirement = applicantForm.querySelector('[data-interview-requirement]');
    const submitButton = applicantForm.querySelector('[data-submit-button]');

    applicantForm.querySelectorAll('input[type="date"]').forEach((dateInput) => {
        const updateDateAppearance = () => {
            dateInput.toggleAttribute('data-date-empty', dateInput.value === '');
        };

        dateInput.addEventListener('input', updateDateAppearance);
        dateInput.addEventListener('change', updateDateAppearance);
        window.addEventListener('pageshow', updateDateAppearance);
        updateDateAppearance();
    });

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

const applicantSort = document.querySelector('[data-sort-select]');

if (applicantSort) {
    const sortDescription = document.querySelector('[data-sort-description]');
    const updateSortDescription = () => {
        sortDescription.hidden = applicantSort.value !== 'interview_date_asc';
    };

    applicantSort.addEventListener('change', updateSortDescription);
    updateSortDescription();
}

const deleteDialog = document.querySelector('[data-delete-dialog]');

if (deleteDialog) {
    const openButton = document.querySelector('[data-delete-open]');
    const cancelButton = deleteDialog.querySelector('[data-delete-cancel]');
    const deleteButton = deleteDialog.querySelector('button[type="submit"]');

    openButton.addEventListener('click', (event) => {
        event.preventDefault();
        deleteDialog.showModal();
        cancelButton.focus();
    });
    cancelButton.addEventListener('click', () => {
        deleteDialog.close();
        openButton.focus();
    });
    deleteDialog.addEventListener('keydown', (event) => {
        if (event.key !== 'Tab') {
            return;
        }

        if (event.shiftKey && document.activeElement === cancelButton) {
            event.preventDefault();
            deleteButton.focus();
        } else if (! event.shiftKey && document.activeElement === deleteButton) {
            event.preventDefault();
            cancelButton.focus();
        }
    });
    deleteDialog.addEventListener('cancel', () => openButton.focus());
}

const monthlyChart = document.querySelector('[data-monthly-chart]');

if (monthlyChart) {
    const monthlyChartContainer = monthlyChart.closest('[data-monthly-chart-container]');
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

    monthlyChartContainer.hidden = false;
}
