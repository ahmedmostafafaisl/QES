<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Call;
use App\Models\Evaluation;
use App\Models\MultiEvaluation;
use App\Models\CoordinationEvaluation;
use App\Models\QualityEvaluation;
use App\Models\SalesEvaluation;
use App\Models\User;
use Carbon\Carbon;

class EvaluationController extends Controller
{

    public function AllEvaluations(Request $request)
    {
        $perPage = $request->get('per_page', 10);
        $page = $request->get('page', 1);
        $evaluations = Evaluation::with(['extension', 'call' => function ($call) {
            $call->with('department');
        }])->paginate($perPage, ['*'], 'page', $page);

        return response([
            'data' => $evaluations->items(),
            'pagination' => [
                'current_page' => $evaluations->currentPage(),
                'total_pages' => $evaluations->lastPage(),
                'per_page' => $evaluations->perPage(),
                'total_items' => $evaluations->total(),
            ],
            'status' => 200,
        ]);
    }

    public function evaluator_violations($id)
    {
        $evaluations = Evaluation::where([['is_violation_evaluator', '=', true], ['evaluator_id', '=', $id]])->with(['extension', 'call' => function ($call) {
            $call->with('department');
        }])->get();
        return response(['data' => $evaluations, 'status' => 200]);
    }

    public function evaluator_not_violations($id)
    {
        $evaluations = Evaluation::where([['is_violation_evaluator', '=', false], ['evaluator_id', '=', $id]])->with(['extension', 'call' => function ($call) {
            $call->with('department');
        }])->get();
        return response(['data' => $evaluations, 'status' => 200]);
    }

    public function is_violation_by_Evaluator($id)
    {
        $perPage = request()->get('per_page', 10); // Default to 10 items per page
        $page = request()->get('page', 1); // Default to page 1

        $user = User::with('departments')->find($id);

        if (!$user) {
            return response(['message' => 'User not found', 'status' => 404], 404);
        }

        $query = Evaluation::where('is_violation_evaluator', true)
            ->whereNull('is_violation_supervisor')
            ->with(['extension', 'call.department']);

        if ($user->role === 'Employee Supervisor') {
            $user_departments = $user->departments->pluck('id');
            $query->whereIn('department_id', $user_departments);
        }

        $evaluations = $query->paginate($perPage, ['*'], 'page', $page);

        return response([
            'data' => $evaluations->items(),
            'pagination' => [
                'current_page' => $evaluations->currentPage(),
                'total_pages' => $evaluations->lastPage(),
                'per_page' => $evaluations->perPage(),
                'total_items' => $evaluations->total(),
            ],
            'status' => 200,
        ]);
    }


    public function not_violation_by_Evaluator($id)
    {
        $perPage = request()->get('per_page', 10); // Default to 10 items per page
        $page = request()->get('page', 1); // Default to page 1

        $user = User::with('departments')->find($id);

        if (!$user) {
            return response(['message' => 'User not found', 'status' => 404], 404);
        }

        $query = Evaluation::where('is_violation_evaluator', false)
            ->whereNull('is_violation_supervisor')
            ->with(['extension', 'call.department']);

        if ($user->role === 'Employee Supervisor') {
            $user_departments = $user->departments->pluck('id');
            $query->whereIn('department_id', $user_departments);
        }

        $evaluations = $query->paginate($perPage, ['*'], 'page', $page);

        return response([
            'data' => $evaluations->items(),
            'pagination' => [
                'current_page' => $evaluations->currentPage(),
                'total_pages' => $evaluations->lastPage(),
                'per_page' => $evaluations->perPage(),
                'total_items' => $evaluations->total(),
            ],
            'status' => 200,
        ]);
    }


    public function auditor_get_violation()
    {
        $evaluations = Evaluation::where([['is_violation_supervisor', '!=', null], ['is_violation_auditor', '=', null]])->with(['extension', 'call' => function ($call) {
            $call->with('department');
        }])->get();

        return response(['data' => $evaluations, 'status' => 200]);
    }

