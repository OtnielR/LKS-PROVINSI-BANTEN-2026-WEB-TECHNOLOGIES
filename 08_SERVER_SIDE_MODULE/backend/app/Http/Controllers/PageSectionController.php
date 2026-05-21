<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReorderRequest;
use App\Models\PageSection;
use App\Http\Requests\StorePageSectionRequest;
use App\Http\Requests\UpdatePageSectionRequest;
use App\Models\Page;
use App\Models\SectionFieldValue;
use App\Models\Template;
use App\Models\TemplateField;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Auth;

class PageSectionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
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
    public function store(StorePageSectionRequest $request, $pageSlug)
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

        $pageSection = PageSection::create([
            "page_id" => $page->id,
            "template_id" => $data["template_id"],
            "position" => $data["position"],
            "name" => $page->slug
        ]);


        $template = Template::where("id", $pageSection->template_id)->first();
        $template_field = TemplateField::where("template_id", $template->id)->first();

        $fields = SectionFieldValue::create([
            "page_section_id" => $pageSection->id,
            "template_field_id" => $template_field->id
        ]);

        return response()->json([
            "status" => "success",
            "message" => "Section added successful",
            "data" =>  [
                "id" => $pageSection->id,
                "page_id" => $pageSection->page_id,
                "template_id" => $pageSection->template_id,
                "position" => $pageSection->position,
                "template" => $template,
                "fields" => [
                    "id" => $fields->id,
                    "name" => $template_field->name,
                    "slug" => $template->slug,
                    "value" => $fields->value,
                    "type" => $template_field->type
                ]

            ],
            "created_at" => $pageSection->created_at,
            "updated_at" => $pageSection->updated_at
        ], 201);

    }

    /**
     * Display the specified resource.
     */
    public function show(PageSection $pageSection)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(PageSection $pageSection)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdatePageSectionRequest $request, $pageSlug, $pageSectionId)
    {
     $data = $request->validated();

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

        $pageSection = PageSection::where("id", $pageSectionId)->first();

        if (!$pageSection) {
            throw new HttpResponseException(response()->json([
                "status" => "error",
                "message" => "Not found"
            ], 404));
        }

        foreach ($data["fields"] as $fieldsIndex => $fieldsData) {
            $sectionFieldValue = SectionFieldValue::where("id", $fieldsData["field_id"])->first();


            if (!$sectionFieldValue) {
                throw new HttpResponseException(response()->json([
                    "status" => "error",
                    "message" => "Not found"
                ], 404));
            }

            $sectionFieldValue->update(["value" => $fieldsData["value"]]);
        }

        $sectionFieldValue = SectionFieldValue::where("page_section_id", $pageSectionId)->get();

        return response()->json([
            "status" => "success",
            "message" => "Section updated successful",
            "data" =>  [
                "id" => $pageSection->id,
                "page_id" => $pageSection->page_id,
                "template_id" => $pageSection->template_id,
                "position" => $pageSection->position,
                "fields" => $sectionFieldValue
            ],
            "created_at" => $pageSection->created_at,
            "updated_at" => $pageSection->updated_at
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($pageSlug, $sectionId)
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

        $pageSection = PageSection::query()->where("id", $sectionId)->first();

        if (!$pageSection) {
            throw new HttpResponseException(response()->json([
                "status" => "error",
                "message" => "Not found"
            ], 404));
        }

        $pageSection->delete();


        return response()->json([
            "status" => "success",
            "message" => "Section removed successful"
        ], 200);
    }

    public function reorder(ReorderRequest $request, $pageSlug) {
        $data = $request->all();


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

        foreach ($data["section_ids"] as $sectionsIndex => $sectionId) {
            $pageSection = PageSection::query()->where("id", $sectionId)->first();


                if (!$pageSection) {
                    throw new HttpResponseException(response()->json([
                        "status" => "error",
                        "message" => "Not found"
                    ], 404));
                }

            $pageSection->update(["position" => $sectionsIndex + 1]);
            }

        return response()->json([
            "status" => "success",
            "message" => "Sections reordered successful"
        ], 200);
    }

}
