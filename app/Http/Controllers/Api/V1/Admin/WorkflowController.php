<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Controllers\Api\V1\Concerns\AdminMutationEndpoints;
use App\Http\Controllers\Api\V1\Concerns\AdminReadEndpoints;

final class WorkflowController extends ApiController
{
    use AdminMutationEndpoints;
    use AdminReadEndpoints;
}