    public function evaluations_delay_count()
    {
        $evaluation = Evaluation::where([['is_violation_evaluator', '!=', null], ['is_violation_supervisor', '=', null], ['created_at', '<=', Carbon::now()->subDays(2)->toDateTimeString()]])->get();
        $numb = Evaluation::where([['is_violation_evaluator', '!=', null], ['is_violation_supervisor', '=', null], ['created_at', '<=', Carbon::now()->subDays(2)->toDateTimeString()]])->count();
        return response(['data' => $evaluation, 'status' => 200, 'count' => $numb]);
    }

    public function SingleEvaluation($id)
    {
        $evaluation = Evaluation::where('id', $id)->with(['extension', 'multiEvaluations', 'salesEvaluations', 'coordinationEvaluations', 'qualityEvaluations', 'call' => function ($call) {
            $call->with('department');
        }])->first();
        $evaluation->evaluator_id = User::select('email')->where('id', $evaluation->evaluator_id)->first();
        $evaluation->evaluator_id = $evaluation->evaluator_id->email ?? null;

        if ($evaluation->supervisor_id !== null) {
            $supervisor = User::select('email')->where('id', $evaluation->supervisor_id)->first();
            $evaluation->supervisor_id = $supervisor ? $supervisor->email : null;
        }

        if ($evaluation->auditor_id !== null) {
            $auditor = User::select('email')->where('id', $evaluation->auditor_id)->first();
            $evaluation->auditor_id = $auditor ? $auditor->email : null;
        }
        return response(['data' => $evaluation, 'status' => 200]);
    }
    public function EvaluatorStoreData(Request $request)
    {
        // Check if the request contains $evaluation_id
        if ($request->has('evaluation_id') && $request->input('evaluation_id') !== null) {
            // Get the evaluation_id from the request
            $evaluationId = $request->input('evaluation_id');

            // Call the EvaluatorUpdateData function, passing the request and evaluationId as parameters
            return $this->EvaluatorUpdateData($request, $evaluationId);
        }
        if ($request->form_type === 'SalesEvaluation') {
            $request->validate([
                "department_id" => "required|string",
                "duration" => "required|string",
                "call_from" => "required|string",
                "call_to" => "required|string",
                "uid" => "required|string|unique:calls,uid",
                "call_date" => "nullable",
                "status" => "nullable",
                "extension_id" => "required|string",
                "is_violation_evaluator" => "required",
                "evaluator_note" => "nullable|string",
                "intro" => "required",
                "record_mention" => "required",
                "confrim_data" => "required",
                "confrim_order_data" => "required",
                "products_price" => "required",
                "installation_site_check" => "required",
                "other_products_mention" => "required",
                "date_data_check" => "required",
                "other_services_check" => "required",
                "mention_msg" => "required",
                "social_media_rate" => "required",
                "outro" => "required",
                "evaluator_id" => "required",
            ]);
            $call = new Call();
            $call->department_id = $request->department_id;
            $call->duration = $request->duration;
            $call->call_from = $request->call_from;
            $call->call_to = $request->call_to;
            $call->uid = $request->uid;
            $call->call_date = $request->call_date;
            $call->status = $request->status;
            $call->save();

            $evaluation = new Evaluation();
            $evaluation->call_id = $call->id;
            $evaluation->department_id = $request->department_id;
            $evaluation->evaluator_id = $request->evaluator_id;
            $evaluation->extension_id = $request->extension_id;
            $evaluation->is_violation_evaluator = $request->is_violation_evaluator;
            $evaluation->evaluator_note = $request->evaluator_note;
            $evaluation->save();

            $salesEvaluation = new SalesEvaluation();
            $salesEvaluation->evaluation_id = $evaluation->id;
            $salesEvaluation->intro = $request->intro;
            $salesEvaluation->record_mention = $request->record_mention;
            $salesEvaluation->confrim_data = $request->confrim_data;
            $salesEvaluation->confrim_order_data = $request->confrim_order_data;
            $salesEvaluation->products_price = $request->products_price;
            $salesEvaluation->installation_site_check = $request->installation_site_check;
            $salesEvaluation->other_products_mention = $request->other_products_mention;
            $salesEvaluation->date_data_check = $request->date_data_check;
            $salesEvaluation->other_services_check = $request->other_services_check;
            $salesEvaluation->mention_msg = $request->mention_msg;
            $salesEvaluation->social_media_rate = $request->social_media_rate;
            $salesEvaluation->outro = $request->outro;
            $salesEvaluation->save();
            return response(['status' => 200]);
        }

        if ($request->form_type === 'QualityEvaluation') {
            $request->validate([
                "department_id" => "required|string",
                "duration" => "required|string",
                "call_from" => "required|string",
                "call_to" => "required|string",
                "uid" => "required|string|unique:calls,uid",
                "call_date" => "nullable",
                "status" => "nullable",
                "extension_id" => "required|string",
                "is_violation_evaluator" => "required",
                "evaluator_note" => "nullable|string",

                "intro" => "required",
                "record_mention" => "required",
                "confrim_data" => "required",
                "delay_question" => "required",
                "mention_msg" => "required",
                "other_services_check" => "required",
                "outro" => "required",
                "evaluator_id" => "required",

            ]);
            $call = new Call();
            $call->department_id = $request->department_id;
            $call->duration = $request->duration;
            $call->call_from = $request->call_from;
            $call->call_to = $request->call_to;
            $call->uid = $request->uid;
            $call->call_date = $request->call_date;
            $call->status = $request->status;
            $call->save();

            $evaluation = new Evaluation();
            $evaluation->call_id = $call->id;
            $evaluation->department_id = $request->department_id;
            $evaluation->evaluator_id = $request->evaluator_id;
            $evaluation->extension_id = $request->extension_id;
            $evaluation->is_violation_evaluator = $request->is_violation_evaluator;
            $evaluation->evaluator_note = $request->evaluator_note;
            $evaluation->save();

            $qualityEvaluation = new QualityEvaluation();
            $qualityEvaluation->evaluation_id = $evaluation->id;
            $qualityEvaluation->intro = $request->intro;
            $qualityEvaluation->record_mention = $request->record_mention;
            $qualityEvaluation->confrim_data = $request->confrim_data;
            $qualityEvaluation->delay_question = $request->delay_question;
            $qualityEvaluation->other_services_check = $request->other_services_check;
            $qualityEvaluation->mention_msg = $request->mention_msg;
            $qualityEvaluation->outro = $request->outro;
            $qualityEvaluation->save();

            return response(['status' => 200]);
        }

        if ($request->form_type === 'MultiEvaluation') {
            $request->validate([
                "department_id" => "required|string",
                "duration" => "required|string",
                "call_from" => "required|string",
                "call_to" => "required|string",
                "uid" => "required|string|unique:calls,uid",
                "call_date" => "nullable",
                "status" => "nullable",
                "extension_id" => "required|string",
                "is_violation_evaluator" => "required",
                "evaluator_note" => "nullable|string",

                "intro" => "required",
                "record_mention" => "required",
                "confrim_data" => "required",
                "cur_last_maintenance" => "required",
                "maintenance_price" => "required",
                "date_data_check" => "required",
                "mention_msg" => "required",
                "other_services_mention" => "required",
                "social_media_rate" => "required",
                "outro" => "required",
                "evaluator_id" => "required",
            ]);
            $call = new Call();
            $call->department_id = $request->department_id;
            $call->duration = $request->duration;
            $call->call_from = $request->call_from;
            $call->call_to = $request->call_to;
            $call->uid = $request->uid;
            $call->call_date = $request->call_date;
            $call->status = $request->status;
            $call->save();

            $evaluation = new Evaluation();
            $evaluation->call_id = $call->id;
            $evaluation->department_id = $request->department_id;
            $evaluation->evaluator_id = $request->evaluator_id;
            $evaluation->extension_id = $request->extension_id;
            $evaluation->is_violation_evaluator = $request->is_violation_evaluator;
            $evaluation->evaluator_note = $request->evaluator_note;
            $evaluation->save();

            $multiEvaluation = new MultiEvaluation();
            $multiEvaluation->evaluation_id = $evaluation->id;
            $multiEvaluation->intro = $request->intro;
            $multiEvaluation->record_mention = $request->record_mention;
            $multiEvaluation->confrim_data = $request->confrim_data;
            $multiEvaluation->cur_last_maintenance = $request->cur_last_maintenance;
            $multiEvaluation->maintenance_price = $request->maintenance_price;
            $multiEvaluation->date_data_check = $request->date_data_check;
            $multiEvaluation->other_services_mention = $request->other_services_mention;
            $multiEvaluation->social_media_rate = $request->social_media_rate;
            $multiEvaluation->mention_msg = $request->mention_msg;
            $multiEvaluation->outro = $request->outro;
            $multiEvaluation->save();
            return response(['status' => 200]);
        }

        if ($request->form_type === 'CoordinationEvaluation') {
            $request->validate([
                "department_id" => "required|string",
                "duration" => "required|string",
                "call_from" => "required|string",
                "call_to" => "required|string",
                "uid" => "required|string|unique:calls,uid",
                "call_date" => "nullable",
                "status" => "nullable",
                "extension_id" => "required|string",
                "is_violation_evaluator" => "required",
                "evaluator_note" => "nullable|string",

                "intro" => "required",
                "record_mention" => "required",
                "confrim_data" => "required",
                "date_data_check" => "required",
                "confrim_order_data_price" => "required",
                "installation_site_check" => "required",
                "other_services_check" => "required",
                "outro" => "required",
                "evaluator_id" => "required",
            ]);

            $call = new Call();
            $call->department_id = $request->department_id;
            $call->duration = $request->duration;
            $call->call_from = $request->call_from;
            $call->call_to = $request->call_to;
            $call->uid = $request->uid;
            $call->call_date = $request->call_date;
            $call->status = $request->status;
            $call->save();

            $evaluation = new Evaluation();
            $evaluation->call_id = $call->id;
            $evaluation->department_id = $request->department_id;
            $evaluation->evaluator_id = $request->evaluator_id;
            $evaluation->extension_id = $request->extension_id;
            $evaluation->is_violation_evaluator = $request->is_violation_evaluator;
            $evaluation->evaluator_note = $request->evaluator_note;
            $evaluation->save();

            $coordinationEvaluation = new CoordinationEvaluation();
            $coordinationEvaluation->evaluation_id = $evaluation->id;
            $coordinationEvaluation->intro = $request->intro;
            $coordinationEvaluation->record_mention = $request->record_mention;
            $coordinationEvaluation->confrim_data = $request->confrim_data;
            $coordinationEvaluation->confrim_order_data_price = $request->confrim_order_data_price;
            $coordinationEvaluation->installation_site_check = $request->installation_site_check;
            $coordinationEvaluation->other_services_check = $request->other_services_check;
            $coordinationEvaluation->date_data_check = $request->date_data_check;
            $coordinationEvaluation->outro = $request->outro;
            $coordinationEvaluation->save();
            return response(['status' => 200]);
        }
    }
    // new
    public function EvaluatorUpdateData(Request $request, $id)
    {

        $evaluation = Evaluation::findOrFail($id);
        $evaluation->extension;
        $call = Call::where('id', $evaluation->call_id)->first();

        // update call data
        $call->department_id = $request->department_id ??  $call->department_id;
        $call->duration = $request->duration ??  $call->duration;
        $call->call_from = $request->call_from ??  $call->call_from;
        $call->call_to = $request->call_to ??  $call->call_to;
        $call->uid = $request->uid ??  $call->uid;
        $call->call_date = $request->call_date ??  $call->call_date;
        $call->status = $request->status ??  $call->status;
        $call->save();


        // update evaluation data
        $evaluation->department_id = $request->department_id ??  $evaluation->department_id;
        $evaluation->evaluator_id = $request->evaluator_id ??  $evaluation->evaluator_id;
        $evaluation->extension_id = $request->extension_id ??  $evaluation->extension_id;
        $evaluation->is_violation_evaluator = $request->is_violation_evaluator ??  $evaluation->is_violation_evaluator;
        $evaluation->evaluator_note = $request->evaluator_note ??  $evaluation->evaluator_note;
        $evaluation->save();


        if ($request->form_type === 'SalesEvaluation') {
            $request->validate([
                // "department_id" => "required|string",
                // "duration" => "required|string",
                // "call_from" => "required|string",
                // "call_to" => "required|string",
                // "uid" => "required|string|unique:calls,uid",
                // "call_date" => "nullable",
                // "status" => "nullable",
                // "extension_id" => "required|string",
                // "is_violation_evaluator" => "required",
                // "evaluator_note" => "nullable|string",
                "intro" => "nullable",
                "record_mention" => "nullable",
                "confrim_data" => "nullable",
                "confrim_order_data" => "nullable",
                "products_price" => "nullable",
                "installation_site_check" => "nullable",
                "other_products_mention" => "nullable",
                "date_data_check" => "nullable",
                "other_services_check" => "nullable",
                "mention_msg" => "nullable",
                "social_media_rate" => "nullable",
                "outro" => "nullable",
                "evaluator_id" => "nullable",
            ]);



            // $call->department_id = $request->department_id ??  $call->department_id;
            // $call->duration = $request->duration ??  $call->duration;
            // $call->call_from = $request->call_from ??  $call->call_from;
            // $call->call_to = $request->call_to ??  $call->call_to;
            // $call->uid = $request->uid ??  $call->uid;
            // $call->call_date = $request->call_date ??  $call->call_date;
            // $call->status = $request->status ??  $call->status;
            // $call->save();




            // $evaluation->department_id = $request->department_id ??  $evaluation->department_id;
            // $evaluation->evaluator_id = $request->evaluator_id ??  $evaluation->evaluator_id;
            // $evaluation->extension_id = $request->extension_id ??  $evaluation->extension_id;
            // $evaluation->is_violation_evaluator = $request->is_violation_evaluator ??  $evaluation->is_violation_evaluator;
            // $evaluation->evaluator_note = $request->evaluator_note ??  $evaluation->evaluator_note;
            // $evaluation->save();


            $salesEvaluation = SalesEvaluation::where('evaluation_id', $evaluation->id)->first();

            $salesEvaluation->intro = $request->intro ??    $salesEvaluation->intro;
            $salesEvaluation->record_mention = $request->record_mention ??    $salesEvaluation->record_mention;
            $salesEvaluation->confrim_data = $request->confrim_data ??    $salesEvaluation->confrim_data;
            $salesEvaluation->confrim_order_data = $request->confrim_order_data ??    $salesEvaluation->confrim_order_data;
            $salesEvaluation->products_price = $request->products_price ??    $salesEvaluation->products_price;
            $salesEvaluation->installation_site_check = $request->installation_site_check ??    $salesEvaluation->installation_site_check;
            $salesEvaluation->other_products_mention = $request->other_products_mention ??    $salesEvaluation->other_products_mention;
            $salesEvaluation->date_data_check = $request->date_data_check ??    $salesEvaluation->date_data_check;
            $salesEvaluation->other_services_check = $request->other_services_check ??    $salesEvaluation->other_services_check;
            $salesEvaluation->mention_msg = $request->mention_msg ??    $salesEvaluation->mention_msg;
            $salesEvaluation->social_media_rate = $request->social_media_rate ??    $salesEvaluation->social_media_rate;
            $salesEvaluation->outro = $request->outro ??    $salesEvaluation->outro;
            $salesEvaluation->save();
        }

        if ($request->form_type === 'QualityEvaluation') {
            $request->validate([
                // "department_id" => "required|string",
                // "duration" => "required|string",
                // "call_from" => "required|string",
                // "call_to" => "required|string",
                // "uid" => "required|string|unique:calls,uid",
                // "call_date" => "nullable",
                // "status" => "nullable",
                // "extension_id" => "required|string",
                // "is_violation_evaluator" => "required",
                // "evaluator_note" => "nullable|string",

                "intro" => "nullable",
                "record_mention" => "nullable",
                "confrim_data" => "nullable",
                "delay_question" => "nullable",
                "mention_msg" => "nullable",
                "other_services_check" => "nullable",
                "outro" => "nullable",
                "evaluator_id" => "nullable",

            ]);

            // $call->department_id = $request->department_id;
            // $call->duration = $request->duration;
            // $call->call_from = $request->call_from;
            // $call->call_to = $request->call_to;
            // $call->uid = $request->uid;
            // $call->call_date = $request->call_date;
            // $call->status = $request->status;
            // $call->save();





            // $evaluation->department_id = $request->department_id;
            // $evaluation->evaluator_id = $request->evaluator_id;
            // $evaluation->extension_id = $request->extension_id;
            // $evaluation->is_violation_evaluator = $request->is_violation_evaluator;
            // $evaluation->evaluator_note = $request->evaluator_note;
            // $evaluation->save();





            $qualityEvaluation = QualityEvaluation::where('evaluation_id', $evaluation->id)->first();

            $qualityEvaluation->intro = $request->intro  ?? $qualityEvaluation->intro;
            $qualityEvaluation->record_mention = $request->record_mention  ?? $qualityEvaluation->record_mention;
            $qualityEvaluation->confrim_data = $request->confrim_data  ?? $qualityEvaluation->confrim_data;
            $qualityEvaluation->delay_question = $request->delay_question  ?? $qualityEvaluation->delay_question;
            $qualityEvaluation->other_services_check = $request->other_services_check  ?? $qualityEvaluation->other_services_check;
            $qualityEvaluation->mention_msg = $request->mention_msg  ?? $qualityEvaluation->mention_msg;
            $qualityEvaluation->outro = $request->outro ?? $qualityEvaluation->outro;
            $qualityEvaluation->save();
        }

        if ($request->form_type === 'MultiEvaluation') {
            $request->validate([
                // "department_id" => "required|string",
                // "duration" => "required|string",
                // "call_from" => "required|string",
                // "call_to" => "required|string",
                // "uid" => "required|string|unique:calls,uid",
                // "call_date" => "nullable",
                // "status" => "nullable",
                // "extension_id" => "required|string",
                // "is_violation_evaluator" => "required",
                // "evaluator_note" => "nullable|string",

                "intro" => "nullable",
                "record_mention" => "nullable",
                "confrim_data" => "nullable",
                "cur_last_maintenance" => "nullable",
                "maintenance_price" => "nullable",
                "date_data_check" => "nullable",
                "mention_msg" => "nullable",
                "other_services_mention" => "nullable",
                "social_media_rate" => "nullable",
                "outro" => "nullable",
                "evaluator_id" => "nullable",
            ]);

            // $call->department_id = $request->department_id;
            // $call->duration = $request->duration;
            // $call->call_from = $request->call_from;
            // $call->call_to = $request->call_to;
            // $call->uid = $request->uid;
            // $call->call_date = $request->call_date;
            // $call->status = $request->status;
            // $call->save();


            // $evaluation->call_id = $call->id;
            // $evaluation->department_id = $request->department_id;
            // $evaluation->evaluator_id = $request->evaluator_id;
            // $evaluation->extension_id = $request->extension_id;
            // $evaluation->is_violation_evaluator = $request->is_violation_evaluator;
            // $evaluation->evaluator_note = $request->evaluator_note;
            // $evaluation->save();


            $multiEvaluation = MultiEvaluation::where('evaluation_id', $evaluation->id)->first();


            $multiEvaluation->intro = $request->intro ??   $multiEvaluation->intro;
            $multiEvaluation->record_mention = $request->record_mention ??   $multiEvaluation->record_mention;
            $multiEvaluation->confrim_data = $request->confrim_data ??   $multiEvaluation->confrim_data;
            $multiEvaluation->cur_last_maintenance = $request->cur_last_maintenance ??   $multiEvaluation->cur_last_maintenance;
            $multiEvaluation->maintenance_price = $request->maintenance_price ??   $multiEvaluation->maintenance_price;
            $multiEvaluation->date_data_check = $request->date_data_check ??   $multiEvaluation->date_data_check;
            $multiEvaluation->other_services_mention = $request->other_services_mention ??   $multiEvaluation->other_services_mention;
            $multiEvaluation->social_media_rate = $request->social_media_rate ??   $multiEvaluation->social_media_rate;
            $multiEvaluation->mention_msg = $request->mention_msg ??   $multiEvaluation->mention_msg;
            $multiEvaluation->outro = $request->outro ??   $multiEvaluation->outro;
            $multiEvaluation->save();
        }

        if ($request->form_type === 'CoordinationEvaluation') {
            $request->validate([
                // "department_id" => "required|string",
                // "duration" => "required|string",
                // "call_from" => "required|string",
                // "call_to" => "required|string",
                // "uid" => "required|string|unique:calls,uid",
                // "call_date" => "nullable",
                // "status" => "nullable",
                // "extension_id" => "required|string",
                // "is_violation_evaluator" => "required",
                // "evaluator_note" => "nullable|string",

                "intro" => "nullable",
                "record_mention" => "nullable",
                "confrim_data" => "nullable",
                "date_data_check" => "nullable",
                "confrim_order_data_price" => "nullable",
                "installation_site_check" => "nullable",
                "other_services_check" => "nullable",
                "outro" => "nullable",
                "evaluator_id" => "nullable",
            ]);


            // $call->department_id = $request->department_id;
            // $call->duration = $request->duration;
            // $call->call_from = $request->call_from;
            // $call->call_to = $request->call_to;
            // $call->uid = $request->uid;
            // $call->call_date = $request->call_date;
            // $call->status = $request->status;
            // $call->save();


            // $evaluation->call_id = $call->id;
            // $evaluation->department_id = $request->department_id;
            // $evaluation->evaluator_id = $request->evaluator_id;
            // $evaluation->extension_id = $request->extension_id;
            // $evaluation->is_violation_evaluator = $request->is_violation_evaluator;
            // $evaluation->evaluator_note = $request->evaluator_note;
            // $evaluation->save();

            // $coordinationEvaluation = new CoordinationEvaluation();

            $coordinationEvaluation = CoordinationEvaluation::where('evaluation_id', $evaluation->id)->first();



            $coordinationEvaluation->intro = $request->intro ?? $coordinationEvaluation->intro;
            $coordinationEvaluation->record_mention = $request->record_mention ?? $coordinationEvaluation->record_mention;
            $coordinationEvaluation->confrim_data = $request->confrim_data ?? $coordinationEvaluation->confrim_data;
            $coordinationEvaluation->confrim_order_data_price = $request->confrim_order_data_price ?? $coordinationEvaluation->confrim_order_data_price;
            $coordinationEvaluation->installation_site_check = $request->installation_site_check ?? $coordinationEvaluation->installation_site_check;
            $coordinationEvaluation->other_services_check = $request->other_services_check ?? $coordinationEvaluation->other_services_check;
            $coordinationEvaluation->date_data_check = $request->date_data_check ?? $coordinationEvaluation->date_data_check;
            $coordinationEvaluation->outro = $request->outro ?? $coordinationEvaluation->outro;
            $coordinationEvaluation->save();
        }


        $evaluation = Evaluation::where('call_id', $call->id)->with(['extension', 'multiEvaluations', 'salesEvaluations', 'coordinationEvaluations', 'qualityEvaluations', 'call' => function ($call) {
            $call->with('department');
        }])->first();
        $evaluation->evaluator_id = User::select('email')->where('id', $evaluation->evaluator_id)->first();
        $evaluation->evaluator_id = $evaluation->evaluator_id->email;

        if ($evaluation->supervisor_id != null) {
            $evaluation->supervisor_id = User::select('email')->where('id', $evaluation->supervisor_id)->first();
            $evaluation->supervisor_id =  $evaluation->supervisor_id->email;
        }
        if ($evaluation->auditor_id != null) {
            $evaluation->auditor_id = User::select('email')->where('id', $evaluation->auditor_id)->first();
            $evaluation->auditor_id =  $evaluation->auditor_id->email;
        }
        return response(['data' => $evaluation, 'status' => 200]);
    }

