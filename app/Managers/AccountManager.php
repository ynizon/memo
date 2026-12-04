<?php

namespace App\Managers;

use App\Models\Account;
use App\Models\AccountAmount;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use League\Csv\Exception;
use League\Csv\InvalidArgument;
use League\Csv\Reader;

class AccountManager
{
    public const INTERNAL_CATEGORIES = ['Mouvements internes', 'Virements internes'];

    public static function getAllCharts($accounts): array
    {
        $charts = ['all'=>["labels"=>[], "accounts"=>[]]];
        foreach ($accounts as $account) {
            if (count($charts['all']['labels']) == 0){
                $charts['all']['labels'] = self::getLabels($account);
            }
            $charts['all']['accounts'][$account->id] = self::getDatasets($account);
        }

        $charts['monthly'] = self::getTransactionsCharts(30);
        $charts['yearly'] = self::getTransactionsCharts(365);
        return $charts;
    }

    public static function getDatasets($account): array
    {
        $amounts = $account->amountsGraph;
        $datas = [];
        foreach ($amounts as $amount){
            $datas[] = $amount->amount;
        }

        return [
            "hidden" => $account->active ? "false" : "true",
            "label"=> $account->name,
            "data"=> $datas,
            "color"=> convertColorHexa($account->color)
        ];
    }

    public static function getLabels($account): array
    {
        $amounts = $account->amountsGraph;
        $labels = [];
        foreach ($amounts as $amount) {
            $labels[] = $amount->created_at->format('m-Y');
        }

        return $labels;
    }

    private static function getTransactionsCharts(int $maxDays): array
    {
        $transactions = DB::table('transactions')
            ->join('accounts', 'transactions.account_id', '=', 'accounts.id')
            ->where('accounts.active', 1)
            ->where("transactions.user_id","=",Auth::user()->getAuthIdentifier())
            ->where("transactions.created_at",">=",Carbon::now()->subDays($maxDays)->toDateTimeString())
            // Expenses only, without transfers between the user's own accounts
            ->where("transactions.amount", "<", 0)
            ->whereNotIn("transactions.category", self::INTERNAL_CATEGORIES)
            ->where(function ($query) {
                $query->whereNull("transactions.category_parent")
                    ->orWhereNotIn("transactions.category_parent", self::INTERNAL_CATEGORIES);
            })
            ->selectRaw("ROUND(-SUM(transactions.amount), 2) as sum_amount, category")
            ->groupBy("category")
            ->get();

        $sum = 0;
        foreach ($transactions as $transaction) {
            $sum = $sum + $transaction->sum_amount;
        }
        if ($sum == 0){
            $sum = 1;
        }

        $labels = [];
        $datasets = [];
        foreach ($transactions as $transaction) {
            $percent = round($transaction->sum_amount * 100 / $sum,  0, PHP_ROUND_HALF_UP);
            if ($percent >= 1) {
                $labels[] = $transaction->category . " (".$transaction->sum_amount." €)";
                $datasets[] = $percent;
            }
        }
        return ['datasets' => $datasets, 'labels' => $labels];
    }

    /**
     * @throws InvalidArgument
     * @throws Exception
     */
    public static function importCsvFile(string $filename, ?User $user = null): int
    {
        $user ??= Auth::user();
        $nbTransactions = 0;
        $fileContent = file_get_contents($filename);

        if (stripos($fileContent, "dateOp;dateVal;label") !== false) {
            $nbTransactions = self::importCsvBourso($filename, $user);
        }

        $fileContent = mb_convert_encoding($fileContent, 'UTF-8', 'UTF-16LE');
        if (stripos($fileContent, "Date\tLibellé\tCatégorie") !== false) {
            $nbTransactions = self::importCsvLinxo($filename, $user);
        }

        return $nbTransactions;
    }

