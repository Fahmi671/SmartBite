<?php

namespace App\Http\Controllers;

use App\Models\Modifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ModifierController extends Controller
{
    public function index()
    {
        $modifiers = Modifier::orderBy('ModifierName')->get();

        return view('Menu.ListModifier', compact('modifiers'));
    }

    public function create()
    {
        return view('Menu.AddModifier');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'modifier_name' => 'required|string|max:100',
            'price_change' => 'required|numeric',
        ]);

        Modifier::create([
            'Modifier_ID' => $this->nextModifierId(),
            'ModifierName' => $validated['modifier_name'],
            'PriceChange' => $validated['price_change'],
        ]);

        return redirect('/menu/listmodifiers')->with('success', 'Successfully Added');
    }

    public function edit(string $id)
    {
        $modifier = Modifier::findOrFail($id);

        return view('Menu.EditModifier', compact('modifier'));
    }

    public function update(Request $request, string $id)
    {
        $modifier = Modifier::findOrFail($id);

        $validated = $request->validate([
            'modifier_name' => 'required|string|max:100',
            'price_change' => 'required|numeric',
        ]);

        $modifier->update([
            'ModifierName' => $validated['modifier_name'],
            'PriceChange' => $validated['price_change'],
        ]);

        return redirect('/menu/listmodifiers')->with('success', 'Successfully Edited');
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

        return redirect('/menu/listmodifiers')->with('success', 'Successfully Deleted');
    }

    private function nextModifierId(): string
    {
        $number = DB::table('Modifier')
            ->whereRaw('"Modifier_ID" ~ ?', ['^MOD[0-9]+$'])
            ->selectRaw(
                'MAX(CAST(SUBSTRING("Modifier_ID" FROM 4) AS BIGINT)) AS max_id'
            )
            ->value('max_id');

        $nextNumber = ($number ?? 0) + 1;

        return 'MOD' . str_pad(
            (string) $nextNumber,
            3,
            '0',
            STR_PAD_LEFT
        );
    }
}
