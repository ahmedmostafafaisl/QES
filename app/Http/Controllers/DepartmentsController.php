<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Extension;
use Illuminate\Http\Request;

class DepartmentsController extends Controller
{
    public function index()
    {
        $items = Department::all();
        return response(['data' => $items, 'status' => 200]);
    }

    public function store(Request $request)
    {
        $request->validate([
            "name" => "required|unique:departments,name",
            "form_type" => "required|string",
        ],
        [
            'name.required'=> 'يجب إدخال إسم القسم', // custom message
            'name.unique'=> 'لا يمكن تكرار إسم القسم', // custom message
        ]);

        $department = new Department();
        $department->name = $request->name;
        $department->form_type = $request->form_type;
        $department->save();
        return response(['data' => $department, 'status' => 200]);
    }

    public function show($id)
    {
        try {
            $department = Department::findOrFail($id);
            return response(['data' => $department, 'status' => 200]);

        } catch (\Throwable $th) {
            return response(['message' => 'Item Not Found!', 'status' => 404]);
        }
    }


    public function update(Request $request, $id)
    {
        try {
            $request->validate([
                "name" => "required",
                "form_type" => "required",
            ],
            [
                'name.required'=> 'يجب إدخال إسم القسم', // custom message
            ]);

            $department = Department::findOrFail($id);
            $department->name = $request->name;
            $department->form_type = $request->form_type;
            $department->update();

            return response(['data' => $department, 'status' => 200]);

        } catch (\Throwable $th) {
            return response(['message' => 'Item Not Found!', 'status' => 404]);
        }
    }

    public function destroy($id)
    {
        try {

            $department = Department::findOrFail($id);
            $department->delete();

            $extensions = Extension::where('department_id', $id)->get();

            if(count($extensions) > 0) {
                foreach ($extensions as $extension) {
                    $extension = Extension::findOrFail($extension->id);
                    $extension->delete();
                }
            }

            return response(['data' => $department, 'status' => 200]);

        } catch (\Throwable $th) {
            return response(['message' => 'Item Not Found!', 'status' => 404]);
        }
    }
}
