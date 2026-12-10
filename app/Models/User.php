<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    public const ROLE_EVALUATOR = 'Evaluator';

    /**
     * Allowed roles: must match the enum on users.role in
     * 2014_10_12_000000_create_users_table.php.
     */
    public const ROLES = [
        'System Admin',
        'Evaluator',
        'Quality Dept. Manager',
        'Employee Supervisor',
        'Quality Auditor',
    ];

    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';

    /**
     * Allowed statuses: must match the enum on users.status in
     * 2026_12_10_000000_add_status_to_users_table.php.
     */
    public const STATUSES = [
        self::STATUS_ACTIVE,
        self::STATUS_INACTIVE,
    ];

    protected $attributes = [
        'status' => self::STATUS_ACTIVE,
    ];

    protected $fillable = [
        'name',
        'email',
        'role',
        'status',
        'employee_number',
        'department_id',
    ];

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function departments()
    {
        return $this->belongsToMany(Department::class , 'department_user');
    }

    public function scopeEvaluators($query)
    {
        return $query->where('role', self::ROLE_EVALUATOR);
    }
}
