<?php

use App\Managers\AccountManager;
use App\Managers\LoanManager;
use App\Models\Account;
use App\Models\AccountAmount;
use App\Models\Loan;
use App\Models\LoanAmount;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;

beforeEach(function () {
    $this->user = (new User())->forceFill([
        'name' => 'Test', 'email' => 'test@example.com', 'password' => 'secret', 'token' => 'token',
    ]);
    $this->user->save();
    $this->actingAs($this->user);
});

function createAccount(User $user, string $ref = 'account'): Account
{
    $account = new Account(['name' => $ref, 'icon' => 'fa-bank', 'position' => 0, 'color' => '#000000',
        'user_id' => $user->id, 'rib' => '-', 'active' => 1]);
    $account->ref = $ref;
    $account->needrefresh = true;
    $account->save();

    return $account;
}

function createTransaction(Account $account, string $date, float $amount, string $category = 'Divers',
                           ?string $categoryParent = null): void
{
    $transaction = new Transaction();
    $transaction->account_id = $account->id;
    $transaction->user_id = $account->user_id;
    $transaction->ref = uniqid('', true);
    $transaction->name = 'test';
    $transaction->note = '';
    $transaction->check_number = '-';
    $transaction->category = $category;
    $transaction->category_parent = $categoryParent;
    $transaction->amount = $amount;
    $transaction->created_at = $date;
    $transaction->save();
}

function importBourso(string $lines): int
{
    $filename = tempnam(sys_get_temp_dir(), 'bourso');
    file_put_contents($filename, "dateOp;dateVal;label;category;categoryParent;supplierFound;amount;comment;"
        . "accountNum;accountLabel;accountbalance\n" . $lines);

    return AccountManager::importCsvFile($filename);
}

test('amounts are parsed with thousands separators', function () {
    expect(AccountManager::parseAmount('-1 250,00'))->toBe(-1250.0)
        ->and(AccountManager::parseAmount("12\u{00A0}345,67"))->toBe(12345.67)
        ->and(AccountManager::parseAmount("-1\u{202F}000,5"))->toBe(-1000.5)
        ->and(AccountManager::parseAmount('-2,50'))->toBe(-2.5);
});

test('bourso import keeps identical transactions, parses amounts and sets the balance', function () {
    $lines = "2026-10-01;2026-10-01;\"CB CAFE\";\"Restaurants\";\"Loisirs\";\"cafe\";-2,50;;\"0001\";\"Bourso\";\"1 234,56\"\n"
        . "2026-10-01;2026-10-01;\"CB CAFE\";\"Restaurants\";\"Loisirs\";\"cafe\";-2,50;;\"0001\";\"Bourso\";\"1 234,56\"\n"
        . "2026-10-02;2026-10-02;\"LOYER\";\"Loyer\";\"Logement\";\"\";\"-1 250,00\";;\"0001\";\"Bourso\";\"1 234,56\"\n";

    expect(importBourso($lines))->toBe(3)
        ->and((float) Transaction::sum('amount'))->toBe(-1255.0)
        ->and(Transaction::where('category_parent', 'Logement')->first()->created_at->format('Y-m-d H:i:s'))
        ->toBe('2026-10-02 00:00:00');

    $balance = AccountAmount::where('calculated', false)->get();
    expect($balance)->toHaveCount(1)
        ->and($balance->first()->amount)->toBe(1234.56)
        ->and($balance->first()->created_at->format('Y-m-d H:i:s'))->toBe('2026-10-02 23:59:59');

    // Importing the same file again changes nothing
    expect(importBourso($lines))->toBe(0)
        ->and(Transaction::count())->toBe(3)
        ->and(AccountAmount::where('calculated', false)->count())->toBe(1);
});

