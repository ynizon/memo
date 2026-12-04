<?php

namespace App\Managers;

use App\Models\CategoryRule;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Collection;

class CategoryRuleManager
{
    public static function getRules(User $user): Collection
    {
        return CategoryRule::where('user_id', $user->id)->orderBy('pattern')->get();
    }

    /**
     * Category of a transaction: the category of the first rule matching its label, or the bank category
     */
    public static function getCategory(Collection $rules, string $label, ?string $category): ?string
    {
        foreach ($rules as $rule) {
            if ($rule->matches($label)) {
                return $rule->category;
            }
        }

        return $category;
    }

    /**
     * Put the existing transactions matching the rule in its category, returns the number of transactions changed
     */
    public static function apply(CategoryRule $rule): int
    {
        $nb = 0;
        $transactions = Transaction::where('user_id', $rule->user_id)
            ->where('category', '!=', $rule->category)
            ->get();
        foreach ($transactions as $transaction) {
            if ($rule->matches($transaction->name)) {
                $transaction->category = $rule->category;
                $transaction->save();
                $nb++;
            }
        }

        return $nb;
    }

    /**
     * Number of transactions matching each rule: [rule id => number]
     */
    public static function countTransactions(User $user, Collection $rules): array
    {
        $counts = array_fill_keys($rules->pluck('id')->all(), 0);
        if ($rules->isEmpty()) {
            return $counts;
        }
        foreach (Transaction::where('user_id', $user->id)->pluck('name') as $name) {
            foreach ($rules as $rule) {
                if ($rule->matches($name)) {
                    $counts[$rule->id]++;
                    break;
                }
            }
        }

        return $counts;
    }
}
