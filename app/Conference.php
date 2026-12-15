<?php

namespace App;

use Illuminate\Support\Facades\DB;

class Conference
{
    public static function items(int $event, string $kind)
    {
        $channels = DB::table('channels')->where('event_id', $event);
        $rooms = DB::table('rooms')->whereIn('channel_id', $channels->select('id'));

        return match ($kind) {
            'channel' => $channels->select('*'),
            'room' => $rooms,
            'ticket' => DB::table('event_tickets')->where('event_id', $event),
            'session' => DB::table('sessions')->whereIn('room_id', $rooms->select('id'))->orderBy('start'),
        };
    }

    public static function sales(int $event)
    {
        return DB::table('registrations')->whereIn('ticket_id', self::items($event, 'ticket')->select('id'));
    }

    public static function ticket($ticket)
    {
        $rule = json_decode($ticket->special_validity);
        $ticket->description = null;
        $ticket->available = true;
        if (($rule->type ?? null) === 'date') {
            $ticket->description = 'Available until '.date('F j, Y', strtotime($rule->date));
            $ticket->available = $rule->date >= today()->toDateString();
        } elseif (($rule->type ?? null) === 'amount') {
            $ticket->description = $rule->amount.' tickets available';
            $ticket->available = DB::table('registrations')->where('ticket_id', $ticket->id)->count() < $rule->amount;
        }
        unset($ticket->event_id,$ticket->special_validity);

        return $ticket;
    }
}
