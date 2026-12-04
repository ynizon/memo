<?php

namespace App\Models;

use DateTime;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Account extends Model
{
    use HasFactory;

    protected $fillable = [
        'rib',
        'name',
        'icon',
        'position',
        'color',
        'user_id',
        'active',
        'needrefresh',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class)->orderBy("created_at","desc")->limit(1000);
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    public function amounts(): HasMany
    {
        return $this->hasMany(AccountAmount::class)->orderBy("created_at","desc");
    }

    public function amountsGraph(): HasMany
    {
        return $this->hasMany(AccountAmount::class)
            ->where("calculated","=",true)
            ->orderBy("created_at","asc");
    }

    public function refreshAmount(?Transaction $firstTransaction): float
    {
        return DB::transaction(function () use ($firstTransaction) {
            $lastAmounts = AccountAmount::where("account_id","=",$this->id)
                ->where("calculated","=",false)
                ->orderBy("created_at","desc")->get();
            $lastAmount = $lastAmounts->first();
            $total = 0;
            if ($lastAmount){
                //Current total of the account
                $total = $lastAmount->amount + DB::table('transactions')
                    ->where('account_id', $this->id)
                    ->where("created_at",">",$lastAmount->created_at)
                    ->sum("amount");
            }

            foreach ($this->loans as $loan)
            {
                $loan->refreshAmounts();
            }

            //Calculate of the last months
            $this->refreshAmountMonths($firstTransaction, $lastAmounts);

            return $total;
        });
    }

    /**
     * Calculate the balance at the end of each month, from the first transaction of the user
     * until next month (the same months for all accounts, to align them on the graph)
     *
     * With C(t) the sum of the transactions until t, the balance at t from a reference amount A is :
     * A->amount + C(t) - C(A->created_at)
     * A month uses the first reference amount after it, or the last reference amount for the next months
     */
    public function refreshAmountMonths(?Transaction $firstTransaction, Collection $lastAmounts): void
    {
        //Delete calculated months
        DB::table('account_amounts')
            ->where('account_id', $this->id)
            ->where("calculated","=",true)
            ->delete();

        if (!$firstTransaction) {
            return;
        }

        $firstDate = new DateTime(substr($firstTransaction->created_at,0,7)."-01");
        $endDate = new DateTime(date("Y-m-01"));
        $endDate->modify('+1 month');

        //Sum of the transactions of each month
        $monthSums = DB::table('transactions')
            ->where('account_id', $this->id)
            ->selectRaw("SUM(amount) as sum_amount, STRFTIME('%Y-%m-01', created_at) as month")
            ->groupBy("month")
            ->pluck("sum_amount", "month");

        //Sum of the transactions until each reference amount
        $amountSums = DB::table('account_amounts')
            ->leftJoin('transactions', function ($join) {
                $join->on('transactions.account_id', '=', 'account_amounts.account_id')
                    ->on('transactions.created_at', '<=', 'account_amounts.created_at');
            })
            ->where('account_amounts.account_id', $this->id)
            ->where('account_amounts.calculated', '=', false)
            ->groupBy('account_amounts.id')
            ->selectRaw('account_amounts.id, COALESCE(SUM(transactions.amount), 0) as sum_amount')
            ->pluck('sum_amount', 'id');

        $references = [];
        foreach ($lastAmounts->sortBy('created_at') as $lastAmount) {
            $references[] = [
                'month' => substr($lastAmount->created_at, 0, 7)."-01",
                'offset' => $lastAmount->amount - ($amountSums[$lastAmount->id] ?? 0),
            ];
        }

        $rows = [];
        $now = date("Y-m-d H:i:s");
        $cumulative = 0;
        $reference = 0;
        $date = clone $firstDate;
        while ($date <= $endDate) {
            $month = $date->format('Y-m-01');
            $cumulative += $monthSums[$month] ?? 0;
            while ($reference < count($references) - 1 && $references[$reference]['month'] <= $month) {
                $reference++;
            }

            $rows[] = [
                'account_id' => $this->id,
                'amount' => count($references) > 0 ? round($references[$reference]['offset'] + $cumulative, 2) : 0,
                'calculated' => true,
                'created_at' => $month." 00:00:00",
                'updated_at' => $now,
            ];
            $date->modify('+1 month');
        }

        //Fill AccountAmount table
        foreach (array_chunk($rows, 100) as $chunk) {
            DB::table('account_amounts')->insert($chunk);
        }
    }
//
//    private function refreshAmountMonths(?Transaction $firstTransaction, ?AccountAmount $lastAmount, array
//    $oldAmounts)
//    {
//        // if date = 2025-09-01 so all transactions for this month is in
//        //event if they are after but before 2025-10-01
//
//        //Delete calculated months
//        $lastDate = $lastAmount->created_at;
//        $firstDay = substr($firstTransaction->created_at,0,7)."-01";
//        $firstDate = new DateTime($firstDay);
//
//        DB::table('account_amounts')
//            ->where('account_id', $this->id)
//            ->where("calculated","=",true)
//            ->delete();
//
//        //Refresh current month of the last amount (between first day of the month and lastAmount date created)
//        $months = [];
//        $firstDay = substr($lastAmount->created_at,0,7)."-01";
//        $months[$firstDay] = $lastAmount->amount;
//
//        $date = new DateTime($firstDay);
//        $date->modify('+1 month');
//        $nextFirstDay = $date->format('Y-m-01');
//
//        $transactions = DB::table('transactions')
//            ->join('accounts', 'transactions.account_id', '=', 'accounts.id')
//            ->where('accounts.id', $this->id)
//            ->where("transactions.created_at","<",$lastAmount->created_at)
//            ->where("transactions.created_at",">=", $firstDay)
//            ->selectRaw("SUM(transactions.amount) as sum_amount")
//            ->get();
//
//        foreach ($transactions as $transaction)
//        {
//            $months[$firstDay] = $months[$firstDay] + $transaction->sum_amount;
//        }
//
//        //Refresh old months
//        $transactions = DB::table('transactions')
//            ->join('accounts', 'transactions.account_id', '=', 'accounts.id')
//            ->where("transactions.created_at","<",$firstDay)
//            ->where('accounts.id', $this->id)
//            ->selectRaw("SUM(transactions.amount) as sum_amount,
//                STRFTIME('%Y-%m-01', transactions.created_at) as month")
//            ->groupBy("month")
//            ->orderBy("month","asc")
//            ->get();
//
//        foreach ($transactions as $transaction)
//        {
//            $months[$transaction->month] = $months[$firstDay] + $transaction->sum_amount;
//        }
//        //Fill empty months
//        $lastDay = substr($lastDate,0,7)."-01";
//        $lastDate = new DateTime($lastDay);
//
//        $oldAmount = 0;
//        while ($lastDate->format('Y-m-01') >= $firstDate->format("Y-m-01")){
//            if (isset($months[$lastDate->format('Y-m-01')])){
//                $oldAmount = $months[$lastDate->format('Y-m-01')];
//            }
//            if (!isset($months[$lastDate->format('Y-m-01')])){
//                $months[$lastDate->format('Y-m-01')] = $oldAmount;
//            }
//            $lastDate->modify('-1 month');
//        }
//
//        //Refresh current month of the last amount (between lastAmount date created and next first day of the month)
//        $transactions = DB::table('transactions')
//            ->join('accounts', 'transactions.account_id', '=', 'accounts.id')
//            ->where("transactions.created_at",">=",$lastAmount->created_at)
//            ->where("transactions.created_at","<",$nextFirstDay)
//            ->where('accounts.id', $this->id)
//            ->selectRaw("SUM(transactions.amount) as sum_amount,
//                STRFTIME('%Y-%m-01', transactions.created_at) as month")
//            ->groupBy("month")
//            ->orderBy("month","asc")
//            ->get();
//
//        $totalAfterLastAmount = $lastAmount->amount;
//        foreach ($transactions as $transaction)
//        {
//            $totalAfterLastAmount = $totalAfterLastAmount + $transaction->sum_amount;
//        }
//
//        //Refresh next months
//        $transactions = DB::table('transactions')
//            ->join('accounts', 'transactions.account_id', '=', 'accounts.id')
//            ->where("transactions.created_at",">=",$nextFirstDay)
//            ->where('accounts.id', $this->id)
//            ->selectRaw("SUM(transactions.amount) as sum_amount,
//                STRFTIME('%Y-%m-01', transactions.created_at) as month")
//            ->groupBy("month")
//            ->orderBy("month", "asc")
//            ->get();
//
//        if (count($transactions) == 0){
//            $months[$nextFirstDay] = $totalAfterLastAmount;
//        } else {
//            foreach ($transactions as $transaction)
//            {
//                $months[$transaction->month] = $transaction->sum_amount + $totalAfterLastAmount;
//                $totalAfterLastAmount = $totalAfterLastAmount + $transaction->sum_amount;
//            }
//        }
//
//        //Fill months event if they havent transaction
//        $lastDate = new DateTime($lastDay);
//        $lastDate = $lastDate->format('Y-m-01');
//        if (date("Y-m-d") > $lastDate){
//            $lastDate = date("Y-m-01");
//        }
//
//        //Get user input of last month
//        foreach ($months as $month => $amount){
//            if (isset($oldAmounts[$month]) && $month != date("Y-m-01")) {
//                //Override calculated value
//                $months[$month] = $oldAmounts[$month];
//            }
//        }
//
//        $lastDay = substr($lastDate,0,7)."-01";
//        $lastDate = new DateTime($lastDay);
//        while ($lastDate->format('Y-m-01') >= $firstDate->format("Y-m-01")){
//            $monthlyAmount = 0;
//            if (isset($months[$lastDate->format('Y-m-01')]))
//            {
//                $monthlyAmount = $months[$lastDate->format('Y-m-01')];
//            }
//
//            $accountAmount = new AccountAmount();
//            $accountAmount->created_at = $lastDate->format('Y-m-01');
//            $accountAmount->account_id = $this->id;
//            $accountAmount->amount = $monthlyAmount;
//            $accountAmount->calculated = 1;
//            $accountAmount->save();
//            $months[$lastDate->format('Y-m-01')] = $accountAmount->amount;
//            $lastDate->modify('-1 month');
//        }
//
////        krsort($months);
////        echo var_dump($months);exit();
//    }

    public function lastAmount(){
        return AccountAmount::where("account_id","=",$this->id)->orderBy("created_at","desc")->first()
            ?? new AccountAmount();
    }
}
