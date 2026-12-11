<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;

class PdfService
{
    /**
     * Render a Blade view or HTML string into a Bangla-capable PDF binary.
     *
     * @param  array<string, mixed>  $options
     */
    public function renderHtml(string $html, array $options = []): string
    {
        $tempDir = storage_path('app/mpdf');
        if (! File::exists($tempDir)) {
            File::makeDirectory($tempDir, 0755, true);
        }

        $defaultConfig = (new ConfigVariables)->getDefaults();
        $fontDirs = $defaultConfig['fontDir'];

        $defaultFontConfig = (new FontVariables)->getDefaults();
        $fontData = $defaultFontConfig['fontdata'];

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => $options['format'] ?? 'A4',
            'orientation' => $options['orientation'] ?? 'P',
            'margin_left' => $options['margin_left'] ?? 12,
            'margin_right' => $options['margin_right'] ?? 12,
            'margin_top' => $options['margin_top'] ?? 12,
            'margin_bottom' => $options['margin_bottom'] ?? 12,
            'tempDir' => $tempDir,
            'fontDir' => array_merge($fontDirs, [resource_path('fonts')]),
            'fontdata' => $fontData + [
                'notosansbengali' => [
                    'R' => 'NotoSansBengali-Regular.ttf',
                    'B' => 'NotoSansBengali-Bold.ttf',
                    'useOTL' => 0xFF,
                ],
                'hindsiliguri' => [
                    'R' => 'HindSiliguri-Regular.ttf',
                    'B' => 'HindSiliguri-Bold.ttf',
                    'useOTL' => 0xFF,
                ],
            ],
            'default_font' => $options['default_font'] ?? 'notosansbengali',
            'autoScriptToLang' => $options['autoScriptToLang'] ?? true,
            'autoLangToFont' => $options['autoLangToFont'] ?? true,
        ]);

        if (! empty($options['watermark_image']) && is_file((string) $options['watermark_image'])) {
            $mpdf->SetWatermarkImage(
                (string) $options['watermark_image'],
                (float) ($options['watermark_alpha'] ?? 0.08),
                $options['watermark_size'] ?? [92, 92],
                $options['watermark_position'] ?? 'P',
            );
            $mpdf->showWatermarkImage = true;
            $mpdf->watermarkImgBehind = true;
        }

        $mpdf->WriteHTML($html);

        return $mpdf->Output('', 'S');
    }

    /**
     * Render a Blade template into PDF binary output.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $options
     */
    public function renderView(string $view, array $data = [], array $options = []): string
    {
        $html = view($view, $data)->render();

        return $this->renderHtml($html, $options);
    }
}
