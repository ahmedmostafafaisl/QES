<?php

namespace App\Http\Controllers;

use App\Models\Extension;
use App\Models\User;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ExtensionsController extends Controller
{
    public function index()
    {
        $items = Extension::with('department')->get();
        return response(['data' => $items, 'status' => 200]);
    }

    public function store(Request $request)
    {
        $request->validate(
            [
                "department_id" => "required",
                "name" => "required|string",
                'employee_number' => "required|string",
                "route" => "required|unique:extensions,route",

            ],
            [
                'department_id.required' => 'يجب إختيار القسم', // custom message
                'route.required' => 'يجب إدخال رقم التحويلة', // custom message
                'route.unique' => 'لا يمكن تكرار رقم التحويلة', // custom message
                'name.required' => 'يجب إدخال إسم القسم', // custom message
                'employee_number.required' => 'يجب إدخال  الرقم الوظيفي', // custom message

            ]
        );

        $extension = new Extension();
        $extension->department_id = $request->department_id;
        $extension->name = $request->name;
        $extension->route = $request->route;
        $extension->employee_number = $request->employee_number;

        $extension->save();
        return response(['data' => $extension, 'status' => 200]);
    }

    public function show($id)
    {
        try {
            $extension = Extension::where('id', $id)->with('department')->get();
            return response(['data' => $extension[0], 'status' => 200]);
        } catch (\Throwable $th) {
            return response(['message' => 'Item Not Found!', 'status' => 404]);
        }
    }

    public function showByExtensionNum($route)
    {
        try {
            $extension = Extension::where('route', $route)->with('department')->get();
            return response(['data' => $extension[0], 'status' => 200]);
        } catch (\Throwable $th) {
            return response(['message' => 'Item Not Found!', 'status' => 404]);
        }
    }


    public function update(Request $request, $id)
    {
        try {
            $request->validate(
                [
                    "department_id" => "required",
                    "name" => "required|string",
                    'employee_number' => "required|string",
                    "route" => "required",
                ],
                [
                    'department_id.required' => 'يجب إختيار القسم', // custom message
                    'route.required' => 'يجب إدخال رقم التحويلة', // custom message
                    'name.required' => 'يجب إدخال إسم القسم', // custom message
                    'employee_number.required' => 'يجب إدخال  الرقم الوظيفي', // custom message
                ]
            );

            $extension = Extension::findOrFail($id);
            $extension->department_id = $request->department_id;
            $extension->name = $request->name;
            $extension->route = $request->route;
            $extension->employee_number = $request->employee_number;
            $extension->update();

            return response(['data' => $extension, 'status' => 200]);
        } catch (\Throwable $th) {
            return response(['message' => 'Item Not Found!', 'status' => 404]);
        }
    }

    public function destroy($id)
    {
        try {

            $extension = Extension::findOrFail($id);
            $extension->delete();
            return response(['data' => $extension, 'status' => 200]);
        } catch (\Throwable $th) {
            return response(['message' => 'Item Not Found!', 'status' => 404]);
        }
    }

    public function extensionsFilter(Request $request)
    {
        // Validate input dates
        $request->validate([
            'date_from' => 'required|date',
            'date_to' => 'required|date|after_or_equal:date_from',
            // Optional: the evaluators picked in the frontend (from GET /api/users/evaluators).
            // Leave it out to include every user whose role is Evaluator.
            'evaluator_ids' => 'nullable|array',
            'evaluator_ids.*' => 'integer',
        ]);

        // Inputs
        $fromDate = Carbon::parse($request->input('date_from'))->startOfDay();
        $toDate = Carbon::parse($request->input('date_to'))->endOfDay();
        $departmentId = $request->input('department_id');
        $perPage = $request->get('per_page', 10);
        $page = $request->get('page', 1);

        // Evaluators to filter: read from the users table instead of a fixed list
        $evaluatorsQuery = User::evaluators()->select('id', 'name', 'email')->orderBy('id');
        if ($request->filled('evaluator_ids')) {
            $evaluatorsQuery->whereIn('id', $request->input('evaluator_ids'));
        }
        $evaluatorUsers = $evaluatorsQuery->get()->keyBy('id');
        $evaluatorIds = $evaluatorUsers->keys()->all();

        // Totals Query
        $totalsQuery = DB::table('evaluations')
            ->select(
                'evaluator_id',
                DB::raw('COUNT(id) as total_calls'),
                DB::raw("SUM(CASE WHEN is_violation_evaluator = 1 AND is_violation_auditor = 'confirmed' THEN 1 ELSE 0 END) as total_violations"),
                DB::raw("SUM(CASE WHEN is_violation_evaluator = 1 AND is_violation_auditor = 'warning' THEN 1 ELSE 0 END) as total_warnings")
            )
            ->whereIn('evaluator_id', $evaluatorIds)
            ->whereBetween('created_at', [$fromDate, $toDate]);

        if ($departmentId) {
            $totalsQuery->where('department_id', $departmentId);
        }

        $totals = $totalsQuery->groupBy('evaluator_id')->get()->keyBy('evaluator_id');

        // Daily Query
        $dailyQuery = DB::table('evaluations')
            ->select(
                DB::raw('DATE(created_at) as day_date'),
                'evaluator_id',
                DB::raw('COUNT(id) as calls'),
                DB::raw("SUM(CASE WHEN is_violation_evaluator = 1  THEN 1 ELSE 0 END) as violations"),
                DB::raw("SUM(CASE WHEN is_violation_evaluator = 1  THEN 1 ELSE 0 END) as warnings")
            )
            ->whereIn('evaluator_id', $evaluatorIds)
            ->whereBetween('created_at', [$fromDate, $toDate]);

        if ($departmentId) {
            $dailyQuery->where('department_id', $departmentId);
        }

        $groupedResults = $dailyQuery->groupBy('day_date', 'evaluator_id')
            ->orderBy('day_date', 'asc')
            ->get()
            ->groupBy('day_date');

        // Convert to formatted response
        $evaluatorIdsCollection = collect($evaluatorIds);
        $allDates = $groupedResults->keys()->values();
        $totalDates = $allDates->count();

        // Paginate manually in PHP
        $paginatedDates = $allDates->slice(($page - 1) * $perPage, $perPage);
        $response = [];
        $dateId = ($page - 1) * $perPage + 1;

        foreach ($paginatedDates as $date) {
            $evaluators = $groupedResults[$date];

            $formattedEvaluators = $evaluatorIdsCollection->map(function ($evaluatorId) use ($evaluators, $totals, $evaluatorUsers) {
                $dailyData = $evaluators->firstWhere('evaluator_id', $evaluatorId) ?? (object) [
                    'calls' => 0,
                    'violations' => 0,
                    'warnings' => 0,
                ];

                $totalData = $totals->get($evaluatorId, (object) [
                    'total_calls' => 0,
                    'total_violations' => 0,
                    'total_warnings' => 0,
                ]);

                $evaluator = $evaluatorUsers->get($evaluatorId);

                return [
                    'evaluator_id' => $evaluatorId,
                    'evaluator_name' => $evaluator->name ?? null,
                    'evaluator_email' => $evaluator->email ?? null,
                    'calls' => $dailyData->calls,
                    'violations' => $dailyData->violations,
                    'warnings' => $dailyData->warnings,
                    'total_calls' => $totalData->total_calls,
                    'total_violations' => $totalData->total_violations,
                    'total_warnings' => $totalData->total_warnings,
                ];
            })->values()->toArray();

            $response[] = [
                'id' => $dateId++,
                'date' => $date,
                'evaluators' => $formattedEvaluators,
            ];
        }

        return response()->json([
            'data' => $response,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total_items' => $totalDates,
                'total_pages' => ceil($totalDates / $perPage),
            ],
            'status' => 200,
        ]);
    }

    public function newExtensionsFilter(Request $request)
    {
        // Validate input dates
        $request->validate([
            'date_from' => 'required|date',
            'date_to' => 'required|date|after_or_equal:date_from',
        ]);

        // Inputs
        $fromDate = Carbon::parse($request->input('date_from'))->startOfDay();
        $toDate = Carbon::parse($request->input('date_to'))->endOfDay();
        $departmentId = $request->input('department_id');
        $perPage = $request->get('per_page', 10);
        $page = $request->get('page', 1);

        // Evaluators to filter
        $evaluatorIds = [13, 44, 51, 74];

        // Totals Query
        $totalsQuery = DB::table('evaluations')
            ->select(
                'evaluator_id',
                DB::raw('COUNT(id) as total_calls'),
                DB::raw("SUM(CASE WHEN is_violation_evaluator = 1   THEN 1 ELSE 0 END) as total_violations"),
                DB::raw("SUM(CASE WHEN is_violation_evaluator = 1   THEN 1 ELSE 0 END) as total_warnings")
            )
            ->whereIn('evaluator_id', $evaluatorIds)
            ->whereBetween('created_at', [$fromDate, $toDate]);

        if ($departmentId) {
            $totalsQuery->where('department_id', $departmentId);
        }

        $totals = $totalsQuery->groupBy('evaluator_id')->get()->keyBy('evaluator_id');

        // Daily Query
        $dailyQuery = DB::table('evaluations')
            ->select(
                DB::raw('DATE(created_at) as day_date'),
                'evaluator_id',
                DB::raw('COUNT(id) as calls'),
                DB::raw("SUM(CASE WHEN is_violation_evaluator = 1 OR is_violation_auditor = 'confirmed' THEN 1 ELSE 0 END) as violations"),
                DB::raw("SUM(CASE WHEN is_violation_evaluator = 1 OR is_violation_auditor = 'warning' THEN 1 ELSE 0 END) as warnings")
            )
            ->whereIn('evaluator_id', $evaluatorIds)
            ->whereBetween('created_at', [$fromDate, $toDate]);

        if ($departmentId) {
            $dailyQuery->where('department_id', $departmentId);
        }

        $groupedResults = $dailyQuery->groupBy('day_date', 'evaluator_id')
            ->orderBy('day_date', 'asc')
            ->get()
            ->groupBy('day_date');

        // Convert to formatted response
        $evaluatorIdsCollection = collect($evaluatorIds);
        $allDates = $groupedResults->keys()->values();
        $totalDates = $allDates->count();

        // Paginate manually in PHP
        $paginatedDates = $allDates->slice(($page - 1) * $perPage, $perPage);
        $response = [];
        $dateId = ($page - 1) * $perPage + 1;

        foreach ($paginatedDates as $date) {
            $evaluators = $groupedResults[$date];

            $formattedEvaluators = $evaluatorIdsCollection->map(function ($evaluatorId) use ($evaluators, $totals) {
                $dailyData = $evaluators->firstWhere('evaluator_id', $evaluatorId) ?? (object) [
                    'calls' => 0,
                    'violations' => 0,
                    'warnings' => 0,
                ];

                $totalData = $totals->get($evaluatorId, (object) [
                    'total_calls' => 0,
                    'total_violations' => 0,
                    'total_warnings' => 0,
                ]);

                return [
                    'evaluator_id' => $evaluatorId,
                    'calls' => $dailyData->calls,
                    'violations' => $dailyData->violations,
                    'warnings' => $dailyData->warnings,
                    'total_calls' => $totalData->total_calls,
                    'total_violations' => $totalData->total_violations,
                    'total_warnings' => $totalData->total_warnings,
                ];
            })->values()->toArray();

            $response[] = [
                'id' => $dateId++,
                'date' => $date,
                'evaluators' => $formattedEvaluators,
            ];
        }

        return response()->json([
            'data' => $response,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total_items' => $totalDates,
                'total_pages' => ceil($totalDates / $perPage),
            ],
            'status' => 200,
        ]);
    }

    public function violationsFilter(Request $request)
    {
        // Validate input dates
        $request->validate([
            'date_from' => 'required|date',
            'date_to' => 'required|date|after_or_equal:date_from',
        ]);

        // Inputs
        $fromDate = Carbon::parse($request->input('date_from'))->startOfDay();
        $toDate = Carbon::parse($request->input('date_to'))->endOfDay();
        $departmentId = $request->input('department_id');
        $perPage = $request->get('per_page', 10);
        $page = $request->get('page', 1);

        // Evaluators to filter
        $evaluatorIds = [13, 44, 51, 74];

        // Totals Query - WITH VIOLATIONS ONLY
        $totalsQuery = DB::table('evaluations')
            ->select(
                'evaluator_id',
                DB::raw('COUNT(id) as total_calls'),
                DB::raw("SUM(CASE WHEN is_violation_auditor = 'confirmed' THEN 1 ELSE 0 END) as total_violations"),
                DB::raw("SUM(CASE WHEN is_violation_auditor = 'warning' THEN 1 ELSE 0 END) as total_warnings")
            )
            ->where('is_violation_evaluator', 1)
            ->whereIn('evaluator_id', $evaluatorIds)
            ->whereBetween('created_at', [$fromDate, $toDate]);

        if ($departmentId) {
            $totalsQuery->where('department_id', $departmentId);
        }

        $totals = $totalsQuery->groupBy('evaluator_id')->get()->keyBy('evaluator_id');

        // Daily Query - WITH VIOLATIONS ONLY
        $dailyQuery = DB::table('evaluations')
            ->select(
                DB::raw('DATE(created_at) as day_date'),
                'evaluator_id',
                DB::raw('COUNT(id) as calls'),
                DB::raw("COUNT(*) as violations"),
                DB::raw("COUNT(*) as warnings")
            )
            ->where('is_violation_evaluator', 1)
            ->whereIn('evaluator_id', $evaluatorIds)
            ->whereBetween('created_at', [$fromDate, $toDate]);

        if ($departmentId) {
            $dailyQuery->where('department_id', $departmentId);
        }

        $groupedResults = $dailyQuery->groupBy('day_date', 'evaluator_id')
            ->orderBy('day_date', 'asc')
            ->get()
            ->groupBy('day_date');

        // Format response
        $evaluatorIdsCollection = collect($evaluatorIds);
        $allDates = $groupedResults->keys()->values();
        $totalDates = $allDates->count();

        $paginatedDates = $allDates->slice(($page - 1) * $perPage, $perPage);
        $response = [];
        $dateId = ($page - 1) * $perPage + 1;

        foreach ($paginatedDates as $date) {
            $evaluators = $groupedResults[$date];

            $formattedEvaluators = $evaluatorIdsCollection->map(function ($evaluatorId) use ($evaluators, $totals) {
                $dailyData = $evaluators->firstWhere('evaluator_id', $evaluatorId) ?? (object) [
                    'calls' => 0,
                    'violations' => 0,
                    'warnings' => 0,
                ];

                $totalData = $totals->get($evaluatorId, (object) [
                    'total_calls' => 0,
                    'total_violations' => 0,
                    'total_warnings' => 0,
                ]);

                return [
                    'evaluator_id' => $evaluatorId,
                    'calls' => $dailyData->calls,
                    'violations' => $dailyData->violations,
                    'warnings' => $dailyData->warnings,
                    'total_calls' => $totalData->total_calls,
                    'total_violations' => $totalData->total_violations,
                    'total_warnings' => $totalData->total_warnings,
                ];
            })->values()->toArray();

            $response[] = [
                'id' => $dateId++,
                'date' => $date,
                'evaluators' => $formattedEvaluators,
            ];
        }

        return response()->json([
            'data' => $response,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total_items' => $totalDates,
                'total_pages' => ceil($totalDates / $perPage),
            ],
            'status' => 200,
        ]);
    }
}
