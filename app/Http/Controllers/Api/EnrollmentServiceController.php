<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Enrollment\EnrollmentFacade;
use Illuminate\Http\Request;

class EnrollmentServiceController extends Controller {

    public function __construct(
            private EnrollmentFacade $enrollment
    ) {
        
    }

    public function index(Request $request) {
        $data = $request->validate([
            'studentId' => ['required', 'integer', 'min:1'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);

        return response()->json(
                        $this->enrollment->getConfirmedEnrollments(
                                (int) $data['studentId'],
                                (int) ($data['page'] ?? 1)
                        )
                );
    }
}
