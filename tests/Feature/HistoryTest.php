<?php

use App\Models\Recognition;
use App\Models\RecognitionSession;

it('requires authentication for history', function () {
    $this->get('/history')->assertRedirect('/login');
});

it('shows only the current user sessions', function () {
    $mine = viewer();
    $other = viewer();

    $mySession = RecognitionSession::create(['user_id' => $mine->id, 'device' => 'desktop', 'started_at' => now()]);
    RecognitionSession::create(['user_id' => $other->id, 'device' => 'mobile', 'started_at' => now()]);

    $this->actingAs($mine)->get('/history')
        ->assertOk()
        ->assertSee('Desktop')
        ->assertDontSee('Mobile');
});

it('prevents viewing another user session', function () {
    $owner = viewer();
    $session = RecognitionSession::create(['user_id' => $owner->id, 'device' => 'desktop', 'started_at' => now()]);

    $this->actingAs(viewer())->get('/history/'.$session->id)->assertForbidden();
});

it('lists the recognitions inside a session', function () {
    $user = viewer();
    $gloss = makeGloss(['label_bm' => 'Abang']);
    $model = makeModel();
    $session = RecognitionSession::create(['user_id' => $user->id, 'device' => 'desktop', 'started_at' => now()]);
    Recognition::create([
        'session_id' => $session->id,
        'gloss_id' => $gloss->id,
        'confidence' => 0.95,
        'latency_ms' => 12,
        'model_version_id' => $model->id,
    ]);

    $this->actingAs($user)->get('/history/'.$session->id)
        ->assertOk()
        ->assertSee('Abang')
        ->assertSee('95.0%');
});
