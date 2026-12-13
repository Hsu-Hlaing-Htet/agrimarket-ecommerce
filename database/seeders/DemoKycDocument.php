<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use RuntimeException;

/** Two-page, visibly synthetic front/back attachment; never a government ID replica. */
final class DemoKycDocument
{
    public static function bytes(string $name, string $nrc, int $revision): string
    {
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R 5 0 R] /Count 2 >>',
        ];
        foreach (['FRONT', 'BACK'] as $index => $side) {
            $contentId = $index === 0 ? 4 : 6;
            $objects[] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 7 0 R >> >> /Contents '.$contentId.' 0 R >>';
            $lines = [
                'AGRIMARKET - SYNTHETIC DEMO ONLY',
                'NRC '.$side.' - NOT A VALID IDENTITY DOCUMENT',
                'Applicant: '.$name,
                'Synthetic NRC: '.$nrc,
                'Submission revision: '.$revision,
                $side === 'FRONT' ? 'Front-side demonstration attachment' : 'Back-side demonstration attachment',
                'Fictional person. No government marks, signature or seals.',
                'For local KYC preview and review demonstrations only.',
            ];
            $stream = "BT /F1 12 Tf 45 775 Td 24 TL\n";
            foreach ($lines as $line) {
                $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $line);
                $stream .= '('.$escaped.") Tj T*\n";
            }
            $stream .= 'ET';
            $objects[] = '<< /Length '.strlen($stream).">>\nstream\n".$stream."\nendstream";
        }
        $objects[] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n".$object."\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 8\n0000000000 65535 f \n";
        foreach (array_slice($offsets, 1) as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf."trailer\n<< /Size 8 /Root 1 0 R >>\nstartxref\n".$xref."\n%%EOF\n";
    }

    public static function withUpload(User $farmer, int $revision, callable $callback): mixed
    {
        DemoAccounts::guard();
        $path = tempnam(sys_get_temp_dir(), 'agrimarket-demo-kyc-');
        if ($path === false) {
            throw new RuntimeException('Unable to create temporary synthetic KYC document.');
        }
        try {
            if (file_put_contents($path, self::bytes($farmer->full_name, $farmer->nrc, $revision)) === false) {
                throw new RuntimeException('Unable to write synthetic KYC document.');
            }

            return $callback(new UploadedFile($path, 'synthetic-nrc-front-back.pdf', 'application/pdf', null, true));
        } finally {
            unlink($path);
        }
    }
}
