<?php

namespace App\Http\Controllers\Console;

use App\Http\Controllers\Controller;
use App\Models\LibraryItem;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** The content library the apps download from: song packs, Bibles, themes, media (permission website.manage). */
class LibraryController extends Controller
{
    public function index()
    {
        return view('website.library', ['items' => LibraryItem::orderBy('kind')->orderBy('title')->get()]);
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'kind' => 'required|in:' . implode(',', array_keys(LibraryItem::KINDS)),
            'product' => 'required|in:' . implode(',', array_keys(config('xpro.products'))),
            'title' => 'required|string|max:160',
            'description' => 'nullable|string|max:2000',
            'language' => 'nullable|string|max:40',
            'version' => ['nullable', 'string', 'max:20', 'regex:/^\d+(\.\d+){0,2}$/'],
            'item_count' => 'nullable|integer|min:0',
            'access' => 'required|in:free,licensed',
            'min_app' => 'nullable|string|max:20',
            'file' => 'nullable|file|max:512000',  // 500 MB (the host's upload limit may be lower)
            'url' => 'nullable|url|max:250',
        ]);
        if (! $r->hasFile('file') && empty($d['url'])) {
            return back()->withInput()->withErrors(['file' => 'Upload the file or give its address.']);
        }
        $data = collect($d)->except('file')->all() + ['version' => $d['version'] ?? '1.0.0'];
        if ($f = $r->file('file')) {
            $data['file_path'] = $f->store('library', 'local');
            $data['file_name'] = $f->getClientOriginalName();
            $data['size'] = $f->getSize();
            $data['sha256'] = hash_file('sha256', $f->getRealPath());
        }
        $item = LibraryItem::create($data);
        Audit::log('library.added', $item, ['title' => $item->title]);
        return back()->with('success', "“{$item->title}” is in the library.");
    }

    public function update(Request $r, LibraryItem $item)
    {
        $d = $r->validate(['title' => 'required|string|max:160', 'description' => 'nullable|string|max:2000', 'version' => 'nullable|string|max:20', 'access' => 'required|in:free,licensed']);
        $item->update($d + ['published' => $r->boolean('published')]);
        Audit::log('library.saved', $item, ['title' => $item->title]);
        return back()->with('success', "“{$item->title}” is saved.");
    }

    public function destroy(LibraryItem $item)
    {
        if ($item->file_path) {
            Storage::disk('local')->delete($item->file_path);
        }
        Audit::log('library.deleted', $item, ['title' => $item->title]);
        $item->delete();
        return back()->with('success', 'Removed from the library.');
    }
}