test('monthly balances are the balances at the end of each month', function () {
    $account = createAccount($this->user);
    createTransaction($account, '2026-01-10 00:00:00', -100);
    createTransaction($account, '2026-02-10 00:00:00', -200);
    createTransaction($account, '2026-03-05 00:00:00', -300);
    createTransaction($account, '2026-03-20 00:00:00', -400);
    createTransaction($account, '2026-04-10 00:00:00', -50);
    $amount = new AccountAmount();
    $amount->account_id = $account->id;
    $amount->amount = 1000;
    $amount->calculated = false;
    $amount->created_at = '2026-03-15 12:00:00';
    $amount->save();

    $total = $account->refreshAmount(Transaction::orderBy('created_at')->first());

    $months = $account->amountsGraph->mapWithKeys(fn ($amount) => [$amount->created_at->format('Y-m') => $amount->amount]);
    expect($total)->toBe(550.0)
        ->and($months->take(5)->all())->toBe([
            '2026-01' => 1500.0,
            '2026-02' => 1300.0,
            '2026-03' => 600.0,
            '2026-04' => 550.0,
            '2026-05' => 550.0,
        ])
        ->and($months->keys()->last())->toBe(Carbon::now()->addMonthNoOverflow()->format('Y-m'));
});

test('all accounts have the same months on the graph', function () {
    $first = createAccount($this->user, 'first');
    $second = createAccount($this->user, 'second');
    createTransaction($first, '2026-01-10 00:00:00', -100);
    createTransaction($second, '2026-06-10 00:00:00', -100);
    $amount = new AccountAmount();
    $amount->account_id = $first->id;
    $amount->amount = 1000;
    $amount->calculated = false;
    $amount->created_at = '2026-03-15 12:00:00';
    $amount->save();

    $this->get('/accounts')->assertOk();

    expect($second->amountsGraph)->not->toBeEmpty()
        ->and($first->amountsGraph->pluck('created_at')->map->format('Y-m')->all())
        ->toBe($second->amountsGraph->pluck('created_at')->map->format('Y-m')->all());
});

test('budget charts only show expenses without internal transfers', function () {
    $account = createAccount($this->user);
    $date = Carbon::now()->subDays(5)->toDateTimeString();
    createTransaction($account, $date, 3000, 'Salaire');
    createTransaction($account, $date, -500, 'Virement', 'Mouvements internes');
    createTransaction($account, $date, -600, 'Loyer');
    createTransaction($account, $date, -300, 'Courses');
    createTransaction($account, $date, -100, 'Loisirs');

    $charts = AccountManager::getAllCharts($this->user->accounts());

    expect($charts['monthly']['labels'])->toBe(['Courses (300 €)', 'Loisirs (100 €)', 'Loyer (600 €)'])
        ->and($charts['monthly']['datasets'])->toBe([30.0, 10.0, 60.0]);
});

test('loan amounts are recalculated without duplicates', function () {
    createAccount($this->user, 'other');
    $account = createAccount($this->user);
    $loan = new Loan(['name' => 'Prêt', 'icon' => 'fa-home', 'color' => '#000000', 'ref' => 'ECHEANCE PRET',
        'amount' => 10000, 'from' => '2026-01-01', 'account_id' => $account->id, 'user_id' => $this->user->id]);
    $loan->save();
    expect($loan->id)->not->toBe($loan->account_id);
    createTransaction($account, '2026-01-05 00:00:00', -500);
    Transaction::latest('id')->first()->forceFill(['name' => 'ECHEANCE PRET 01'])->save();
    createTransaction($account, '2026-02-05 00:00:00', -500);
    Transaction::latest('id')->first()->forceFill(['name' => 'ECHEANCE PRET 02'])->save();

    // No reference amount on the account: the loan must be recalculated anyway
    $account->refreshAmount(Transaction::orderBy('created_at')->first());
    $account->refreshAmount(Transaction::orderBy('created_at')->first());

    $months = Carbon::parse('2026-01-01')->diffInMonths(Carbon::now()->startOfMonth()) + 1;
    expect(LoanAmount::where('loan_id', $loan->id)->count())->toBe((int) $months)
        ->and($loan->fresh()->amount_now)->toBe(9000.0)
        ->and(array_slice(LoanManager::getDatasets($loan->fresh())['data'], 0, 3))->toBe([9500.0, 9000.0, 9000.0]);
});
