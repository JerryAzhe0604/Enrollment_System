<?php

namespace App\Http\Controllers;

use App\Services\Enrollment\EnrollmentConfirmationService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class EnrollmentReviewController extends Controller {

    public function __construct(
            private EnrollmentConfirmationService $confirmation
    ) {
        
    }

    public function show(Request $request) {
        return response()
                        ->view(
                                'enrollment.review',
                                $this->confirmation->review($request->user())
                        )
                        ->header('Cache-Control', 'no-store, private');
    }

    public function confirm(Request $request) {
        try {
            $data = $request->validate([
                'review_token' => ['required', 'string', 'size:64'],
            ]);

            $this->confirmation->confirm(
                    $request->user(),
                    $data['review_token']
            );
        } catch (ValidationException $exception) {
            return redirect()
                            ->route('enrollment.review')
                            ->withErrors($exception->errors());
        }

        return redirect()
                        ->route('enrollment.review')
                        ->with(
                                'success',
                                'Your enrollment is confirmed. '
                                . 'Your timetable has been saved.'
                        );
    }
}
