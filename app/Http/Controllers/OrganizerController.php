<?php

namespace App\Http\Controllers;

use App\Conference;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrganizerController extends Controller
{
    public function login(Request $request)
    {
        if (session('organizer')) {
            return redirect('/events');
        }
        if ($request->isMethod('get')) {
            return view('login');
        }
        $user = DB::table('organizers')->where('email', $request->string('email')->toString())->first();
        if (! $user || ! Hash::check($request->string('password')->toString(), $user->password_hash)) {
            return back()->withInput($request->only('email'))->withErrors(['email' => 'Email or password not correct']);
        }
        $request->session()->regenerate();
        session(['organizer' => $user->id, 'name' => $user->name]);

        return redirect('/events');
    }

    public function logout(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }

    private function owned()
    {
        if (! session('organizer')) {
            abort(redirect('/login'));
        }

        return DB::table('events')->where('organizer_id', session('organizer'));
    }

    private function event($id)
    {
        return $this->owned()->find($id) ?? abort(404);
    }

    public function index()
    {
        $events = $this->owned()->orderBy('date')->get();
        foreach ($events as $e) {
            $e->count = Conference::sales($e->id)->count();
        }

        return response()->view('events', compact('events'))->header('Cache-Control', 'no-store, private');
    }

    public function detail($event)
    {
        $e = $this->event($event);
        $groups = [];
        foreach (['ticket', 'channel', 'room', 'session'] as $kind) {
            $groups[$kind] = Conference::items($event, $kind)->get()->keyBy('id');
        }
        foreach ($groups['ticket'] as $ticket) {
            Conference::ticket($ticket);
        }

        return response()->view('detail', compact('groups', 'e'))->header('Cache-Control', 'no-store, private');
    }

    public function report($event)
    {
        $e = $this->event($event);
        $sessions = Conference::items($event, 'session')->get();
        $rooms = Conference::items($event, 'room')->get()->keyBy('id');
        $total = Conference::sales($event)->count();
        $max = 1;
        foreach ($sessions as $s) {
            $s->room = $rooms[$s->room_id];
            $s->count = $s->type === 'talk' ? $total : DB::table('session_registrations')->where('session_id', $s->id)->count();
            $max = max($max, $s->count, $s->room->capacity);
        }

        return response()->view('report', compact('e', 'sessions', 'max'))->header('Cache-Control', 'no-store, private');
    }

    public function form(Request $request, $event = null, $kind = 'event', $item = 'create')
    {
        $owned = $this->owned();
        $e = $event ? $this->event($event) : null;
        $record = $kind === 'event' ? $e : ($item === 'create' ? null : (Conference::items($event, $kind)->find($item) ?? abort(404)));
        $channels = $event ? Conference::items($event, 'channel')->pluck('name', 'id') : collect();
        $rooms = $event ? Conference::items($event, 'room')->pluck('name', 'id') : collect();
        if ($request->isMethod('get')) {
            return response()->view('form', compact('kind', 'record', 'e', 'channels', 'rooms'))->header('Cache-Control', 'no-store, private');
        }
        $name = 'required|string|max:45';
        $money = 'numeric|decimal:0,2|between:0,9999999.99';
        $slug = "Slug must not be empty and only contain a-z, 0-9 and '-'";
        $rules = match ($kind) {
            'event' => ['name' => $name, 'slug' => ['required', 'string', 'max:45', 'regex:/^[a-z0-9-]+$/', Rule::unique('events')->where('organizer_id', session('organizer'))->ignore($event)], 'date' => 'required|date_format:Y-m-d'],
            'channel' => ['name' => $name],
            'room' => ['name' => $name, 'channel_id' => ['required', 'integer', Rule::in($channels->keys())], 'capacity' => 'required|integer|min:1'],
            'ticket' => ['name' => $name, 'cost' => "required|$money", 'validity' => 'required|in:none,date,amount', 'amount' => 'exclude_unless:validity,amount|required|integer|min:1', 'date' => 'exclude_unless:validity,date|required|date_format:Y-m-d'],
            'session' => ['title' => 'required|string|max:255', 'speaker' => $name, 'description' => 'required|string', 'type' => 'required|in:talk,workshop', 'cost' => "nullable|$money", 'room_id' => ['required', 'integer', Rule::in($rooms->keys())], 'start' => 'required|date', 'end' => 'required|date|after:start'],
        };
        $data = $request->validate($rules, ['slug.required' => $slug, 'slug.regex' => $slug, 'slug.unique' => 'Slug is already used']);
        if ($kind === 'event') {
            $data['organizer_id'] = session('organizer');
        }
        if (in_array($kind, ['channel', 'ticket'])) {
            $data['event_id'] = $event;
        }
        if ($kind === 'ticket') {
            $type = $data['validity'];
            $data['special_validity'] = $type === 'none' ? null : json_encode(['type' => $type, $type => $type === 'amount' ? (int) $data[$type] : $data[$type]]);
            unset($data['date'],$data['amount'],$data['validity']);
        }
        if ($kind === 'session') {
            foreach (['start', 'end'] as $key) {
                $data[$key] = $request->date($key)->toDateTimeString();
            }
            if ($data['type'] === 'talk') {
                $data['cost'] = null;
            }
        }
        $id = DB::transaction(function () use ($kind, $record, $data) {
            if ($kind === 'session' && DB::table('sessions')->where('room_id', $data['room_id'])->where('id', '!=', $record->id ?? 0)->where('start', '<', $data['end'])->where('end', '>', $data['start'])->exists()) {
                throw ValidationException::withMessages(['room_id' => 'Room already booked during this time']);
            }
            $table = DB::table($kind === 'ticket' ? 'event_tickets' : $kind.'s');
            if (! $record) {
                return $table->insertGetId($data);
            }
            $table->where('id', $record->id)->update($data);

            return $record->id;
        });

        return redirect('/events/'.($event ?? $id))->with('success', ucfirst($kind).' successfully '.($record ? 'updated' : 'created'));
    }
}
