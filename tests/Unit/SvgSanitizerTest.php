<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Tests\Unit;

use Aboarken\Component\Sitemanager\Administrator\Service\ApiException;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\SvgSanitizer;
use PHPUnit\Framework\TestCase;

final class SvgSanitizerTest extends TestCase
{
    private function clean(string $body, string $extraNs = ''): string
    {
        $s = new SvgSanitizer();

        return $s->clean('<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"' . $extraNs . '>' . $body . '</svg>');
    }

    public function testKeepsHarmlessContent(): void
    {
        $out = $this->clean('<g id="a"><rect width="10" height="10" fill="url(#grad)"/><use xlink:href="#a"/></g><linearGradient id="grad"><stop offset="0"/></linearGradient>');
        self::assertStringContainsString('<rect', $out);
        self::assertStringContainsString('url(#grad)', $out);
        self::assertStringContainsString('xlink:href="#a"', $out);
    }

    public function testRemovesScripts(): void
    {
        $s   = new SvgSanitizer();
        $out = $s->clean('<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script><rect/></svg>');
        self::assertStringNotContainsString('script', $out);
        self::assertStringNotContainsString('alert', $out);
        self::assertGreaterThan(0, $s->removed);
    }

    public function testRemovesEventHandlers(): void
    {
        $out = (new SvgSanitizer())->clean('<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><rect onclick="x()" onMouseOver="y()" width="1"/></svg>');
        self::assertStringNotContainsStringIgnoringCase('onload', $out);
        self::assertStringNotContainsStringIgnoringCase('onclick', $out);
        self::assertStringNotContainsStringIgnoringCase('onmouseover', $out);
        self::assertStringContainsString('width="1"', $out);
    }

    public function testRemovesExternalReferencesAndJavascriptUrls(): void
    {
        $out = $this->clean('<a href="javascript:alert(1)"><text>x</text></a><use xlink:href="https://evil.example/x.svg#a"/><image href="http://evil.example/x.png"/><image href="data:image/png;base64,iVBORw0KGgo="/>');
        self::assertStringNotContainsString('javascript', $out);
        self::assertStringNotContainsString('evil.example', $out);
        self::assertStringContainsString('data:image/png;base64', $out);
    }

    public function testRemovesForeignObjectAndUnknownElements(): void
    {
        $out = $this->clean('<foreignObject><div xmlns="http://www.w3.org/1999/xhtml"><iframe src="x"></iframe></div></foreignObject><iframe/><rect/>');
        self::assertStringNotContainsString('foreignObject', $out);
        self::assertStringNotContainsString('iframe', $out);
        self::assertStringContainsString('<rect', $out);
    }

    public function testCleansStyles(): void
    {
        $out = $this->clean('<style>@import url(https://evil.example/x.css); rect { fill: url(https://evil.example/a); stroke: url(#ok); }</style><rect style="background:url(http://evil.example/b); fill: red; behavior: expression(alert(1))"/>');
        self::assertStringNotContainsString('evil.example', $out);
        self::assertStringNotContainsString('@import', $out);
        self::assertStringNotContainsString('expression', $out);
        self::assertStringContainsString('url(#ok)', $out);
        self::assertStringContainsString('fill: red', $out);
    }

    public function testRemovesExternalUrlInPresentationAttribute(): void
    {
        $out = $this->clean('<rect fill="url(https://evil.example/p)" filter="url(#f)"/>');
        self::assertStringNotContainsString('evil.example', $out);
        self::assertStringContainsString('url(#f)', $out);
    }

    public function testRemovesProcessingInstructions(): void
    {
        $out = (new SvgSanitizer())->clean('<?xml version="1.0"?><?xml-stylesheet href="https://evil.example/x.xsl"?><svg xmlns="http://www.w3.org/2000/svg"><rect/></svg>');
        self::assertStringNotContainsString('xml-stylesheet', $out);
    }

    public function testRejectsDoctypeAndEntities(): void
    {
        foreach (
            [
            '<!DOCTYPE svg [<!ENTITY xxe SYSTEM "file:///etc/passwd">]><svg xmlns="http://www.w3.org/2000/svg"><text>&xxe;</text></svg>',
            '<!doctype svg><svg xmlns="http://www.w3.org/2000/svg"/>',
            ] as $svg
        ) {
            try {
                (new SvgSanitizer())->clean($svg);
                self::fail('DOCTYPE accepted');
            } catch (ApiException $e) {
                self::assertSame('svg_invalid', $e->errorCode);
            }
        }
    }

    public function testRejectsNonSvg(): void
    {
        $this->expectException(ApiException::class);
        (new SvgSanitizer())->clean('<html><body/></html>');
    }

    public function testRejectsBrokenXml(): void
    {
        $this->expectException(ApiException::class);
        (new SvgSanitizer())->clean('<svg xmlns="http://www.w3.org/2000/svg"><rect></svg>');
    }
}
