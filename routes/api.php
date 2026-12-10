<?php

use App\Http\Controllers\AuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ExtensionsController;
use App\Http\Controllers\DepartmentsController;
use App\Http\Controllers\EvaluationController;


/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::prefix('users')->group(function () {
    Route::get("/", [AuthController::class, "index"]);
    Route::get("/evaluators", [AuthController::class, "evaluators"]);
    Route::get("/roles", [AuthController::class, "roles"]);
    Route::get("/user/{user}", [AuthController::class, "show"]);
    Route::get("/user/data/{user}", [AuthController::class, "single"]);
    Route::post("/store", [AuthController::class, "store"]);
    Route::post("/update/{user}", [AuthController::class, "update"]);
    Route::get("/remove/{user}", [AuthController::class, "destroy"]);
});

Route::prefix('departments')->group(function () {
    Route::get("/", [DepartmentsController::class, "index"]);
    Route::get("/department/{department}", [DepartmentsController::class, "show"]);
    Route::post("/store", [DepartmentsController::class, "store"]);
    Route::post("/update/{department}", [DepartmentsController::class, "update"]);
    Route::get("/remove/{department}", [DepartmentsController::class, "destroy"]);
});

Route::prefix('extensions')->group(function () {
    Route::get("/", [ExtensionsController::class, "index"]);
    Route::get("/extension/{extension}", [ExtensionsController::class, "show"]);
    Route::get("/extension/route/{route}", [ExtensionsController::class, "showByExtensionNum"]);
    Route::post("/store", [ExtensionsController::class, "store"]);
    Route::post("/update/{extension}", [ExtensionsController::class, "update"]);
    Route::get("/remove/{extension}", [ExtensionsController::class, "destroy"]);

    // filter
    Route::post("/filter", [ExtensionsController::class, "extensionsFilter"]);

    //new filter
    Route::post("/new/filter", [ExtensionsController::class, "newExtensionsFilter"]);
    //new filter
    Route::post("/violationsFilter", [ExtensionsController::class, "violationsFilter"]);
});

Route::prefix('evaluations')->group(function () {
    Route::get("/", [EvaluationController::class, "AllEvaluations"]);
    Route::get("/evaluator/violation/valid/{id}", [EvaluationController::class, "is_violation_by_Evaluator"]);
    Route::get("/evaluator/violation/invalid/{id}", [EvaluationController::class, "not_violation_by_Evaluator"]);
    Route::get("/evaluator/valid/{id}", [EvaluationController::class, "evaluator_violations"]);
    Route::get("/evaluator/invalid/{id}", [EvaluationController::class, "evaluator_not_violations"]);
    Route::get("/auditor/evaluations", [EvaluationController::class, "violations_by_Supervisor"]);
    Route::get("/evaluation/{evaluations}", [EvaluationController::class, "SingleEvaluation"]);
    Route::get("/evaluation/delay", [EvaluationController::class, "evaluations_delay_count"]);
    Route::post("/store/evaluator", [EvaluationController::class, "EvaluatorStoreData"]);
    Route::post("/store/supervisor/{evaluation}", [EvaluationController::class, "SupervisorStoreData"]);
    Route::post("/store/auditor/{evaluation}", [EvaluationController::class, "AuditorStoreData"]);

    //update
    Route::post("/update/evaluator/{id}", [EvaluationController::class, "EvaluatorUpdateData"]);
    Route::post("/store/supervisor/{evaluation}", [EvaluationController::class, "SupervisorStoreData"]);
    Route::post("/store/auditor/{evaluation}", [EvaluationController::class, "AuditorStoreData"]);

    // filter
    Route::post("/filter", [EvaluationController::class, "evaluationsFilter"]);
});


Route::get('/testenv', function () {

    if (env('APP_ENV') == 'local') {
        return response()->json(['url' => env('DY_TEST_BASE_URL')]);
    } elseif (env('APP_ENV') == 'staging') {
        return response()->json(['url' => env('DY_TEST_BASE_URL')]);
    } elseif (env('APP_ENV') == 'production') {
        return response()->json(['url' => env('DY_LIVE_BASE_URL')]);
    }
    return response()->json(['status' => 'ok'], 200);
});
Route::get('/status', function () {
    return response()->json(['status' => 'ok'], 200);
});