    public static function importCsvLinxo(string $filename, ?User $user = null): int
    {
        $user ??= Auth::user();
        $nbTransactions = 0;
        $fileContent = file_get_contents($filename);
        $utf8Content = mb_convert_encoding($fileContent, 'UTF-8', 'UTF-16LE');

        $accounts = [];
        foreach ($user->accounts() as $account){
            $accounts[$account->ref] = $account;
        }

        $colors = getHexaColors();
        $rules = CategoryRuleManager::getRules($user);
        $reader = Reader::createFromString($utf8Content);
        $reader->setDelimiter("\t");
        $reader->setHeaderOffset(0);
        $validFile = true;
        try {
            $headerRow = $reader->getHeader();
            $fields = ["Nom de la connexion", "Nom du compte", "Libellé","Date",
                "Montant", "N° de chèque", "Notes", "Catégorie"];
            $missingFields = [];
            foreach ($fields as $expectedField) {
                if (!in_array($expectedField, $headerRow)) {
                    $missingFields[] = $expectedField;
                }
            }
            if (!empty($missingFields)) {
                $validFile = false;
            }
        }catch(\Exception $e){
            throw($e);
        }

        if (!$validFile) {
            throw new \Exception();
        } else {
            $records = $reader->getRecords();
            $num = 0;
            foreach ($records as $offset => $row) {
                $ref = $row["Nom de la connexion"] . "-" . $row["Nom du compte"];
                if (!isset($accounts[$ref])) {
                    $account = new Account();
                    $account->user_id = $user->id;
                    $account->ref = $ref;
                    $account->color = "#e10a77";
                    if (isset($colors[$num])) {
                        $account->color = $colors[$num];
                    }
                    $account->icon = "fa-bank";
                    $account->name = $ref;
                    $account->rib = "-";
                    $account->position = count($accounts);
                    $account->needrefresh = true;
                    $account->save();
                    $accounts[$account->ref] = $account;
                    $num++;
                }
            }

            DB::transaction(function () use ($records, $accounts, $user, $rules, &$nbTransactions) {
                $occurrences = [];
                foreach ($records as $offset => $row) {
                    $ref = self::getTransactionRef($row["Date"] . "-" . $row["Libellé"] . "-" . $row["Montant"]
                        . "-" . $row["Notes"]. "-" . $row["Notes"], $occurrences);
                    // The rules of the user win over the category of the bank
                    $category = CategoryRuleManager::getCategory($rules, $row["Libellé"], $row["Catégorie"]);
                    $transaction = Transaction::where("ref", "=", $ref)->first();
                    if ($transaction) {
                        if ($transaction->category != $category) {
                            $transaction->category = $category;
                            $transaction->save();
                            $nbTransactions++;
                        }
                    } else {
                        $transaction = new Transaction();
                        $transaction->account_id = $accounts[$row["Nom de la connexion"] . "-" . $row["Nom du compte"]]->id;
                        $transaction->user_id = $user->id;
                        $transaction->ref = $ref;
                        $transaction->name = $row["Libellé"];
                        $transaction->amount = self::parseAmount($row["Montant"]);
                        $transaction->check_number = $row["N° de chèque"];
                        $transaction->note = $row["Notes"];
                        $transaction->category = $category;
                        $transaction->created_at = Carbon::createFromFormat('!d/m/Y', $row["Date"]);
                        $transaction->save();
                        $nbTransactions++;

                        $account = $accounts[$row["Nom de la connexion"] . "-" . $row["Nom du compte"]];
                        $account->needrefresh = true;
                        $account->save();
                    }
                }
            });

            $user->linxo_at = date("Y-m-d H:i:s");
            $user->save();

            return $nbTransactions;
        }
    }

