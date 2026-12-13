<?php

use App\Models\Gloss;
use App\Models\ModelVersion;
use App\Models\Recognition;
use App\Models\RecognitionSession;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('creates, updates, toggles, bulk deactivates and soft deletes glosses', function () {
    $admin = admin();

    $this->actingAs($admin)->post('/admin/glosses', [
        'model_index' => 500,
        'label_bm' => 'Ujian',
        'label_en' => 'Test',
        'category' => 'general',
        'is_active' => 1,
    ])->assertRedirect(route('admin.glosses.index'));

    $gloss = Gloss::where('model_index', 500)->firstOrFail();

    $this->actingAs($admin)->put('/admin/glosses/'.$gloss->id, [
        'model_index' => 500,
        'label_bm' => 'Ujian Dikemas',
        'label_en' => 'Updated test',
        'category' => 'general',
        'is_active' => 1,
    ])->assertRedirect(route('admin.glosses.index'));

    expect($gloss->fresh()->label_bm)->toBe('Ujian Dikemas');

    $this->actingAs($admin)->post('/admin/glosses/'.$gloss->id.'/toggle')->assertRedirect();
    expect($gloss->fresh()->is_active)->toBeFalse();

    $another = makeGloss();
    $this->actingAs($admin)->post('/admin/glosses/bulk-deactivate', [
        'ids' => [$another->id],
    ])->assertRedirect();
    expect($another->fresh()->is_active)->toBeFalse();

    $this->actingAs($admin)->delete('/admin/glosses/'.$gloss->id)->assertRedirect();
    expect($gloss->fresh()->is_active)->toBeFalse();
    $this->assertDatabaseHas('glosses', ['id' => $gloss->id]);
});

it('searches glosses case-insensitively', function () {
    makeGloss(['label_bm' => 'Abang', 'label_en' => 'Older brother']);
    makeGloss(['label_bm' => 'Kucing', 'label_en' => 'Cat']);

    $this->actingAs(admin())->get('/admin/glosses?q=abang')
        ->assertOk()
        ->assertSee('Abang')
        ->assertDontSee('Kucing');
});

it('renders pagination controls without literal blade text', function () {
    foreach (range(1, 30) as $i) {
        makeGloss();
    }

    $this->actingAs(admin())->get('/admin/glosses')
        ->assertOk()
        ->assertSee('aria-label="Go to page 2"', false)
        ->assertDontSee('$element }}')
        ->assertDontSee('$page }}');
});

it('registers a model file and swaps production in a transaction', function () {
    Storage::fake('public');
    $admin = admin();
    $first = makeModel(['is_production' => true]);

    $this->actingAs($admin)->post('/admin/models', [
        'label' => 'Uploaded model',
        'arch' => 'gru',
        'file' => UploadedFile::fake()->create('model.onnx', 64, 'application/octet-stream'),
    ])->assertRedirect();

    $uploaded = ModelVersion::where('label', 'Uploaded model')->firstOrFail();
    expect($uploaded->path)->toStartWith('/storage/models/gru-');
    expect($uploaded->is_production)->toBeFalse();
    Storage::disk('public')->assertExists(str_replace('/storage/', '', $uploaded->path));

    $this->actingAs($admin)->post('/admin/models/'.$uploaded->id.'/production')->assertRedirect();

    expect($uploaded->fresh()->is_production)->toBeTrue();
    expect($first->fresh()->is_production)->toBeFalse();
    expect(ModelVersion::where('is_production', true)->count())->toBe(1);
});

it('shows the int8 size from either metrics key shape', function () {
    makeModel(['metrics_json' => ['onnx' => ['int8' => ['mb' => 1.075438]]]]);

    $this->actingAs(admin())->get('/admin/models')
        ->assertOk()
        ->assertSee('1.08 MB');
});

it('guards model deletion', function () {
    $admin = admin();
    $production = makeModel(['is_production' => true]);

    $this->actingAs($admin)->delete('/admin/models/'.$production->id)
        ->assertSessionHasErrors('model');
    $this->assertDatabaseHas('model_versions', ['id' => $production->id]);

    $referenced = makeModel();
    $session = RecognitionSession::create(['device' => 'desktop', 'started_at' => now()]);
    Recognition::create([
        'session_id' => $session->id,
        'gloss_id' => null,
        'confidence' => null,
        'latency_ms' => null,
        'model_version_id' => $referenced->id,
    ]);

    $this->actingAs($admin)->delete('/admin/models/'.$referenced->id)
        ->assertSessionHasErrors('model');

    $unused = makeModel();
    $this->actingAs($admin)->delete('/admin/models/'.$unused->id)->assertRedirect();
    $this->assertDatabaseMissing('model_versions', ['id' => $unused->id]);
});

it('creates and edits users without allowing self lockout', function () {
    $admin = admin();

    $this->actingAs($admin)->post('/admin/users', [
        'name' => 'New Viewer',
        'email' => 'viewer2@example.com',
        'password' => 'password123',
        'role' => 'viewer',
    ])->assertRedirect();

    $user = App\Models\User::where('email', 'viewer2@example.com')->firstOrFail();

    $this->actingAs($admin)->put('/admin/users/'.$user->id, [
        'name' => 'Renamed Viewer',
        'email' => 'viewer2@example.com',
        'role' => 'admin',
        'password' => '',
    ])->assertRedirect();

    expect($user->fresh())
        ->name->toBe('Renamed Viewer')
        ->role->toBe('admin');

    $this->actingAs($admin)->put('/admin/users/'.$admin->id, [
        'name' => $admin->name,
        'email' => $admin->email,
        'role' => 'viewer',
    ])->assertSessionHasErrors('role');

    $this->actingAs($admin)->post('/admin/users/'.$admin->id.'/toggle')
        ->assertSessionHasErrors('user');
    expect($admin->fresh()->is_enabled)->toBeTrue();
});

it('exports the recognition log as CSV', function () {
    $admin = admin();
    $session = RecognitionSession::create(['user_id' => $admin->id, 'device' => 'desktop', 'started_at' => now()]);
    Recognition::create([
        'session_id' => $session->id,
        'gloss_id' => makeGloss(['label_bm' => 'Abang'])->id,
        'confidence' => 0.95,
        'latency_ms' => 11.5,
        'model_version_id' => makeModel()->id,
    ]);

    $response = $this->actingAs($admin)->get('/admin/logs/export');
    $response->assertOk();
    expect($response->streamedContent())
        ->toContain('timestamp,session,gloss,confidence,latency_ms,model_version')
        ->toContain('Abang');
});
