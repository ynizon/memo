<?php

namespace App\Models;

use DateTime;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Loan extends Model
{
    use HasFactory;

    protected $fillable = [
        'ref',
        'name',
        'icon',
        'color',
        'user_id',
        'active',
        'rate',
        'from',
        'to',
        'amount',
        'amount_now',
        'account_id',
        'needrefresh',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function amounts(): HasMany
    {
        return $this->hasMany(LoanAmount::class)->orderBy("created_at","desc");
    }

    public function amountsGraph(): HasMany
    {
        return $this->hasMany(LoanAmount::class)
            ->orderBy("created_at","asc");
    }

    public function refreshAmounts(){
        //Delete calculated months
        DB::table('loan_amounts')
            ->where('loan_id', $this->id)
            ->delete();

        //Get first date of loan
        $from = Loan::where("user_id","=", $this->user_id)->min('from');
        if (!$from) {
            return;
        }
        $firstDay = substr($from,0,7)."-01";
        $lastDay = date("Y-m-01");
        $lastDate = new DateTime($lastDay);
        $months = [];

        //Look for ref
        $transactions = DB::table('transactions')
            ->where('account_id', $this->account_id)
            ->where('name', "like", "%".$this->ref."%")
            ->selectRaw("SUM(transactions.amount) as sum_amount,
                STRFTIME('%Y-%m-01', transactions.created_at) as month")
            ->groupBy("month")
            ->pluck("sum_amount", "month");

        $firstDate = new DateTime($firstDay);
        $currentAmount = 0;
        $now = date("Y-m-d H:i:s");
        while ($firstDate <= $lastDate){
            $month = $firstDate->format('Y-m-01');
            $sumMonth = $transactions[$month] ?? 0;
            $currentAmount += $sumMonth;

            $months[] = [
                'loan_id' => $this->id,
                'amount' => round($sumMonth, 2),
                'created_at' => $month." 00:00:00",
                'updated_at' => $now,
            ];
            $firstDate->modify('+1 month');
        }

        //Fill LoanAmount table
        foreach (array_chunk($months, 100) as $chunk) {
            DB::table('loan_amounts')->insert($chunk);
        }

        $this->amount_now = $this->amount + $currentAmount;
        $this->save();
    }
}
