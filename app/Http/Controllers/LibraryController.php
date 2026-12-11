<?php

namespace App\Http\Controllers;

use App\Models\Gloss;

class LibraryController extends Controller
{
    public function index()
    {
        $glosses = Gloss::active()->orderBy('label_bm')->paginate(24);

        return view('library.index', compact('glosses'));
    }

    public function show(Gloss $gloss)
    {
        abort_unless($gloss->is_active, 404);

        return view('library.show', compact('gloss'));
    }
}