    public function SupervisorStoreData(Request $request, $id)
    {
        $request->validate([
            "supervisor_id" => "required|string",
            "is_violation_supervisor" => "required",
            "supervisor_note" => "nullable|string",
        ]);

        $evaluation = Evaluation::findOrFail($id);
        $evaluation->supervisor_id = $request->supervisor_id;
        $evaluation->is_violation_supervisor = $request->is_violation_supervisor;
        $evaluation->supervisor_note = $request->supervisor_note;
        $evaluation->update();
        return response(['data' => $evaluation, 'status' => 200]);
    }

    public function violations_by_Supervisor()
    {
        $evaluations = Evaluation::where([['is_violation_auditor', '=', null], ['is_violation_supervisor', '!=', null]])->with(['extension', 'call' => function ($call) {
            $call->with('department');
        }])->get();
        return response(['data' => $evaluations, 'status' => 200]);
    }



    public function AuditorStoreData(Request $request, $id)
    {
        $request->validate([
            "auditor_id" => "required|string",
            "is_violation_auditor" => "required",
            "auditor_note" => "nullable|string",
        ]);

        $evaluation = Evaluation::findOrFail($id);
        $evaluation->auditor_id = $request->auditor_id;
        $evaluation->is_violation_auditor = $request->is_violation_auditor;
        $evaluation->auditor_note = $request->auditor_note;
        $evaluation->update();
        return response(['data' => $evaluation, 'status' => 200]);
    }

