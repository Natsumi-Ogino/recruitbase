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
