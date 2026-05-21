<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PageSectionController;
use App\Http\Controllers\TemplateController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post("/register", [AuthController::class, "register"]);
Route::post("/login", [AuthController::class, "login"]);
Route::post("/logout", [AuthController::class, "logout"]);

Route::get("/pages", [PageController::class, "index"]);
Route::get("/pages/{slug}", [PageController::class, "show"]);
Route::post("/pages", [PageController::class, "store"]);
Route::put("/pages/{slug}", [PageController::class, "update"]);
Route::delete("/pages/{slug}", [PageController::class, "destroy"]);

Route::get("/templates", [TemplateController::class, "index"]);
Route::get("/templates/{slug}", [TemplateController::class, "show"]);

Route::post("/pages/{slug}/sections", [PageSectionController::class, "store"]);
Route::put("/pages/{slug}/sections/{pageSectionId}/fields", [PageSectionController::class, "update"]);
Route::put("/pages/{slug}/sections/reorder", [PageSectionController::class, "reorder"]);
Route::delete("/pages/{slug}/sections/{sectionId}", [PageSectionController::class, "destroy"]);
