<?php

use Illuminate\Support\Facades\DB;

test('organizer workflow', function () {
    $this->get('/login')->assertOk();
    $this->get('/events')->assertRedirect('/login');
    $this->post('/login', ['email' => 'demo1@worldskills.org', 'password' => 'demopass1'])->assertRedirect('/events');
    $this->get('/events')->assertOk()->assertSee('Organizerdemo1');
    foreach (['1', '1/report', 'create', '1/edit', '1/room/create', '1/channel/create', '1/ticket/create', '1/session/create'] as $path) {
        $this->get('/events/'.$path)->assertOk();
    }
    $event = ['name' => 'Forum', 'date' => '2030-01-01', 'slug' => 'forum'];
    $this->post('/events/create', $event)->assertSessionHasNoErrors();
    $id = DB::table('events')->where('slug', 'forum')->value('id');
    $this->post('/events/create', $event)->assertSessionHasErrors(['slug' => 'Slug is already used']);
    $this->post("/events/$id/edit", $event)->assertSessionHasNoErrors();
    $this->post("/events/$id/channel/create", ['name' => 'Web'])->assertSessionHasNoErrors();
    $channel = DB::table('channels')->where('event_id', $id)->value('id');
    $this->post("/events/$id/room/create", ['channel_id' => $channel, 'name' => 'ABC', 'capacity' => 10])->assertSessionHasNoErrors();
    $room = DB::table('rooms')->where('channel_id', $channel)->value('id');
    $session = ['title' => 'CSS', 'speaker' => 'John', 'description' => 'Layout', 'type' => 'talk', 'start' => '2030-01-01T09:00', 'end' => '2030-01-01T10:00', 'room_id' => $room];
    $this->post("/events/$id/session/create", $session)->assertSessionHasNoErrors();
    $this->post("/events/$id/session/create", $session)->assertSessionHasErrors('room_id');
    $this->post("/events/$id/ticket/create", ['name' => 'VIP', 'cost' => '20.50', 'validity' => 'amount', 'amount' => 1])->assertSessionHasNoErrors();
    $this->post('/logout')->assertRedirect('/login');
    $this->post('/login', ['email' => 'demo2@worldskills.org', 'password' => 'demopass2'])->assertRedirect('/events');
    $this->get("/events/$id")->assertNotFound();
    $this->post("/events/$id/edit", $event)->assertNotFound();
});
test('attendee workflow', function () {
    $api = '/api/v1';
    $this->getJson("$api/events")->assertOk();
    $path = "$api/organizers/demo1/events/wsc-2019";
    $this->getJson($path)->assertOk()->assertJsonPath('tickets.2.description', '50 tickets available');
    $token = $this->postJson("$api/login", ['lastname' => 'Yakovich', 'registration_code' => '35DGZX'])->assertOk()->json('token');
    $this->getJson("$api/registrations?token=$token")->assertOk();
    $id = DB::table('events')->insertGetId(['organizer_id' => 1, 'name' => 'Forum', 'slug' => 'forum', 'date' => '2030-01-01']);
    $ticket = DB::table('event_tickets')->insertGetId(['event_id' => $id, 'name' => 'VIP', 'cost' => 10, 'special_validity' => '{"type":"amount","amount":1}']);
    $url = "$api/organizers/demo1/events/forum";
    $this->postJson("$url/registration?token=$token", ['ticket_id' => $ticket])->assertOk();
    $this->postJson("$url/registration?token=$token", ['ticket_id' => $ticket])->assertUnauthorized();
    $this->getJson($url)->assertJsonPath('tickets.0.available', false);
    DB::table('events')->where('id', $id)->update(['date' => '2020-01-01']);
    $this->postJson("$url/rating?token=$token", ['rating' => 6])->assertUnprocessable();
    $this->postJson("$url/rating?token=$token", ['rating' => 5, 'comment' => 'Great'])->assertOk();
    $this->assertDatabaseHas('event_ratings', ['event_id' => $id, 'rating' => 5]);
    $this->postJson("$api/logout?token=$token")->assertOk();
    $this->getJson("$api/registrations?token=$token")->assertUnauthorized();
});
