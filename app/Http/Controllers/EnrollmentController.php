<?php

namespace App\Http\Controllers;

use App\Services\Enrollment\EnrollmentFacade;
use Illuminate\Http\Request;

class EnrollmentController extends Controller {

    private EnrollmentFacade $enrollmentFacade;

    public function __construct(EnrollmentFacade $enrollmentFacade) {
        $this->enrollmentFacade = $enrollmentFacade;
    }

    public function index(Request $request) {
        $data = $this->enrollmentFacade->getEnrollmentOverview(
                $request->user()
        );

        return view('enrollment.index', $data);
    }

    public function course(Request $request, int $courseId) {
        $data = $this->enrollmentFacade->getCourseDetails(
                $request->user(),
                $courseId
        );

        return view('enrollment.course', $data);
    }

    public function timeslots(
            Request $request,
            int $courseId,
            string $section
    ) {
        $data = $this->enrollmentFacade->getAvailableTimeslots(
                $request->user(),
                $courseId,
                $section
        );

        return view('enrollment.timeslots', $data);
    }
}
