<?php

namespace App\Http\Controllers;

use App\Models\Program;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Services and events. A role can be given for one programme only (e.g. the Youth Service media team). */
class ProgramController extends Controller
{
    public function index()
    {
        return view('programs.index', [
            'pagetitle' => 'Programmes',
            'programs' => Program::withCount(['assignments as people_count' => fn ($q) => $q->select(\Illuminate\Support\Facades\DB::raw('count(distinct user_id)'))])
                ->orderByDesc('active')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:120|unique:programs,name', 'description' => 'nullable|string|max:255']);
        Program::create($data + ['active' => true]);
        return back()->with('success', "“{$data['name']}” added.");
    }

    public function update(Request $request, Program $program)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('programs', 'name')->ignore($program->id)],
            'description' => 'nullable|string|max:255',
            'active' => 'nullable|boolean',
        ]);
        $program->update(['name' => $data['name'], 'description' => $data['description'] ?? null, 'active' => $request->boolean('active')]);
        return back()->with('success', 'Programme saved.');
    }

    public function destroy(Program $program)
    {
        $program->delete();
        return back()->with('success', 'Programme deleted. Roles given for it were removed.');
    }
}
