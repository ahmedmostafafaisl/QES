<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function index()
    {
        $items = User::all();
        return response(['data' => $items, 'status' => 200]);
    }

    /**
     * List evaluators (id, name, email) so the frontend can pick which
     * ones to show in the /extensions/filter report.
     */
    public function evaluators()
    {
        $items = User::evaluators()
            ->select('id', 'name', 'email', 'employee_number')
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        return response(['data' => $items, 'status' => 200]);
    }

    public function store(Request $request)
    {
        $request->validate([
            "name" => "nullable|string|max:255",
            "email" => "required|email|unique:users,email",
            "role" => "required|string",
            "employee_number" => "required|string",
            "department_id" => "nullable",
        ],
        [
            'role.required'=> 'يجب إختيار دور الموظف', // custom message
            'email.required'=> 'يجب إدخال البريد الإلكترونى', // custom message
            'email.unique'=> 'لا يمكن تكرار البريد الإلكترونى', // custom message
        ]);

        $department = new User();
        $department->name = $request->name;
        $department->email = $request->email;
        $department->role = $request->role;
        $department->employee_number = $request->employee_number;
        // $department->department_id = $request->department_id;
        $department->save();

        $department->departments()->sync($request->department_id);

        return response(['data' => $department, 'status' => 200]);
    }

    public function single($id)
    {
        try {
            $user = User::where('id', $id)->with('departments')->first();
            return response(['data' => $user, 'status' => 200]);

        } catch (\Throwable $th) {
            return response(['message' => 'Item Not Found!', 'status' => 404]);
        }
    }

    public function show($email)
    {
        try {
            $user = User::where('email', $email)->get();
            return response(['data' => $user[0], 'status' => 200]);

        } catch (\Throwable $th) {
            return response(['message' => 'Item Not Found!', 'status' => 404]);
        }
    }


    public function update(Request $request, $id)
    {

            $request->validate([
                "name" => "nullable|string|max:255",
                "email" => "required|email",
                "role" => "required|string",
                "employee_number" => "required|string",
                "department_id" => "nullable",
            ]);

            $user = User::findOrFail($id);
            if ($request->has('name')) {
                $user->name = $request->name;
            }
            $user->email = $request->email;
            $user->employee_number = $request->employee_number;
            // $user->department_id = $request->department_id;
            $user->role = $request->role;
            $user->update();

            $user->departments()->sync($request->department_id);

            return response(['data' => $user, 'status' => 200]);


    }

    public function destroy($id)
    {
        try {
            $user = User::findOrFail($id);
            $user->delete();
            $user->departments()->detach();
            return response(['data' => $user, 'status' => 200]);

        } catch (\Throwable $th) {
            return response(['message' => 'Item Not Found!', 'status' => 404]);
        }
    }
}
