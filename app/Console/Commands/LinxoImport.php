<?php

namespace App\Console\Commands;

use App\Managers\AccountManager;
use App\Models\User;
use App\Notifications\LinxoImportFailed;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

/**
 * Log in on linxo.com with the credentials saved on the user, download the history of the transactions
 * (the same csv file as the manual export) and import it.
 */
class LinxoImport extends Command
{
    protected $signature = 'linxo:import
                            {--user= : Only this user id}
                            {--headed : Show the browser (debug)}';

    protected $description = 'Download the Linxo history of the users and import it';

    public function handle(): int
    {
        $users = User::whereNotNull('linxo_login')
            ->whereNotNull('linxo_password')
            ->when($this->option('user'), fn ($query, $id) => $query->where('id', $id))
            ->get();

        $status = self::SUCCESS;
        foreach ($users as $user) {
            try {
                $nbTransactions = $this->importUser($user);
                $user->linxo_error = null;
                $user->save();
                $this->info("User {$user->id}: {$nbTransactions} new transactions");
            } catch (\Throwable $e) {
                $user->linxo_error = date("Y-m-d H:i:s") . " " . $e->getMessage();
                $user->save();
                Log::error("Linxo import of user {$user->id}: " . $e->getMessage());
                $this->error("User {$user->id}: " . $e->getMessage());
                $status = self::FAILURE;

                // Warn the user by mail (a mail problem must not stop the import of the other users)
                try {
                    $user->notify(new LinxoImportFailed($e->getMessage()));
                } catch (\Throwable $mailException) {
                    Log::error("Linxo import of user {$user->id}, mail not sent: " . $mailException->getMessage());
                }
            }
        }

        return $status;
    }

    private function importUser(User $user): int
    {
        $directory = storage_path('app/linxo/' . $user->id);
        File::deleteDirectory($directory);
        File::ensureDirectoryExists($directory);

        try {
            // The Chrome profile is kept, so Linxo sees the same device every day
            $profile = storage_path('app/linxo-profile/' . $user->id);
            $arguments = [config('services.linxo.node', 'node'), base_path('scripts/linxo-export.mjs'), $directory, $profile];
            if ($this->option('headed')) {
                $arguments[] = '--headed';
            }

            // The credentials go through the environment, not the command line (visible in the process list)
            $process = new Process($arguments, base_path(), [
                'LINXO_LOGIN' => $user->linxo_login,
                'LINXO_PASSWORD' => $user->linxo_password,
            ], null, 300);
            $process->run(function ($type, $buffer) {
                $this->getOutput()->write($buffer, false, $this->getOutput()::VERBOSITY_VERBOSE);
            });

            if (!$process->isSuccessful()) {
                throw new \RuntimeException(trim($process->getErrorOutput()) ?: 'Linxo export failed');
            }

            $filename = trim($process->getOutput());
            $filename = trim(substr($filename, strrpos("\n" . $filename, "\n")));
            if (!is_file($filename)) {
                throw new \RuntimeException("Linxo file not found: " . $filename);
            }

            return AccountManager::importCsvFile($filename, $user);
        } finally {
            File::deleteDirectory($directory);
        }
    }
}
