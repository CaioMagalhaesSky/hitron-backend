<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;

    /**
     * Except params from request for paginate.
     *
     * @var array
     */
    protected $requestExcept = [
        'limit', 
        'order_by', 
        'order', 
        'page', 
        'count', 
        'current_page', 
        'last_page', 
        'next_page_url', 
        'per_page', 
        'previous_page_url', 
        'total', 
        'url', 
        'from', 
        'to', 
    ];
}