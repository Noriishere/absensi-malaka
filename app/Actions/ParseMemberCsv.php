<?php

namespace App\Actions;

use App\Models\Division;
use App\Models\User;
use Illuminate\Support\Str;

class ParseMemberCsv
{
    /**
     * Parse and validate a CSV file of members into valid and invalid preview rows.
     *
     * @return array{
     *     valid: list<array{row: int, nim: string, name: string, entry_year: ?int, division_id: ?int, division_name: ?string, phone: ?string, email: ?string}>,
     *     invalid: list<array{row: int, nim: string, name: string, errors: list<string>}>,
     *     error: ?string
     * }
     */
    public function handle(string $filePath): array
    {
        $handle = fopen($filePath, 'r');

        if ($handle === false) {
            return ['valid' => [], 'invalid' => [], 'error' => 'File CSV tidak bisa dibaca.'];
        }

        try {
            $firstLine = fgets($handle);

            if ($firstLine === false) {
                return ['valid' => [], 'invalid' => [], 'error' => 'File CSV kosong.'];
            }

            $firstLine = ltrim($firstLine, "\xEF\xBB\xBF");
            $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

            rewind($handle);
            $rawHeaders = fgetcsv($handle, 0, $delimiter);

            if (! is_array($rawHeaders) || $rawHeaders === []) {
                return ['valid' => [], 'invalid' => [], 'error' => 'Header CSV tidak ditemukan.'];
            }

            $headers = array_map(function (?string $header): string {
                return Str::lower(trim(ltrim((string) $header, "\xEF\xBB\xBF")));
            }, $rawHeaders);

            if (! in_array('nim', $headers, true) || ! in_array('nama', $headers, true)) {
                return [
                    'valid' => [],
                    'invalid' => [],
                    'error' => 'Header CSV wajib memiliki kolom "nim" dan "nama". Unduh template untuk format yang benar.',
                ];
            }

            $divisionsByName = Division::query()
                ->get(['id', 'name'])
                ->mapWithKeys(fn (Division $division): array => [Str::lower(trim($division->name)) => $division]);

            $existingNims = User::query()
                ->pluck('nim')
                ->map(fn (string $nim): string => Str::lower(trim($nim)))
                ->flip()
                ->all();

            $existingEmails = User::query()
                ->whereNotNull('email')
                ->pluck('email')
                ->map(fn (string $email): string => Str::lower(trim($email)))
                ->flip()
                ->all();

            $seenNims = [];
            $seenEmails = [];
            $valid = [];
            $invalid = [];
            $rowNumber = 1;

            while (($rawRow = fgetcsv($handle, 0, $delimiter)) !== false) {
                $rowNumber++;

                if ($rawRow === [null] || collect($rawRow)->every(fn (?string $cell): bool => trim((string) $cell) === '')) {
                    continue;
                }

                $row = [];
                foreach ($headers as $index => $header) {
                    $row[$header] = trim((string) ($rawRow[$index] ?? ''));
                }

                $nim = $row['nim'] ?? '';
                $name = $row['nama'] ?? '';
                $entryYearRaw = $row['angkatan'] ?? '';
                $divisionRaw = $row['divisi'] ?? '';
                $phone = ($row['no_hp'] ?? '') !== '' ? $row['no_hp'] : null;
                $emailRaw = $row['email'] ?? '';
                $email = $emailRaw !== '' ? Str::lower($emailRaw) : null;

                $errors = [];

                if ($nim === '') {
                    $errors[] = 'NIM kosong';
                } elseif (mb_strlen($nim) > 32) {
                    $errors[] = 'NIM melebihi 32 karakter';
                } else {
                    $nimKey = Str::lower($nim);
                    if (isset($existingNims[$nimKey])) {
                        $errors[] = 'NIM sudah terdaftar';
                    } elseif (isset($seenNims[$nimKey])) {
                        $errors[] = 'NIM duplikat di dalam file';
                    }
                }

                if ($name === '') {
                    $errors[] = 'Nama kosong';
                } elseif (mb_strlen($name) > 255) {
                    $errors[] = 'Nama terlalu panjang';
                }

                $entryYear = null;
                if ($entryYearRaw !== '') {
                    if (! ctype_digit($entryYearRaw) || (int) $entryYearRaw < 2000 || (int) $entryYearRaw > 2100) {
                        $errors[] = 'Angkatan harus tahun 4 digit (2000-2100)';
                    } else {
                        $entryYear = (int) $entryYearRaw;
                    }
                }

                $divisionId = null;
                $divisionName = null;
                if ($divisionRaw !== '') {
                    $matchedDivision = $divisionsByName->get(Str::lower($divisionRaw));
                    if (! $matchedDivision instanceof Division) {
                        $errors[] = "Divisi \"{$divisionRaw}\" tidak ditemukan";
                    } else {
                        $divisionId = $matchedDivision->id;
                        $divisionName = $matchedDivision->name;
                    }
                }

                if ($phone !== null && ! preg_match('/^[0-9+\-\s]{1,32}$/', $phone)) {
                    $errors[] = 'Format no. HP tidak valid';
                }

                if ($email !== null) {
                    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $errors[] = 'Format email tidak valid';
                    } elseif (isset($existingEmails[$email])) {
                        $errors[] = 'Email sudah terdaftar';
                    } elseif (isset($seenEmails[$email])) {
                        $errors[] = 'Email duplikat di dalam file';
                    }
                }

                if ($errors !== []) {
                    $invalid[] = [
                        'row' => $rowNumber,
                        'nim' => $nim,
                        'name' => $name,
                        'errors' => $errors,
                    ];

                    continue;
                }

                $seenNims[Str::lower($nim)] = true;
                if ($email !== null) {
                    $seenEmails[$email] = true;
                }

                $valid[] = [
                    'row' => $rowNumber,
                    'nim' => $nim,
                    'name' => $name,
                    'entry_year' => $entryYear,
                    'division_id' => $divisionId,
                    'division_name' => $divisionName,
                    'phone' => $phone,
                    'email' => $email,
                ];
            }

            return ['valid' => $valid, 'invalid' => $invalid, 'error' => null];
        } finally {
            fclose($handle);
        }
    }
}
