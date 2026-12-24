<?php

namespace App\Http\Controllers;

use App\Models\Modifier;
use App\Support\Ids;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ModifierController extends Controller
{
    public function index()
    {
        $modifiers = Modifier::orderBy('Modifier_ID')->get();

        return view('Menu.ListModifier', compact('modifiers'));
    }

    public function create()
    {
        return view('Menu.AddModifier');
    }

    public function store(Request $request)
    {
        $validated = $this->validated($request);

        Modifier::create([
            'Modifier_ID' => Ids::make('modifier_id_seq', 'MOD', 3),
            'ModifierName' => $validated['modifier_name'],
            'PriceChange' => $validated['price_change'],
        ]);

        return redirect('/menu/modifiers')->with('success', 'Successfully Added');
    }

    public function edit(string $id)
    {
        $modifier = Modifier::findOrFail($id);

        return view('Menu.EditModifier', compact('modifier'));
    }

    public function update(Request $request, string $id)
    {
        $modifier = Modifier::findOrFail($id);

        $validated = $this->validated($request, $modifier);

        $modifier->update([
            'ModifierName' => $validated['modifier_name'],
            'PriceChange' => $validated['price_change'],
        ]);

        return redirect('/menu/modifiers')->with('success', 'Successfully Edited');
    }

    public function destroy(string $id)
    {
        $modifier = Modifier::findOrFail($id);

        if ($modifier->menuItems()->exists()) {
            return back()->withErrors([
                'modifier' => 'Cannot delete modifier, it is still assigned to one or more menu items.',
            ]);
        }

        $modifier->delete();

        return redirect('/menu/modifiers')->with('success', 'Successfully Deleted');
    }

    private function validated(Request $request, ?Modifier $current = null): array
    {
        $validated = $request->validate([
            'modifier_name' => 'required|string|max:100',
            'price_change' => 'required|numeric|between:-99999.99,99999.99',
        ], ['price_change.between' => 'The price change is too high or too low.']);

        $taken = Modifier::whereRaw('LOWER("ModifierName") = ?', [mb_strtolower($validated['modifier_name'])])
            ->when($current, fn ($query) => $query->where('Modifier_ID', '!=', $current->Modifier_ID))->exists();
        if ($taken) {
            throw ValidationException::withMessages(['modifier_name' => 'Modifier already exists']);
        }

        return $validated;
    }
}