    public function evaluationsFilter(Request $request)
    {
        $request->validate([
            'department_id' => 'nullable|integer|exists:departments,id',
            'extension_id' => 'nullable|integer|exists:extensions,id',
            'evaluator_id' => 'nullable|integer',
            'supervisor_id' => 'nullable|integer',
            'auditor_id' => 'nullable|integer',
            'is_violation_evaluator' => 'nullable|boolean',
            'is_violation_supervisor' => 'nullable|in:confirmed,not_confirmed,warning',
            'is_violation_auditor' => 'nullable|in:confirmed,not_confirmed,warning',
            'from_create' => 'nullable|date|before_or_equal:to_create',
            'to_create' => 'nullable|date|after_or_equal:from_create',
            'per_page' => 'nullable|integer|min:1',
            'page' => 'nullable|integer|min:1',
        ]);

        $perPage = $request->get('per_page', 10);
        $page = $request->get('page', 1);

        $query = Evaluation::query();

        if ($request->has('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        if ($request->has('extension_id')) {
            $query->where('extension_id', $request->extension_id);
        }

        if ($request->has('evaluator_id')) {
            $query->where('evaluator_id', $request->evaluator_id);
        }

        if ($request->has('supervisor_id')) {
            $query->where('supervisor_id', $request->supervisor_id);
        }

        if ($request->has('auditor_id')) {
            $query->where('auditor_id', $request->auditor_id);
        }

        if ($request->has('is_violation_evaluator')) {
            $query->where('is_violation_evaluator', $request->is_violation_evaluator);
        }

        if ($request->has('is_violation_supervisor')) {
            $query->where('is_violation_supervisor', $request->is_violation_supervisor);
        }

        if ($request->has('is_violation_auditor')) {
            $query->where('is_violation_auditor', $request->is_violation_auditor);
        }

        if ($request->has('from_create') && $request->has('to_create')) {
            if ($request->from_create == $request->to_create) {
                $query->whereDate('created_at', $request->to_create);
            } else {
                $query->whereBetween('created_at', [
                    Carbon::parse($request->from_create)->startOfDay(),
                    Carbon::parse($request->to_create)->endOfDay()
                ]);
            }
        }

        // Paginated query
        $evaluations = $query->with(['extension', 'call', 'department'])
            ->paginate($perPage, ['*'], 'page', $page);

        return response([
            'data' => $evaluations->items(),
            'pagination' => [
                'current_page' => $evaluations->currentPage(),
                'total_pages' => $evaluations->lastPage(),
                'per_page' => $evaluations->perPage(),
                'total_items' => $evaluations->total(),
            ],
            'status' => 200,
        ]);
    }
}
