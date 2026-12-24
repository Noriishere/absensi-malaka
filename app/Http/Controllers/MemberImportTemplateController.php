<?php

namespace App\Http\Controllers;

use Symfony\Component\HttpFoundation\StreamedResponse;

class MemberImportTemplateController extends Controller
{
    /**
     * Download an empty CSV template with expected headers for member import.
     */
    public function __invoke(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, ['nim', 'nama', 'angkatan', 'divisi', 'no_hp', 'email']);
            fputcsv($handle, ['2310631170001', 'Nama Anggota', '2023', '', '081234567890', 'anggota@example.com']);

            fclose($handle);
        }, 'template-anggota-malaka.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
