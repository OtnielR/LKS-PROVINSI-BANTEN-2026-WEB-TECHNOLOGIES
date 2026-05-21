<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Http\Requests\StorePageRequest;
use App\Http\Requests\UpdatePageRequest;
use App\Models\PageSection;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Auth;

class PageController extends Controller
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
        $user = Auth::guard("sanctum")->user();


        $pages = Page::query()->where("user_id", $user->id)->get();


        return response()->json([
            "status" => "success",
            "message" => "Get all pages successful",
            "data" => [
                "pages" => $pages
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
    public function store(StorePageRequest $request)
    {
        if (!Auth::guard("sanctum")->check()) {
            throw new HttpResponseException(response()->json([
                "status" => "error",
                "message" => "Unauthenticated"
            ], 401));
        }

        $user = Auth::guard("sanctum")->user();

        $data = $request->validated();

        $page = Page::create([
            "title"=> $data["title"],
            "slug"=> $data["slug"],
            "summary" => $data["summary"],
            "user_id" => $user->id
        ]);

        return response()->json([
            "status" => "success",
            "message" => "Page created successful",
            "data" => $page
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show($pageSlug)
    {
        if (!Auth::guard("sanctum")->check()) {
            throw new HttpResponseException(response()->json([
                "status" => "error",
                "message" => "Unauthenticated"
            ], 401));
        }

        $user = Auth::guard("sanctum")->user();
        $page = Page::query()->where("slug", $pageSlug)->first();

        if (!$page) {
            throw new HttpResponseException(response()->json([
                "status" => "error",
                "message" => "Not found"
            ], 404));
        }

         if ($user->id !== $page->user_id) {
            throw new HttpResponseException(response()->json([
                "status" => "error",
                "message" => "Forbidden access"
            ], 403));
        }

        $pageSections = PageSection::query()->where("page_id", $page->id)->with(["template.fields"])->get();

        return response()->json([
            "status" => "success",
            "message" => "Get page successful",
            "data" => [
                "id" => $page->id,
                "user_id" => $page->user_id,
                "title" => $page->title,
                "slug"=> $page->slug,
                "summary" => $page->summary,
                "sections" => $pageSections
            ]
        ], 201);

    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Page $page)
    {

    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdatePageRequest $request, $pageSlug)
    {
        $data = $request->validated();

        if (!Auth::guard("sanctum")->check()) {
            throw new HttpResponseException(response()->json([
                "status" => "error",
                "message" => "Unauthenticated"
            ], 401));
        }

        $user = Auth::guard("sanctum")->user();
        $page = Page::query()->where("slug", $pageSlug)->with(["sections"])->first();

        if (!$page) {
            throw new HttpResponseException(response()->json([
                "status" => "error",
                "message" => "Not found"
            ], 404));
        }

         if ($user->id !== $page->user_id) {
            throw new HttpResponseException(response()->json([
                "status" => "error",
                "message" => "Forbidden access"
            ], 403));
        }

        $page->update($data);

        return response()->json([
            "status" => "success",
            "message" => "Page updated successful",
            "data" => $page
        ], 201);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($pageSlug)
    {
        if (!Auth::guard("sanctum")->check()) {
            throw new HttpResponseException(response()->json([
                "status" => "error",
                "message" => "Unauthenticated"
            ], 401));
        }

        $user = Auth::guard("sanctum")->user();
        $page = Page::query()->where("slug", $pageSlug)->with(["sections"])->first();

        if (!$page) {
            throw new HttpResponseException(response()->json([
                "status" => "error",
                "message" => "Not found"
            ], 404));
        }

         if ($user->id !== $page->user_id) {
            throw new HttpResponseException(response()->json([
                "status" => "error",
                "message" => "Forbidden access"
            ], 403));
        }

        $page->delete();

        return response()->json([
            "status" => "success",
            "message" => "Page deleted successful",
        ], 201);
    }
}
