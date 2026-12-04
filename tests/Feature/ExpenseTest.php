<?php

use App\Managers\ExpenseManager;
use App\Models\Account;
use App\Models\Transaction;
use App\Models\User;

beforeEach(function () {
    $this->user = (new User())->forceFill([
        'name' => 'Test', 'email' => 'expenses@example.com', 'password' => 'secret', 'token' => 'token',
    ]);
    $this->user->save();
    $this->actingAs($this->user);

    $this->account = expenseAccount($this->user, 'Courant');
});

function expenseAccount(User $user, string $name, bool $active = true): Account
{
    $account = new Account(['name' => $name, 'icon' => 'fa-bank', 'position' => 0, 'color' => '#000000',
        'user_id' => $user->id, 'rib' => '-', 'active' => $active ? 1 : 0]);
    $account->ref = $name;
    $account->needrefresh = false;
    $account->save();

    return $account;
}

function expense(Account $account, string $date, float $amount, string $category,
                 ?string $parent = null, string $name = 'test'): void
{
    $transaction = new Transaction();
    $transaction->account_id = $account->id;
    $transaction->user_id = $account->user_id;
    $transaction->ref = uniqid('', true);
    $transaction->name = $name;
    $transaction->note = '';
    $transaction->check_number = '-';
    $transaction->category = $category;
    $transaction->category_parent = $parent;
    $transaction->amount = $amount;
    $transaction->created_at = $date;
    $transaction->save();
}

test('expenses are totalled by category and by year, without incomes and internal transfers', function () {
    expense($this->account, '2025-03-10', -100, 'Courses', 'Alimentation');
    expense($this->account, '2025-07-02', -50.5, 'Courses', 'Alimentation');
    expense($this->account, '2026-01-15', -120, 'Courses', 'Alimentation');
    expense($this->account, '2026-02-01', -30, 'Restaurant', 'Alimentation');
    expense($this->account, '2026-02-01', 2500, 'Salaire');
    expense($this->account, '2026-02-03', -400, 'Virements internes');
    expense($this->account, '2026-02-04', -200, 'Epargne', 'Mouvements internes');

    $totals = ExpenseManager::getYearlyTotals($this->user, [$this->account->id], ExpenseManager::GROUP_CATEGORY);

    expect($totals)->toEqual([
        'Courses' => [2025 => 150.5, 2026 => 120.0],
        'Restaurant' => [2026 => 30.0],
    ])->and(ExpenseManager::getYears($totals))->toBe([2026, 2025]);

    $parents = ExpenseManager::getYearlyTotals($this->user, [$this->account->id], ExpenseManager::GROUP_PARENT);
    expect($parents)->toEqual(['Alimentation' => [2025 => 150.5, 2026 => 150.0]]);
});

test('the rows of a year give the share, the previous year and the variation', function () {
    $rows = ExpenseManager::getYearRows([
        'Courses' => [2024 => 200.0, 2025 => 300.0],
        'Loisirs' => [2025 => 100.0],
        'Impots' => [2024 => 50.0],
    ], 2025);

    expect($rows)->toBe([
        ['category' => 'Courses', 'amount' => 300.0, 'share' => 75.0, 'average' => 25.0,
            'previous' => 200.0, 'variation' => 50.0],
        ['category' => 'Loisirs', 'amount' => 100.0, 'share' => 25.0, 'average' => 8.33,
            'previous' => 0, 'variation' => null],
        ['category' => 'Impots', 'amount' => 0, 'share' => 0.0, 'average' => 0.0,
            'previous' => 50.0, 'variation' => -100.0],
    ]);
});

test('the detail of a category gives its months for each year and its transactions', function () {
    expense($this->account, '2025-03-10', -100, 'Courses');
    expense($this->account, '2026-03-12', -40, 'Courses', null, 'Marché');
    expense($this->account, '2026-03-20', -60, 'Courses', null, 'Supermarché');
    expense($this->account, '2026-03-20', -10, 'Restaurant');

    $monthly = ExpenseManager::getMonthlyTotals($this->user, [$this->account->id], 'category', 'Courses');
    expect(array_keys($monthly))->toBe([2026, 2025])
        ->and($monthly[2026][3])->toBe(100.0)
        ->and($monthly[2025][3])->toBe(100.0)
        ->and($monthly[2026][4])->toBe(0.0);

    $transactions = ExpenseManager::getTransactions($this->user, [$this->account->id], 'category', 'Courses', 2026);
    expect($transactions->pluck('name')->all())->toBe(['Supermarché', 'Marché'])
        ->and($transactions->first()->account_name)->toBe('Courant');
});

test('the page shows the expenses of the active accounts only, and of the user only', function () {
    $inactive = expenseAccount($this->user, 'Ancien', false);
    expense($this->account, '2026-05-01', -80, 'Courses');
    expense($inactive, '2026-05-01', -999, 'Voyage');

    $other = (new User())->forceFill([
        'name' => 'Other', 'email' => 'other@example.com', 'password' => 'secret', 'token' => 'token2',
    ]);
    $other->save();
    $otherAccount = expenseAccount($other, 'Autre');
    expense($otherAccount, '2026-05-01', -777, 'Bijoux');

    $this->get('/expenses?category=Courses&year=2026')
        ->assertOk()
        ->assertSee('Courses')
        // The inactive account is not counted (its category is only in the suggestions of the rules form)
        ->assertDontSee('999,00')
        ->assertDontSee('Bijoux');

    // An account of another user is ignored
    $this->get('/expenses?accounts[]=' . $otherAccount->id)
        ->assertOk()
        ->assertDontSee('Bijoux');

    $this->get('/expenses?accounts[]=' . $inactive->id)
        ->assertOk()
        ->assertSee('999,00');
});

test('a year not finished is compared with the previous year on the same period', function () {
    expense($this->account, '2025-02-10', -100, 'Courses');
    expense($this->account, '2025-03-06', -20, 'Courses');
    expense($this->account, '2025-09-10', -500, 'Courses');
    expense($this->account, '2026-01-10', -60, 'Courses');
    expense($this->account, '2026-03-06', -90, 'Courses');

    expect(ExpenseManager::getLastDate($this->user, [$this->account->id], 2026))->toBe('2026-03-06')
        ->and(ExpenseManager::getPeriodTotals($this->user, [$this->account->id], 'category', '2025-01-01', '2025-03-06'))
        ->toEqual(['Courses' => 120.0]);

    $totals = ExpenseManager::getYearlyTotals($this->user, [$this->account->id], 'category');
    $rows = ExpenseManager::getYearRows($totals, 2026, ['Courses' => 120.0], 3);
    expect($rows[0]['previous'])->toBe(120.0)
        ->and($rows[0]['variation'])->toBe(25.0)
        ->and($rows[0]['average'])->toBe(50.0);
});