    public static function importCsvBourso(string $filename, ?User $user = null): int
    {
        $user ??= Auth::user();
        $nbTransactions = 0;
        $fileContent = file_get_contents($filename);

        $accounts = [];
        foreach ($user->accounts() as $account){
            $accounts[$account->ref] = $account;
        }

        $colors = getHexaColors();
        $rules = CategoryRuleManager::getRules($user);
        $reader = Reader::createFromString($fileContent);
        $reader->setDelimiter(";");
        $reader->setHeaderOffset(0);
        $validFile = true;
        try {
            $headerRow = $reader->getHeader();
            $fields = ["dateOp", "dateVal", "label", "category", "categoryParent", "supplierFound",
                "amount", "comment", "accountNum", "accountLabel", "accountbalance"];
            $missingFields = [];
            foreach ($fields as $expectedField) {
                if (!in_array($expectedField, $headerRow)) {
                    $missingFields[] = $expectedField;
                }
            }
            if (!empty($missingFields)) {
                $validFile = false;
            }
        }catch(\Exception $e){
            throw($e);
        }

        if (!$validFile) {
            throw new \Exception();
        } else {
            $records = $reader->getRecords();
            $num = 0;
            foreach ($records as $offset => $row) {
                $ref = $row["accountLabel"] . "-" . $row["accountNum"];

                if (!isset($accounts[$ref])) {
                    $account = new Account();
                    $account->user_id = $user->id;
                    $account->ref = $ref;
                    $account->color = "#e10a77";
                    if (isset($colors[$num])) {
                        $account->color = $colors[$num];
                    }
                    $account->icon = "fa-bank";
                    $account->name = $ref;
                    $account->rib = "-";
                    $account->position = count($accounts);
                    $account->needrefresh = true;
                    $account->save();
                    $accounts[$account->ref] = $account;
                    $num++;
                }
            }

            DB::transaction(function () use ($records, $accounts, $user, $rules, &$nbTransactions) {
                $occurrences = [];
                $balances = [];
                foreach ($records as $offset => $row) {
                    $accountRef = $row["accountLabel"] . "-" . $row["accountNum"];
                    if ($row["accountbalance"] !== "" && (!isset($balances[$accountRef])
                        || $row["dateOp"] > $balances[$accountRef]["date"])) {
                        $balances[$accountRef] = ["date" => $row["dateOp"],
                            "amount" => self::parseAmount($row["accountbalance"])];
                    }

                    $ref = self::getTransactionRef($row["dateOp"] . "-" . $row["label"] . "-" . $row["amount"]
                        . "-" . $row["supplierFound"]. "-" . $row["supplierFound"], $occurrences);
                    // The rules of the user win over the category of the bank
                    $category = CategoryRuleManager::getCategory($rules, $row["label"], $row["category"]);
                    $transaction = Transaction::where("ref", "=", $ref)->first();
                    if ($transaction) {
                        if ($transaction->category != $category
                            || $transaction->category_parent != $row["categoryParent"]) {
                            $transaction->category = $category;
                            $transaction->category_parent = $row["categoryParent"];
                            $transaction->save();
                            $nbTransactions++;
                        }
                    } else {
                        $transaction = new Transaction();
                        $transaction->account_id = $accounts[$row["accountLabel"] . "-" . $row["accountNum"]]->id;
                        $transaction->user_id = $user->id;
                        $transaction->ref = $ref;
                        $transaction->name = $row["label"];
                        $transaction->amount = self::parseAmount($row["amount"]);
                        $transaction->check_number = "-";
                        $transaction->note = $row["supplierFound"];
                        $transaction->category = $category;
                        $transaction->category_parent = $row["categoryParent"];
                        $transaction->created_at = Carbon::createFromFormat('!Y-m-d', $row["dateOp"]);
                        $transaction->save();
                        $nbTransactions++;

                        $account = $accounts[$row["accountLabel"] . "-" . $row["accountNum"]];
                        $account->needrefresh = true;
                        $account->save();
                    }
                }

                // The balance given by the bank becomes the reference amount of the account,
                // at the end of the day of its last transaction in the file
                foreach ($balances as $accountRef => $balance) {
                    $account = $accounts[$accountRef];
                    $createdAt = Carbon::createFromFormat('!Y-m-d', $balance["date"])->endOfDay()->startOfSecond();
                    $accountAmount = AccountAmount::where("account_id", "=", $account->id)
                        ->where("calculated", "=", false)
                        ->where("created_at", "=", $createdAt->toDateTimeString())
                        ->first() ?? new AccountAmount();
                    $accountAmount->account_id = $account->id;
                    $accountAmount->amount = $balance["amount"];
                    $accountAmount->created_at = $createdAt;
                    $accountAmount->calculated = false;
                    $accountAmount->save();

                    $account->needrefresh = true;
                    $account->save();
                }
            });

            $user->linxo_at = date("Y-m-d H:i:s");
            $user->save();

            return $nbTransactions;
        }
    }

    /**
     * Convert a french amount ("-1 234,56", with spaces or non-breaking spaces) to a float
     */
    public static function parseAmount(string $amount): float
    {
        $amount = str_replace([" ", "\u{00A0}", "\u{202F}"], "", $amount);
        return (float) str_replace(",", ".", $amount);
    }

    /**
     * Identical lines in the same file (ex: 2 coffees the same day) are different transactions:
     * the occurrence number is added to the ref, except for the first one to keep the old refs
     */
    private static function getTransactionRef(string $key, array &$occurrences): string
    {
        $occurrence = $occurrences[$key] ?? 0;
        $occurrences[$key] = $occurrence + 1;

        return md5($occurrence == 0 ? $key : $key . "-" . $occurrence);
    }
}
