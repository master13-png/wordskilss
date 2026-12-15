<?php

namespace App\Http\Controllers;

use App\Conference;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttendeeController extends Controller
{
    private function fail($message, $status = 401)
    {
        abort(response()->json(compact('message'), $status));
    }

    private function attendee($error = 'User not logged in')
    {
        $token = request()->query('token');
        if (! is_string($token) || strlen($token) !== 32) {
            $this->fail($error);
        }

        return DB::table('attendees')->where('login_token', $token)->first() ?? $this->fail($error);
    }

    public function login(Request $request)
    {
        $user = DB::table('attendees')->where('lastname', (string) $request->string('lastname'))->where('registration_code', (string) $request->string('registration_code'))->first();
        if (! $user) {
            $this->fail('Invalid login');
        }
        $user->token = md5($user->username);
        DB::table('attendees')->where('id', $user->id)->update(['login_token' => $user->token]);
        unset($user->id,$user->registration_code,$user->login_token);

        return response()->json($user);
    }

    public function logout()
    {
        DB::table('attendees')->where('id', $this->attendee('Invalid token')->id)->update(['login_token' => null]);

        return ['message' => 'Logout success'];
    }

    private function summary($event)
    {
        $event->organizer = DB::table('organizers')->find($event->organizer_id, ['id', 'name', 'slug']);
        unset($event->organizer_id);

        return $event;
    }

    public function events()
    {
        return ['events' => DB::table('events')->where('date', '>=', today()->toDateString())->orderBy('date')->get()->map(fn ($e) => $this->summary($e))];
    }

    private function lookup($organizer, $event)
    {
        $id = DB::table('organizers')->where('slug', $organizer)->value('id') ?? $this->fail('Organizer not found', 404);

        return DB::table('events')->where('organizer_id', $id)->where('slug', $event)->first(['id', 'name', 'slug', 'date']) ?? $this->fail('Event not found', 404);
    }

    public function detail($organizer, $event)
    {
        $e = $this->lookup($organizer, $event);
        $e->channels = Conference::items($e->id, 'channel')->get();
        $rooms = Conference::items($e->id, 'room')->get()->groupBy('channel_id');
        $sessions = Conference::items($e->id, 'session')->get()->groupBy('room_id');
        foreach ($e->channels as $c) {
            $c->rooms = $rooms->get($c->id, []);
            foreach ($c->rooms as $r) {
                unset($r->capacity,$r->channel_id);
                $r->sessions = $sessions->get($r->id, []);
                foreach ($r->sessions as $s) {
                    unset($s->room_id);
                }
            }
        }
        $e->tickets = Conference::items($e->id, 'ticket')->get()->map([Conference::class, 'ticket']);

        return response()->json($e);
    }

    public function register(Request $request, $organizer, $event)
    {
        return DB::transaction(function () use ($request, $organizer, $event) {
            $user = $this->attendee();
            $id = $this->lookup($organizer, $event)->id;
            if (Conference::sales($id)->where('attendee_id', $user->id)->exists()) {
                $this->fail('User already registered');
            }
            if (! filter_var($request->input('ticket_id'), FILTER_VALIDATE_INT)) {
                $this->fail('Ticket is no longer available');
            }
            $ticket = Conference::items($id, 'ticket')->find($request->integer('ticket_id'));
            if (! $ticket || ! Conference::ticket($ticket)->available) {
                $this->fail('Ticket is no longer available');
            }
            $ids = $request->validate(['session_ids' => 'sometimes|array', 'session_ids.*' => 'integer|distinct'])['session_ids'] ?? [];
            if (Conference::items($id, 'session')->whereIn('id', $ids)->count() !== count($ids)) {
                $this->fail('Invalid session', 422);
            }
            $reg = DB::table('registrations')->insertGetId(['ticket_id' => $ticket->id, 'attendee_id' => $user->id, 'registration_time' => now()]);
            foreach ($ids as $sid) {
                DB::table('session_registrations')->insert(['registration_id' => $reg, 'session_id' => $sid]);
            }

            return ['message' => 'Registration successful'];
        });
    }

    public function registrations()
    {
        $records = DB::table('registrations')->join('event_tickets', 'ticket_id', '=', 'event_tickets.id')->where('attendee_id', $this->attendee()->id)->orderBy('registrations.id')->get(['registrations.id', 'event_id']);

        return ['registrations' => $records->map(fn ($r) => [
            'event' => $this->summary(DB::table('events')->find($r->event_id)),
            'session_ids' => DB::table('session_registrations')->where('registration_id', $r->id)->orderBy('id')->pluck('session_id')])];
    }

    public function rate(Request $request, $organizer, $event, $session = null)
    {
        $user = $this->attendee();
        $e = $this->lookup($organizer, $event);
        $reg = Conference::sales($e->id)->where('attendee_id', $user->id)->value('id');
        if (! $reg || $e->date > today()->toDateString()) {
            $this->fail('Attendance required', 403);
        }
        $kind = $session === null ? 'event' : 'session';
        if ($session !== null) {
            $s = Conference::items($e->id, 'session')->find($session);
            if (! $s || $s->end > now()->toDateTimeString() || ($s->type === 'workshop' && ! DB::table('session_registrations')->where('registration_id', $reg)->where('session_id', $session)->exists())) {
                $this->fail('Attendance required', 403);
            }
        }
        $data = $request->validate(['rating' => 'required|integer|between:1,5'] + ($session === null ? ['comment' => 'nullable|string|max:5000'] : []));
        DB::table($kind.'_ratings')->updateOrInsert(['attendee_id' => $user->id, $kind.'_id' => $session ?? $e->id], $data + ['rated_at' => now()]);

        return ['message' => 'Rating saved'];
    }
}
