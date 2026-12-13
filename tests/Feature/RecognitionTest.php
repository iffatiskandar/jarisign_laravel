<?php

use App\Models\User;

it('shows the recognition page to guests', function () {
    makeGloss();
    makeModel(['is_production' => true]);

    $this->get('/')
        ->assertOk()
        ->assertSee('Sign to text')
        ->assertSee('Start camera');
});

it('switches the interface language for the session', function () {
    makeGloss();
    makeModel(['is_production' => true]);

    $this->post('/locale', ['locale' => 'ms'])->assertRedirect();

    $this->get('/')
        ->assertOk()
        ->assertSee('Isyarat ke teks')
        ->assertSee('Mulakan kamera');
});

it('rejects an unsupported locale', function () {
    $this->post('/locale', ['locale' => 'fr'])->assertSessionHasErrors('locale');
});

it('returns 503 when no production model is registered', function () {
    $this->get('/')->assertStatus(503);
});

it('embeds the input contract and calibrated threshold in the page config', function () {
    makeGloss();
    makeModel(['is_production' => true, 'metrics_json' => ['calibration' => ['threshold' => 0.35912996530532837]]]);

    $this->get('/')
        ->assertOk()
        ->assertSee('"inputShape":[1,60,167]', false)
        ->assertSee('"threshold":0.35912996530532837', false);
});

it('hides the debug panel unless the feature flag and admin role are both present', function () {
    makeGloss();
    makeModel(['is_production' => true]);

    config(['features.debug_panel' => true]);

    $this->get('/')->assertSee('"debug":false', false);
    $this->actingAs(viewer())->get('/')->assertSee('"debug":false', false);
    $this->actingAs(admin())->get('/')->assertSee('"debug":true', false);

    config(['features.debug_panel' => false]);

    $this->actingAs(admin())->get('/')->assertSee('"debug":false', false);
});

it('logs a recognition and reuses the session on later calls', function () {
    $model = makeModel();
    $gloss = makeGloss();

    $first = $this->postJson('/recognitions', [
        'gloss_id' => $gloss->id,
        'confidence' => 0.99,
        'latency_ms' => 12.5,
        'model_version_id' => $model->id,
    ])->assertCreated()->json();

    $second = $this->postJson('/recognitions', [
        'session_id' => $first['session_id'],
        'gloss_id' => $gloss->id,
        'confidence' => 0.88,
        'latency_ms' => 9.0,
        'model_version_id' => $model->id,
    ])->assertCreated()->json();

    expect($second['session_id'])->toBe($first['session_id']);
    $this->assertDatabaseCount('recognition_sessions', 1);
    $this->assertDatabaseCount('recognitions', 2);
});

it('stores a rejected attempt with a null gloss', function () {
    $model = makeModel();

    $this->postJson('/recognitions', [
        'gloss_id' => null,
        'confidence' => 0.2,
        'latency_ms' => 8,
        'model_version_id' => $model->id,
    ])->assertCreated();

    expect(App\Models\Recognition::first()->gloss_id)->toBeNull();
});

it('rejects an inactive gloss', function () {
    $model = makeModel();
    $gloss = makeGloss(['is_active' => false]);

    $this->postJson('/recognitions', [
        'gloss_id' => $gloss->id,
        'confidence' => 0.99,
        'model_version_id' => $model->id,
    ])->assertStatus(422);
});

it('validates the model version', function () {
    $this->postJson('/recognitions', [
        'model_version_id' => 999,
    ])->assertStatus(422);
});

it('refuses to append to another user session', function () {
    $model = makeModel();
    $owner = viewer();
    $session = App\Models\RecognitionSession::create([
        'user_id' => $owner->id,
        'device' => 'desktop',
        'started_at' => now(),
    ]);

    $this->postJson('/recognitions', [
        'session_id' => $session->id,
        'model_version_id' => $model->id,
    ])->assertStatus(403);
});
