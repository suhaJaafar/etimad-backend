<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Modules\Applications\Actions\DecideApplicationAction;
use App\Http\Modules\Applications\Actions\SendForDecisionAction;
use App\Http\Modules\Applications\DTOs\DecideApplicationData;
use App\Http\Modules\Applications\Queries\FindApplicationByIdQuery;
use App\Http\Requests\DecideApplicationRequest;

/**
 * The end of the way: the officer sends an inspected application to the approver, who approves or rejects it.
 */
class DecisionController extends Controller
{
    public function __construct(
        private readonly FindApplicationByIdQuery $findApplicationByIdQuery,
        private readonly SendForDecisionAction $sendForDecisionAction,
        private readonly DecideApplicationAction $decideApplicationAction,
    ) {
        $this->middleware('permission:applications.review')->only('send');
        $this->middleware('permission:applications.decide')->only('decide');
    }

    public function send(int $id)
    {
        $application = $this->sendForDecisionAction->execute($this->findApplicationByIdQuery->execute($id));

        return response()->json(['message' => __('Application sent for the decision.'), 'data' => ApplicationController::details($application)]);
    }

    public function decide(DecideApplicationRequest $request, int $id)
    {
        $data = DecideApplicationData::fromArray($request->validated());
        $application = $this->decideApplicationAction->execute($this->findApplicationByIdQuery->execute($id), $request->user(), $data);

        return response()->json([
            'message' => $data->approved ? __('Application approved.') : __('Application rejected.'),
            'data' => ApplicationController::details($application),
        ]);
    }
}
