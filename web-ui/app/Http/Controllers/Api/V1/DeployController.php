<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Controllers\DeployController as WebDeployController;
use Illuminate\Http\Request;

class DeployController extends Controller
{
    public function deploy(Request $request)
    {
        return app(WebDeployController::class)->deploy($request);
    }

    public function export()
    {
        return app(WebDeployController::class)->export();
    }
}
