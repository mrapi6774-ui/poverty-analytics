<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AdminActivityLog extends Model
{
    protected $table = 'admin_activity_logs';

    protected $fillable = [
        'user_id',
        'user_name',
        'action',
        'module',
        'description',
        'ip_address',
    ];

    public static function record(string $action, string $module, string $description): void
    {
        $user = Auth::user();

        self::create([
            'user_id'     => $user?->id,
            'user_name'   => $user?->name ?? 'System/Admin',
            'action'      => $action,
            'module'      => $module,
            'description' => $description,
            'ip_address'  => request()?->ip(),
        ]);
    }
}