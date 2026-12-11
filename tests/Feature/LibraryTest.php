<?php

it('lists only active glosses in the library', function () {
    $active = makeGloss(['label_bm' => 'Aktif Satu', 'label_en' => 'Active One']);
    $inactive = makeGloss(['label_bm' => 'Tidak Aktif', 'label_en' => 'Inactive One', 'is_active' => false]);

    $this->get('/library')
        ->assertOk()
        ->assertSee('Aktif Satu')
        ->assertDontSee('Tidak Aktif');

    $this->get('/library/'.$active->id)->assertOk()->assertSee('Aktif Satu');
    $this->get('/library/'.$inactive->id)->assertNotFound();
});
