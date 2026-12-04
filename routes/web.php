<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\CategoryRuleController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\NotifyController;
use App\Http\Controllers\GroupController;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::id()){
        return redirect('dashboard');
    } else {
        $pictures = array_filter(glob(public_path('screenshots').'/*'), 'is_file');
        return view('welcome', compact('pictures'));
    }
});

Route::get('/notify', [NotifyController::class, 'index']);
Route::get('/calendar/{user_id}', [CalendarController::class,'show'])->name('calendars.show');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/users/{id}/togglePremium', [UserController::class, 'togglePremium'])->name('profile.togglePremium');
    Route::get('/users/{id}/toggleAdmin', [UserController::class, 'toggleAdmin'])->name('profile.toggleAdmin');
    Route::post('/users/linxo', [UserController::class, 'setLinxo'])->name('profile.setLinxo');
    Route::post('/users/bank/{field}', [UserController::class, 'setBankDate'])->name('profile.setBankDate');
    Route::get('/accounts/remove_amount', [AccountController::class, 'remove_amount'])->name('accounts.remove_amount');
    Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
    Route::post('/category-rules', [CategoryRuleController::class, 'store'])->name('category-rules.store');
    Route::delete('/category-rules/{categoryRule}', [CategoryRuleController::class, 'destroy'])->name('category-rules.destroy');
    Route::resource('/accounts', AccountController::class);
    Route::resource('/loans', LoanController::class);
    Route::post('/accounts/add_amount', [AccountController::class, 'add_amount'])->name('accounts.add_amount');
    Route::post('/accounts/add_csv', [AccountController::class, 'add_csv'])->name('accounts.add_csv');
    Route::resource('/categories', CategoryController::class);
    Route::resource('/calendars', CalendarController::class);
    Route::resource('/tasks', TaskController::class);
    Route::resource('/groups', GroupController::class);
    Route::post('/groups/addto/{groupId}', [GroupController::class, 'addto'])->name('groups.addto');
    Route::post('/groups/leave/{groupId}', [GroupController::class, 'leave'])->name('groups.leave');
    Route::resource('/users', UserController::class);
    Route::resource('/attachments', AttachmentController::class);
});

Route::get('/dashboard',  [UserController::class, 'dashboard'])->middleware(['auth', 'verified'])->name('dashboard');

Route::get('cron', function () {
    //Same code in routes/console.php scheduler
    $users = User::all();
    foreach ($users as $user){
        $user->sendReminders();
    }

    return Response()->json(["success"=>"ok"]);
});

require __DIR__.'/auth.php';
