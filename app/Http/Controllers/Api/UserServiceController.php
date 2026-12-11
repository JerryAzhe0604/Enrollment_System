<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\UserManagement;
use Illuminate\Http\Request;

class UserServiceController extends Controller
{

    public function __construct(private UserManagement $module)
    {
    }

    public function lecturers(Request $request)
    {
        return $this->module->authorizeServiceRequest($request, fn() => response()->json($this->module->lecturerDirectory($request->all())));
    }

    public function show(Request $request, string $id)
    {
        return $this->module->authorizeServiceRequest($request, fn() => response()->json($this->module->userForService($id)));
    }
}
