<?php
namespace App\Http\Controllers\Farmer;
use App\Http\Controllers\Controller;
use App\Http\Controllers\PortalController;
use App\Http\Requests\FarmerApplicationRequest;
use App\Services\FarmerSubmissionService;
use Illuminate\Http\Request;
class ApplicationController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user();
        $latest = $user->latestKycSubmission;
        return view('farmer.application', ['user' => $user, 'latest' => $latest, 'portal' => PortalController::dataFor($user)]);
    }
    public function store(FarmerApplicationRequest $request, FarmerSubmissionService $service)
    {
        $service->submit($request->user(), $request->validated());
        return redirect()->route('farmer.application.edit')->with('success', 'Your application was submitted for review.');
    }
}
