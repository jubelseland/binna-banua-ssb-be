<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Controllers\Api\V1\Concerns\PublicRegistrationEndpoints;

final class StudentRegistrationController extends ApiController
{
    use PublicRegistrationEndpoints;
}
