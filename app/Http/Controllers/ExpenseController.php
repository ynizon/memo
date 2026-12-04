<?php

namespace App\Http\Controllers;

use App\Managers\CategoryRuleManager;
use App\Managers\ExpenseManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ExpenseController extends Controller
{
    /**
     * Expenses by category: distribution of a year, evolution of each category from one year to another,
     * and detail of a category (months of each year, transactions)
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $accounts = $user->accounts();

        // Active accounts by default, only the accounts of the user
        $accountIds = array_map('intval', (array) $request->input('accounts', []));
        $accountIds = $accounts->whereIn('id', $accountIds)->pluck('id')->all();
        if (empty($accountIds)) {
            $accountIds = $accounts->where('active', true)->pluck('id')->all();
        }

        $group = $request->input('group') === ExpenseManager::GROUP_PARENT
            ? ExpenseManager::GROUP_PARENT : ExpenseManager::GROUP_CATEGORY;

        $totals = ExpenseManager::getYearlyTotals($user, $accountIds, $group);
        ksort($totals, SORT_NATURAL | SORT_FLAG_CASE);
        $years = ExpenseManager::getYears($totals);

        $year = (int) $request->input('year', $years[0] ?? date('Y'));
        if (!in_array($year, $years)) {
            $year = $years[0] ?? (int) date('Y');
        }

        // Year not finished: compared with the previous year until the same day
        $previousTotals = null;
        $nbMonths = 12;
        $period = null;
        $lastDate = ExpenseManager::getLastDate($user, $accountIds, $year);
        if ($year == (int) date('Y') && $lastDate !== null) {
            $period = [($year - 1) . '-01-01', ($year - 1) . substr($lastDate, 4)];
            if ($period[1] === ($year - 1) . '-02-29') {
                $period[1] = ($year - 1) . '-02-28';
            }
            $previousTotals = ExpenseManager::getPeriodTotals($user, $accountIds, $group, $period[0], $period[1]);
            $nbMonths = (int) substr($lastDate, 5, 2);
        }

        $rows = ExpenseManager::getYearRows($totals, $year, $previousTotals, $nbMonths);
        $yearTotal = array_sum(array_column($rows, 'amount'));
        $previousTotal = array_sum(array_column($rows, 'previous'));

        $yearTotals = [];
        foreach ($years as $oneYear) {
            $yearTotals[$oneYear] = 0;
            foreach ($totals as $categoryYears) {
                $yearTotals[$oneYear] += $categoryYears[$oneYear] ?? 0;
            }
        }

        $category = $request->input('category');
        $monthly = [];
        $transactions = collect();
        if ($category !== null && isset($totals[$category])) {
            $monthly = ExpenseManager::getMonthlyTotals($user, $accountIds, $group, $category);
            $transactions = ExpenseManager::getTransactions($user, $accountIds, $group, $category, $year);
        } else {
            $category = null;
        }

        $rules = CategoryRuleManager::getRules($user);
        $ruleCounts = CategoryRuleManager::countTransactions($user, $rules);
        $allCategories = \App\Models\Transaction::where('user_id', $user->id)
            ->whereNotNull('category')->where('category', '!=', '')
            ->distinct()->orderBy('category')->pluck('category')->all();

        return view('expenses/index', compact('rules', 'ruleCounts', 'allCategories', 'accounts', 'accountIds', 'group', 'years', 'year',
            'totals', 'rows', 'period', 'yearTotal', 'previousTotal', 'yearTotals', 'category', 'monthly', 'transactions'));
    }
}
