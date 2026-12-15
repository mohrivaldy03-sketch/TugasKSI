<?php

namespace App\Console\Commands;

use App\Services\BlindIndex;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class EncryptSensitiveData extends Command
{
    protected $signature = 'db:encrypt-sensitive-data
        {--decrypt : Kembalikan data terenkripsi menjadi teks biasa (untuk rollback)}
        {--chunk=200 : Jumlah baris yang diproses per batch}';

    protected $description = 'Enkripsi data sensitif lama dan isi blind index email/telepon secara idempoten.';

    public function handle(): int
    {
        $decrypt = (bool) $this->option('decrypt');
        $chunk = max(1, (int) $this->option('chunk'));

        $this->info($decrypt
            ? 'Memulai dekripsi data sensitif (rollback)...'
            : 'Memulai enkripsi data sensitif...');

        $this->processUsers($chunk, $decrypt);
        $this->processTable('reports', ['description', 'address'], $chunk, $decrypt);
        $this->processTable('report_messages', ['message'], $chunk, $decrypt);
        $this->processTable('report_timelines', ['notes'], $chunk, $decrypt);
        $this->processTable('audit_unmask_logs', ['reason', 'ip_address', 'user_agent'], $chunk, $decrypt);
        $this->processTable('terms_acceptances', ['ip_address', 'user_agent'], $chunk, $decrypt);
        $this->processTable('activity_logs', ['actor_email', 'ip_address', 'user_agent'], $chunk, $decrypt);
        $this->rehashActivityLogs($chunk);

        $this->info('Selesai. Data sensitif diproses tanpa menampilkan isi data.');

        return self::SUCCESS;
    }

    protected function processUsers(int $chunk, bool $decrypt): void
    {
        $processed = 0;

        DB::table('users')
            ->select([
                'id',
                'email',
                'phone',
                'active_session_ip',
                'active_session_user_agent',
                'terms_accepted_ip',
            ])
            ->chunkById($chunk, function ($rows) use (&$processed, $decrypt) {
                foreach ($rows as $row) {
                    $email = $this->plainValue($row->email);
                    $phone = $this->plainValue($row->phone);

                    DB::table('users')->where('id', $row->id)->update([
                        'email'                     => $this->transformValue($row->email, $decrypt),
                        'email_hash'                => BlindIndex::email($email),
                        'phone'                     => $this->transformValue($row->phone, $decrypt),
                        'phone_hash'                => BlindIndex::phone($phone),
                        'active_session_ip'         => $this->transformValue($row->active_session_ip, $decrypt),
                        'active_session_user_agent' => $this->transformValue($row->active_session_user_agent, $decrypt),
                        'terms_accepted_ip'         => $this->transformValue($row->terms_accepted_ip, $decrypt),
                    ]);

                    $processed++;
                }
            });

        $this->line("users: {$processed} baris diproses.");
    }

    protected function processTable(string $table, array $columns, int $chunk, bool $decrypt): void
    {
        $processed = 0;
        $select = array_merge(['id'], $columns);

        DB::table($table)
            ->select($select)
            ->chunkById($chunk, function ($rows) use ($table, $columns, &$processed, $decrypt) {
                foreach ($rows as $row) {
                    $updates = [];

                    foreach ($columns as $column) {
                        $updates[$column] = $this->transformValue($row->{$column}, $decrypt);
                    }

                    DB::table($table)->where('id', $row->id)->update($updates);
                    $processed++;
                }
            });

        $this->line("{$table}: {$processed} baris diproses.");
    }

    protected function transformValue(?string $value, bool $decrypt): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }

        if ($decrypt) {
            try {
                return Crypt::decryptString($value);
            } catch (\Throwable) {
                return $value;
            }
        }

        try {
            Crypt::decryptString($value);

            return $value;
        } catch (\Throwable) {
            return Crypt::encryptString($value);
        }
    }

    protected function rehashActivityLogs(int $chunk): void
    {
        $processed = 0;

        DB::table('activity_logs')
            ->select(['id', 'actor_email', 'ip_address'])
            ->chunkById($chunk, function ($rows) use (&$processed) {
                foreach ($rows as $row) {
                    $email = $this->plainValue($row->actor_email);
                    $ip = $this->plainValue($row->ip_address);

                    DB::table('activity_logs')->where('id', $row->id)->update([
                        'actor_email_hash' => BlindIndex::email($email),
                        'ip_hash'          => BlindIndex::value($ip),
                    ]);

                    $processed++;
                }
            });

        $this->line("activity_logs: {$processed} baris hash diperbarui.");
    }

    protected function plainValue(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }

        try {
            return Crypt::decryptString($value);
        } catch (\Throwable) {
            return $value;
        }
    }
}
