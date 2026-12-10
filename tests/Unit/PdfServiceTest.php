<?php

namespace Tests\Unit;

use App\Support\PdfService;
use Tests\TestCase;

class PdfServiceTest extends TestCase
{
    public function test_it_renders_bangla_utf8_html_into_valid_pdf_binary(): void
    {
        $pdf = app(PdfService::class)->renderHtml(
            '<h1 style="font-family: notosansbengali;">আদর্শ বাংলা মাধ্যমিক বিদ্যালয় — রশিদ ৳ ১,৫০০.০০</h1>'
        );

        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertGreaterThan(1000, strlen($pdf));
    }
}
