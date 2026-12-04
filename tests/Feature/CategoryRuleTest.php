<?php

use App\Managers\AccountManager;
use App\Models\CategoryRule;
use App\Models\Transaction;
use App\Models\User;

beforeEach(function () {
    $this->user = (new User())->forceFill([
        'name' => 'Test', 'email' => 'rules@example.com', 'password' => 'secret', 'token' => 'token',
    ]);
    $this->user->save();
    $this->actingAs($this->user);
});

function importBoursoLines(string $lines): int
{
    $filename = tempnam(sys_get_temp_dir(), 'bourso');
    file_put_contents($filename, "dateOp;dateVal;label;category;categoryParent;supplierFound;amount;comment;"
        . "accountNum;accountLabel;accountbalance\n" . $lines);

    return AccountManager::importCsvFile($filename);
}

function importLinxoLines(string $lines): int
{
    $content = "Date\tLibellé\tCatégorie\tMontant\tNotes\tN° de chèque\tNom du compte\tNom de la connexion\n" . $lines;
    $filename = tempnam(sys_get_temp_dir(), 'linxo');
    file_put_contents($filename, mb_convert_encoding($content, 'UTF-16LE', 'UTF-8'));

    return AccountManager::importCsvFile($filename);
}

test('a rule moves the existing transactions and wins over the bank category at the next imports', function () {
    importBoursoLines("2026-02-20;2026-02-20;PRLV SEPA OPTEVEN SERVICES;Parking, péages, PV;Auto;;-30,68;;123;Compte;\n"
        . "2026-02-21;2026-02-21;PEAGE A10;Parking, péages, PV;Auto;;-12,00;;123;Compte;\n");

    $this->post('/category-rules', ['pattern' => 'opteven', 'category' => 'Assurances'])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(Transaction::where('name', 'like', '%OPTEVEN%')->value('category'))->toBe('Assurances')
        ->and(Transaction::where('name', 'PEAGE A10')->value('category'))->toBe('Parking, péages, PV');

    // The bank still gives its category: the rule is kept, for the old and the new transactions
    importBoursoLines("2026-02-20;2026-02-20;PRLV SEPA OPTEVEN SERVICES;Parking, péages, PV;Auto;;-30,68;;123;Compte;\n"
        . "2026-03-20;2026-03-20;PRLV SEPA OPTEVEN SERVICES;Parking, péages, PV;Auto;;-30,68;;123;Compte;\n");
    expect(Transaction::where('name', 'like', '%OPTEVEN%')->pluck('category')->unique()->all())->toBe(['Assurances'])
        ->and(Transaction::where('name', 'like', '%OPTEVEN%')->count())->toBe(2);

    importLinxoLines("20/04/2026\tOPTEVEN SERVICES\tParking, péages, PV\t-30,68\t\t\tCompte\tBanque\n");
    expect(Transaction::where('name', 'OPTEVEN SERVICES')->value('category'))->toBe('Assurances');
});

test('saving the same pattern again replaces the category of the rule', function () {
    $this->post('/category-rules', ['pattern' => 'OPTEVEN', 'category' => 'Auto']);
    $this->post('/category-rules', ['pattern' => 'OPTEVEN', 'category' => 'Assurances']);

    expect(CategoryRule::where('user_id', $this->user->id)->pluck('category')->all())->toBe(['Assurances']);
});

test('the rules of another user can not be deleted', function () {
    $other = (new User())->forceFill([
        'name' => 'Other', 'email' => 'other-rules@example.com', 'password' => 'secret', 'token' => 'token2',
    ]);
    $other->save();
    $rule = CategoryRule::create(['user_id' => $other->id, 'pattern' => 'EDF', 'category' => 'Energie']);

    $this->delete('/category-rules/' . $rule->id)->assertForbidden();
    expect(CategoryRule::find($rule->id))->not->toBeNull();

    $mine = CategoryRule::create(['user_id' => $this->user->id, 'pattern' => 'EDF', 'category' => 'Energie']);
    $this->delete('/category-rules/' . $mine->id)->assertRedirect();
    expect(CategoryRule::find($mine->id))->toBeNull();
});
