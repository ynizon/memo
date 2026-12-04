<?php

namespace App\Managers;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Expenses of the user by category: distribution of a year and evolution from one year to another.
 * An expense is a negative transaction, without the transfers between the user's own accounts.
 * The amounts are returned as positive values.
 */
class ExpenseManager
{
    public const GROUP_CATEGORY = 'category';
    public const GROUP_PARENT = 'parent';

    /**
     * Total of the expenses by category and by year: [category => [year => amount]]
     */
    public static function getYearlyTotals(User $user, array $accountIds, string $group): array
    {
        $rows = self::query($user, $accountIds)
            ->selectRaw(self::labelSql($group) . " as label, STRFTIME('%Y', created_at) as year,"
                . " ROUND(-SUM(amount), 2) as total")
            ->groupBy('label', 'year')
            ->get();

        $totals = [];
        foreach ($rows as $row) {
            $totals[self::label($row->label)][(int) $row->year] = (float) $row->total;
        }

        return $totals;
    }

    /**
     * Total of the expenses by category between 2 dates (included): [category => amount]
     */
    public static function getPeriodTotals(User $user, array $accountIds, string $group, string $from,
                                           string $to): array
    {
        $rows = self::query($user, $accountIds)
            ->where('transactions.created_at', '>=', $from . ' 00:00:00')
            ->where('transactions.created_at', '<=', $to . ' 23:59:59')
            ->selectRaw(self::labelSql($group) . " as label, ROUND(-SUM(amount), 2) as total")
            ->groupBy('label')
            ->get();

        $totals = [];
        foreach ($rows as $row) {
            $totals[self::label($row->label)] = (float) $row->total;
        }

        return $totals;
    }

    /**
     * Date (Y-m-d) of the last expense of a year, null without expense
     */
    public static function getLastDate(User $user, array $accountIds, int $year): ?string
    {
        $date = self::query($user, $accountIds)
            ->whereRaw("STRFTIME('%Y', transactions.created_at) = ?", [(string) $year])
            ->max('transactions.created_at');

        return $date ? substr($date, 0, 10) : null;
    }

    /**
     * Expenses of a category by year and by month: [year => [1..12 => amount]]
     */
    public static function getMonthlyTotals(User $user, array $accountIds, string $group, string $category): array
    {
        $rows = self::categoryQuery($user, $accountIds, $group, $category)
            ->selectRaw("STRFTIME('%Y', created_at) as year, STRFTIME('%m', created_at) as month,"
                . " ROUND(-SUM(amount), 2) as total")
            ->groupBy('year', 'month')
            ->get();

        $totals = [];
        foreach ($rows as $row) {
            $year = (int) $row->year;
            $totals[$year] ??= array_fill(1, 12, 0.0);
            $totals[$year][(int) $row->month] = (float) $row->total;
        }
        krsort($totals);

        return $totals;
    }

    /**
     * Expenses of a category during a year, the most recent first
     */
    public static function getTransactions(User $user, array $accountIds, string $group, string $category,
                                           int $year): Collection
    {
        return self::categoryQuery($user, $accountIds, $group, $category)
            ->join('accounts', 'accounts.id', '=', 'transactions.account_id')
            ->whereRaw("STRFTIME('%Y', transactions.created_at) = ?", [(string) $year])
            ->select('transactions.*', 'accounts.name as account_name')
            ->orderBy('transactions.created_at', 'desc')
            ->get();
    }

    /**
     * Rows of the table of a year, the biggest expenses first: category, amount, share of the year,
     * monthly average, amount of the previous year and variation.
     * For a year not finished, $previousTotals gives the previous year on the same period
     * and $nbMonths the number of months of the period.
     */
    public static function getYearRows(array $totals, int $year, ?array $previousTotals = null,
                                       int $nbMonths = 12): array
    {
        $yearTotal = 0;
        foreach ($totals as $years) {
            $yearTotal += $years[$year] ?? 0;
        }

        $rows = [];
        foreach ($totals as $category => $years) {
            $amount = $years[$year] ?? 0;
            $previous = $previousTotals === null ? ($years[$year - 1] ?? 0) : ($previousTotals[$category] ?? 0);
            if ($amount == 0 && $previous == 0) {
                continue;
            }
            $rows[] = [
                'category' => (string) $category,
                'amount' => $amount,
                'share' => $yearTotal > 0 ? round($amount * 100 / $yearTotal, 1) : 0,
                'average' => round($amount / max($nbMonths, 1), 2),
                'previous' => $previous,
                'variation' => $previous > 0 ? round(($amount - $previous) * 100 / $previous, 1) : null,
            ];
        }
        usort($rows, fn ($a, $b) => $b['amount'] <=> $a['amount']);

        return $rows;
    }

    /**
     * Years with expenses, the most recent first
     */
    public static function getYears(array $totals): array
    {
        $years = [];
        foreach ($totals as $categoryYears) {
            foreach (array_keys($categoryYears) as $year) {
                $years[$year] = $year;
            }
        }
        krsort($years);

        return array_values($years);
    }

    private static function query(User $user, array $accountIds): Builder
    {
        return DB::table('transactions')
            ->where('transactions.user_id', $user->id)
            ->whereIn('transactions.account_id', $accountIds)
            ->where('transactions.amount', '<', 0)
            ->whereNotIn('transactions.category', AccountManager::INTERNAL_CATEGORIES)
            ->where(function ($query) {
                $query->whereNull('transactions.category_parent')
                    ->orWhereNotIn('transactions.category_parent', AccountManager::INTERNAL_CATEGORIES);
            });
    }

    private static function categoryQuery(User $user, array $accountIds, string $group, string $category): Builder
    {
        $query = self::query($user, $accountIds);
        if ($category === self::label('')) {
            return $query->whereRaw(self::labelSql($group) . " = ''");
        }

        return $query->whereRaw(self::labelSql($group) . " = ?", [$category]);
    }

    /**
     * Category of a transaction: its own category, or its parent category (BoursoBank) when it exists
     */
    private static function labelSql(string $group): string
    {
        if ($group === self::GROUP_PARENT) {
            return "COALESCE(NULLIF(transactions.category_parent, ''), COALESCE(transactions.category, ''))";
        }

        return "COALESCE(transactions.category, '')";
    }

    private static function label(?string $label): string
    {
        return $label === null || $label === '' ? __('Uncategorized') : $label;
    }
}
