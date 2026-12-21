<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $table = 'audit_log';
    protected $primaryKey = 'Log_ID';
    public $timestamps = false;

    protected $fillable = [
        'User_ID',
        'Username',
        'Module',
        'Action',
        'Description',
        'Status',
        'Affected_Record',
        'Timestamp'
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'User_ID', 'User_ID');
    }

    public function getModuleAttribute($value): ?string
    {
        if ($value) {
            return $value;
        }

        return str_starts_with((string) $this->Affected_Record, '[Invoice]') ? 'Invoice' : $value;
    }

    public function getDescriptionAttribute($value): ?string
    {
        if ($value) {
            return $value;
        }

        $affectedRecord = (string) $this->Affected_Record;

        return str_starts_with($affectedRecord, '[Invoice]')
            ? trim(substr($affectedRecord, strlen('[Invoice]')))
            : $value;
    }

    public static function log($userId, $module, $action, $description, $affectedRecord = null, $status = 'Success')
    {
        $user = User::find($userId);
        
        return self::create([
            'User_ID' => $userId,
            'Username' => $user ? $user->Username : null,
            'Module' => $module,
            'Action' => $action,
            'Description' => $description,
            'Status' => $status,
            'Affected_Record' => $affectedRecord,
            'Timestamp' => now(),
        ]);
    }
}
