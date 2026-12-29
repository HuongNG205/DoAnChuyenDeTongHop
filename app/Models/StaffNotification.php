<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Thông báo dành riêng cho staff/admin (customer vẫn dùng bảng activities). */
class StaffNotification extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'ticket_id', 'type', 'message', 'is_read'];

    protected function casts(): array
    {
        return ['is_read' => 'boolean'];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class)->withTrashed();
    }
}
