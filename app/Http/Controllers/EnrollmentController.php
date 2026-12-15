<?php

namespace App\Http\Controllers;

use App\Services\Enrollment\EnrollmentFacade;
use Illuminate\Http\Request;

class EnrollmentController extends Controller {
    
    //Link to Facade
    private EnrollmentFacade $enrollmentFacade;

    public function __construct(EnrollmentFacade $enrollmentFacade) {
        $this->enrollmentFacade = $enrollmentFacade;
    }

    //get enrollment dashboard
    public function index(Request $request) {
        $data = $this->enrollmentFacade->getEnrollmentDashboard(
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

    public function reserve(Request $request, int $classId) {
        $result = $this->enrollmentFacade->reserveSeat(
                $request->user(),
                $classId
        );

        return redirect()->route('enrollment.timeslots', [
                    'courseId' => $result['course_id'],
                    'section' => $result['section'],
                ])->with('success', 'Class reservation saved.');
    }

    public function remove(Request $request, int $classId) {
        $result = $this->enrollmentFacade->removeReservation(
                $request->user(),
                $classId
        );
        if ($request->boolean('return_to_overview')) {
            return redirect()
                            ->route('enrollment.index')
                            ->with('success', 'Class reservation removed.');
        }

        return redirect()->route('enrollment.timeslots', [
                    'courseId' => $result['course_id'],
                    'section' => $result['section'],
                ])->with('success', 'Class reservation removed.');
    }
}
