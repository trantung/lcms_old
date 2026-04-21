<?php

namespace App\Http\Controllers\ApiFe;

use Illuminate\Http\Request;
use App\Models\OpenAiContext;
use App\Models\Category;
use App\Http\Controllers\BaseApiController;

class ContextCategoryController extends BaseApiController
{
    public function index()
    {
        // $data = Category::orderBy('id', 'desc')->get();
        // return $this->responseSuccess(200, $data->toArray());

        $data = Category::whereHas('contexts', function($query) {
            $query->whereNull('deleted_at');
        })->orderBy('id', 'desc')->get();
        return $this->responseSuccess(200, $data->toArray());
    }
}
