<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Applications\Actions\DecideApplication;
use App\Domain\Applications\Actions\SendForDecision;
use App\Domain\Applications\Queries\FindApplication;
use App\Http\Controllers\Controller;
use App\Http\Requests\DecideApplicationRequest;
use Illuminate\Http\JsonResponse;

/**
 * The end of the way: the officer sends an inspected application to the approver, who approves or rejects it.
 */
class DecisionController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:applications.review')->only('send');
        $this->middleware('permission:applications.decide')->only('decide');
    }

    public function send(string $id, FindApplication $findApplication, SendForDecision $sendForDecision): JsonResponse
    {
        $application = $sendForDecision->handle($findApplication->handle($id));

        return $this->success(ApplicationController::details($application), __('Application sent for the decision.'));
    }

    public function decide(DecideApplicationRequest $request, string $id, FindApplication $findApplication, DecideApplication $decideApplication): JsonResponse
    {
        $approved = $request->validated('decision') === 'approved';
        $application = $decideApplication->handle($findApplication->handle($id), $request->user(), $approved, $request->validated('note'));

        return $this->success(ApplicationController::details($application), $approved ? __('Application approved.') : __('Application rejected.'));
    }
}
