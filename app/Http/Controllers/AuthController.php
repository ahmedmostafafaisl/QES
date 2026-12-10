<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function index()
    {
        $items = User::with('departments')->get()
            ->map(fn (User $user) => $this->userData($user));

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

    /**
     * The allowed roles and statuses, for the add/edit user form dropdowns.
     */
    public function roles()
    {
        return response(['data' => [
            'roles' => User::ROLES,
            'statuses' => User::STATUSES,
        ], 'status' => 200]);
    }

    public function store(Request $request)
    {
        $this->normalizeDepartmentIds($request);

        $request->validate(array_merge([
            "name" => "nullable|string|max:255",
            "email" => "required|email|unique:users,email",
            "role" => ["required", "string", Rule::in(User::ROLES)],
            "status" => ["nullable", "string", Rule::in(User::STATUSES)],
            "employee_number" => "required|string",
        ], $this->departmentRules()),
        array_merge([
            'email.required'=> 'يجب إدخال البريد الإلكترونى', // custom message
            'email.unique'=> 'لا يمكن تكرار البريد الإلكترونى', // custom message
        ], $this->roleStatusMessages(), $this->departmentMessages()));

        $user = new User();
        $user->name = $request->name;
        $user->email = $request->email;
        $user->role = $request->role;
        $user->status = $request->input('status') ?: User::STATUS_ACTIVE;
        $user->employee_number = $request->employee_number;
        $user->save();

        $user->departments()->sync($request->input('department_id', []));

        return response(['data' => $this->userData($user), 'status' => 200]);
    }

    public function single($id)
    {
        $user = User::where('id', $id)->with('departments')->first();

        if (!$user) {
            return response(['message' => 'Item Not Found!', 'status' => 404]);
        }

        return response(['data' => $this->userData($user), 'status' => 200]);
    }

    public function show($email)
    {
        $user = User::where('email', $email)->with('departments')->first();

        if (!$user) {
            return response(['message' => 'Item Not Found!', 'status' => 404]);
        }

        return response(['data' => $this->userData($user), 'status' => 200]);
    }


    public function update(Request $request, $id)
    {
        $this->normalizeDepartmentIds($request);

        $request->validate(array_merge([
            "name" => "nullable|string|max:255",
            "email" => ["required", "email", Rule::unique('users', 'email')->ignore($id)],
            "role" => ["required", "string", Rule::in(User::ROLES)],
            // Optional: leave it out to keep the current status.
            "status" => ["sometimes", "required", "string", Rule::in(User::STATUSES)],
            "employee_number" => "required|string",
        ], $this->departmentRules()), array_merge($this->roleStatusMessages(), $this->departmentMessages()));

        $user = User::findOrFail($id);
        if ($request->has('name')) {
            $user->name = $request->name;
        }
        $user->email = $request->email;
        $user->employee_number = $request->employee_number;
        $user->role = $request->role;
        if ($request->has('status')) {
            $user->status = $request->status;
        }
        $user->update();

        // Only touch departments when the request sends department_id.
        // Leaving it out keeps the current departments; sending null or [] clears them.
        if ($request->has('department_id')) {
            $user->departments()->sync($request->input('department_id', []));
        }

        return response(['data' => $this->userData($user), 'status' => 200]);
    }

    public function destroy($id)
    {
        try {
            $user = User::findOrFail($id);
            $user->departments()->detach();
            $user->delete();
            return response(['data' => $user, 'status' => 200]);

        } catch (\Throwable $th) {
            return response(['message' => 'Item Not Found!', 'status' => 404]);
        }
    }

    /**
     * Accept department_id as an array ([1, 2]), a single id (1 or "1"),
     * or a comma-separated string ("1,2") and turn it into an array of ints.
     */
    private function normalizeDepartmentIds(Request $request): void
    {
        if (!$request->has('department_id')) {
            return;
        }

        $value = $request->input('department_id');

        if ($value === null || $value === '') {
            $ids = [];
        } elseif (is_array($value)) {
            $ids = $value;
        } else {
            $ids = explode(',', (string) $value);
        }

        $ids = collect($ids)
            ->map(fn ($id) => is_string($id) ? trim($id) : $id)
            ->filter(fn ($id) => $id !== null && $id !== '')
            ->values()
            ->all();

        $request->merge(['department_id' => $ids]);
    }

    private function roleStatusMessages(): array
    {
        return [
            'role.required' => 'يجب إختيار دور الموظف',
            'role.in' => 'الدور المختار غير صحيح، يجب إختيار أحد الأدوار: ' . implode('، ', User::ROLES),
            'status.required' => 'يجب إختيار حالة الموظف',
            'status.in' => 'الحالة المختارة غير صحيحة، يجب إختيار: ' . implode('، ', User::STATUSES),
        ];
    }

    private function departmentRules(): array
    {
        return [
            "department_id" => "nullable|array",
            "department_id.*" => [
                "integer",
                Rule::exists('departments', 'id')->whereNull('deleted_at'),
            ],
        ];
    }

    private function departmentMessages(): array
    {
        return [
            'department_id.*.integer' => 'رقم القسم غير صحيح',
            'department_id.*.exists' => 'القسم المختار غير موجود',
        ];
    }

    /**
     * User as JSON, with its departments and a department_id list of ids.
     */
    private function userData(User $user): array
    {
        $user->loadMissing('departments');

        return array_merge($user->toArray(), [
            'department_id' => $user->departments->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
        ]);
    }
}
