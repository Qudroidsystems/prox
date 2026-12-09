<?php

namespace App\Http\Controllers\Console;

use App\Http\Controllers\Controller;
use App\Models\Guide;
use App\Support\Audit;
use Illuminate\Http\Request;

/** Help guides on the website (/help): written in Markdown here (permission website.manage). */
class GuideController extends Controller
{
    public function index()
    {
        return view('website.guides', ['guides' => Guide::orderBy('category')->orderBy('position')->get(), 'edit' => null]);
    }

    public function edit(Guide $guide)
    {
        return view('website.guides', ['guides' => Guide::orderBy('category')->orderBy('position')->get(), 'edit' => $guide]);
    }

    private function data(Request $r): array
    {
        $d = $r->validate([
            'title' => 'required|string|max:160',
            'category' => 'required|string|max:60',
            'product' => 'required|in:' . implode(',', array_keys(config('xpro.products'))),
            'summary' => 'nullable|string|max:300',
            'body' => 'required|string|max:100000',
            'video_url' => 'nullable|url|max:250',
            'position' => 'nullable|integer|min:0|max:9999',
        ]);
        return $d + ['published' => $r->boolean('published'), 'position' => $d['position'] ?? 100];
    }

    public function store(Request $r)
    {
        $g = Guide::create($this->data($r));
        Audit::log('guide.created', $g, ['title' => $g->title]);
        return redirect()->route('guides.edit', $g)->with('success', "“{$g->title}” is saved.");
    }

    public function update(Request $r, Guide $guide)
    {
        $guide->update($this->data($r));
        Audit::log('guide.saved', $guide, ['title' => $guide->title]);
        return back()->with('success', "“{$guide->title}” is saved.");
    }

    public function destroy(Guide $guide)
    {
        Audit::log('guide.deleted', $guide, ['title' => $guide->title]);
        $guide->delete();
        return redirect()->route('guides.index')->with('success', 'The guide was deleted.');
    }
}
