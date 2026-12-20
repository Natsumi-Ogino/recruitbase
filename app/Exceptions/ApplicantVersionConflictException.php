<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ApplicantVersionConflictException extends Exception
{
    public function __construct(public readonly int $applicantId)
    {
        parent::__construct('Applicant version conflict.');
    }

    public function report(): bool
    {
        return false;
    }

    public function render(Request $request): Response
    {
        return response()->view('errors.409', ['applicantId' => $this->applicantId], 409);
    }
}
