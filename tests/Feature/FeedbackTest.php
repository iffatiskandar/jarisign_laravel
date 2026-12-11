<?php

use App\Models\Feedback;
use App\Models\Recognition;
use App\Models\RecognitionSession;

function recognitionWithGloss(): Recognition
{
    $session = RecognitionSession::create(['device' => 'desktop', 'started_at' => now()]);

    return Recognition::create([
        'session_id' => $session->id,
        'gloss_id' => makeGloss()->id,
        'confidence' => 0.95,
        'latency_ms' => 10,
        'model_version_id' => makeModel()->id,
    ]);
}

it('stores a correction from the result card', function () {
    $recognition = recognitionWithGloss();
    $correct = makeGloss();

    $this->post('/feedback', [
        'recognition_id' => $recognition->id,
        'correct_gloss_id' => $correct->id,
        'note' => 'Wrong hand shape.',
    ])->assertRedirect(route('home'));

    $this->assertDatabaseHas('feedback', [
        'recognition_id' => $recognition->id,
        'correct_gloss_id' => $correct->id,
        'note' => 'Wrong hand shape.',
    ]);
});

it('rejects a correction equal to the predicted gloss', function () {
    $recognition = recognitionWithGloss();

    $this->post('/feedback', [
        'recognition_id' => $recognition->id,
        'correct_gloss_id' => $recognition->gloss_id,
    ])->assertSessionHasErrors('correct_gloss_id');

    $this->assertDatabaseCount('feedback', 0);
});

it('lets an admin resolve and soft delete feedback', function () {
    $feedback = Feedback::create([
        'recognition_id' => recognitionWithGloss()->id,
        'correct_gloss_id' => makeGloss()->id,
        'note' => 'Old note',
    ]);

    $this->actingAs(admin())->put('/admin/feedback/'.$feedback->id, [
        'note' => 'Checked',
        'resolved' => 1,
    ])->assertRedirect();

    expect($feedback->fresh())
        ->resolved->toBeTrue()
        ->note->toBe('Checked');

    $this->actingAs(admin())->delete('/admin/feedback/'.$feedback->id)->assertRedirect();
    expect($feedback->fresh()->is_active)->toBeFalse();
});

it('forbids viewers from managing feedback', function () {
    $this->actingAs(viewer())->get('/admin/feedback')->assertForbidden();
});
