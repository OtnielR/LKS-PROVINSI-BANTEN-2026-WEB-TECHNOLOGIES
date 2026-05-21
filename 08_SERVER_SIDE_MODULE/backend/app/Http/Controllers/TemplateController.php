<?php

namespace App\Http\Controllers;

use App\Models\Template;
use App\Http\Requests\StoreTemplateRequest;
use App\Http\Requests\UpdateTemplateRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Auth;

class TemplateController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        if (!Auth::guard("sanctum")->check()) {
            throw new HttpResponseException(response()->json([
                "status" => "error",
                "message" => "Unauthenticated"
            ], 401));
        }

        $templates = Template::all();

        return response()->json([
            "status" => "success",
            "message" => "Get all templates successful",
            "data" => [
                "templates" => $templates
            ]
        ], 200);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreTemplateRequest $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show($templateSlug)
    {
        if (!Auth::guard("sanctum")->check()) {
            throw new HttpResponseException(response()->json([
                "status" => "error",
                "message" => "Unauthenticated"
            ], 401));
        }

        $template = Template::query()->where("slug", $templateSlug)->first();

        if (!$template) {
            throw new HttpResponseException(response()->json([
                "status" => "error",
                "message" => "Not found"
            ], 404));
        }

        return response()->json([
            "status" => "success",
            "message" => "Get all template successful",
            "data" => $template
        ], 200);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Template $template)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateTemplateRequest $request, Template $template)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Template $template)
    {
        //
    }
}
