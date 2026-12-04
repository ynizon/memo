<?php

namespace App\Http\Controllers;

use App\Managers\CategoryRuleManager;
use App\Models\CategoryRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CategoryRuleController extends Controller
{
    /**
     * Create (or replace) the rule of a pattern and apply it to the existing transactions
     */
    public function store(Request $request)
    {
        $fields = $request->validate([
            'pattern' => 'required|string|min:2|max:255',
            'category' => 'required|string|max:255',
        ]);
        $fields['pattern'] = trim($fields['pattern']);
        $fields['category'] = trim($fields['category']);

        $rule = CategoryRule::firstOrNew(['user_id' => Auth::id(), 'pattern' => $fields['pattern']]);
        $rule->category = $fields['category'];
        $rule->save();

        $nb = CategoryRuleManager::apply($rule);

        return redirect()->back()->with('success', __('Rule saved: :nb transactions moved to :category',
            ['nb' => $nb, 'category' => $rule->category]));
    }

    /**
     * Delete a rule: the transactions get back the category of the bank at the next import
     */
    public function destroy(CategoryRule $categoryRule)
    {
        if ($categoryRule->user_id != Auth::id()) {
            abort(403, __('Unauthorized action.'));
        }
        $categoryRule->delete();

        return redirect()->back()->with('success', __('Rule deleted'));
    }
}
