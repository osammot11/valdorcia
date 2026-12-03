<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Cambio verso un percorso con la quota più alta: si applica al biglietto quando la differenza è pagata. */
class RouteChange extends Model
{
    protected $guarded = [];

    protected $casts = [
        'amount' => 'float',
        'paid_at' => 'datetime',
    ];

    public function ticket()
    {
        return $this->belongsTo(Ticket::class);
    }
}
