<?php

namespace App\Http\Controllers;

use Illuminate\Routing\Controller as BaseController;

/**
 * Controllers declare their permission middleware in the constructor; the routes carry only the guard.
 * Each action writes its own JSON response: a resource for reads, a message (with the entity) for writes.
 */
abstract class Controller extends BaseController {}
