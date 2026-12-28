<?php

declare(strict_types=1);

use App\Helpers\HtmlSanitizer;

TestCase::run('Unit: HtmlSanitizer', static function (): void {
    // Tag aman dipertahankan
    $safe = '<h2>Judul</h2><p>Halo <strong>dunia</strong> dan <em>bumi</em>.</p><ul><li>Satu</li></ul>';
    $cleaned = HtmlSanitizer::clean($safe);
    TestCase::assertContains('<h2>Judul</h2>', $cleaned, 'Tag h2 aman dipertahankan');
    TestCase::assertContains('<strong>dunia</strong>', $cleaned, 'Tag strong aman dipertahankan');
    TestCase::assertContains('<li>Satu</li>', $cleaned, 'Tag list aman dipertahankan');

    // Script & kontennya dibuang
    $xssScript = '<p>Aman</p><script>alert(1)</script><p>Juga aman</p>';
    $cleanScript = HtmlSanitizer::clean($xssScript);
    TestCase::assertNotContains('<script', $cleanScript, 'Tag script dihapus');
    TestCase::assertNotContains('alert(1)', $cleanScript, 'Isi tag script dihapus');
    TestCase::assertContains('<p>Aman</p>', $cleanScript, 'Paragraf aman tetap ada');

    // Event handler on* & style dihapus
    $xssAttr = '<p onclick="evil()" style="color:red">Teks</p><img src="/assets/img/modules/3r.svg" onerror="evil()" alt="3R">';
    $cleanAttr = HtmlSanitizer::clean($xssAttr);
    TestCase::assertNotContains('onclick', $cleanAttr, 'Atribut onclick dihapus');
    TestCase::assertNotContains('onerror', $cleanAttr, 'Atribut onerror dihapus');
    TestCase::assertNotContains('style=', $cleanAttr, 'Atribut style dihapus');
    TestCase::assertContains('src="/assets/img/modules/3r.svg"', $cleanAttr, 'Src gambar relatif aman dipertahankan');

    // Skema javascript: dan data: dihapus
    $xssUrl = '<a href="javascript:alert(1)">Klik</a><img src="data:image/svg+xml,<svg></svg>" alt="x">';
    $cleanUrl = HtmlSanitizer::clean($xssUrl);
    TestCase::assertNotContains('javascript:', $cleanUrl, 'URL javascript: dihapus');
    TestCase::assertNotContains('data:', $cleanUrl, 'URL data: dihapus');

    // iframe/object/form dibuang
    $badTags = '<iframe src="https://evil.test"></iframe><form action="/hack"><input></form><p>OK</p>';
    $cleanBad = HtmlSanitizer::clean($badTags);
    TestCase::assertNotContains('<iframe', $cleanBad, 'Tag iframe dihapus');
    TestCase::assertNotContains('<form', $cleanBad, 'Tag form dihapus');
    TestCase::assertContains('OK', $cleanBad, 'Konten aman tetap ada');
});
