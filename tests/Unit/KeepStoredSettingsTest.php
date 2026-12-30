<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Tests\Unit;

use Aboarken\Component\Sitemanager\Administrator\Service\Actions\AbstractActions;
use PHPUnit\Framework\TestCase;

/**
 * Saving an item keeps the settings other extensions store in it.
 */
final class KeepStoredSettingsTest extends TestCase
{
    public function testStoredSettingsTheFormDoesNotKnowAreKept(): void
    {
        $before  = ['id' => 5, 'title' => 'Dashboard', 'params' => ['show_search' => '1', 'layout_x' => '{"width":600}', 'page_title' => '0']];
        $changes = ['params' => ['show_search' => '0']];
        $valid   = ['id' => 5, 'title' => 'Dashboard', 'params' => ['show_search' => '0']];

        $out = AbstractActions::keepStoredSettings($valid, $before, $changes);

        self::assertSame(['show_search' => '0', 'layout_x' => '{"width":600}', 'page_title' => '0'], $out['params']);
        self::assertSame('Dashboard', $out['title']);
    }

    public function testAStoredSettingTheRequestNamesIsChanged(): void
    {
        $before  = ['params' => ['unknown' => 'old', 'other' => 'same']];
        $changes = ['params' => ['unknown' => 'new']];

        self::assertSame(
            ['unknown' => 'new', 'other' => 'same'],
            AbstractActions::keepStoredSettings(['params' => []], $before, $changes)['params']
        );
    }

    public function testASettingThatIsNeitherStoredNorKnownStaysOut(): void
    {
        // New settings must pass Joomla's form
        $out = AbstractActions::keepStoredSettings(['params' => []], ['params' => ['a' => '1']], ['params' => ['brand_new' => 'x']]);

        self::assertSame(['a' => '1'], $out['params']);
    }

    public function testStoredSettingsAsJsonTextAndOtherFields(): void
    {
        $before = ['params' => '{"a":"1","extra":"x"}', 'attribs' => ['k' => 'v'], 'metadata' => ''];
        $out    = AbstractActions::keepStoredSettings(['params' => ['a' => '2'], 'attribs' => [], 'metadata' => ['robots' => '']], $before, []);

        self::assertSame(['a' => '2', 'extra' => 'x'], $out['params']);
        self::assertSame(['k' => 'v'], $out['attribs']);
        self::assertSame(['robots' => ''], $out['metadata']);
    }

    public function testNewItemsAndMissingFieldsAreLeftAlone(): void
    {
        self::assertSame(['params' => ['a' => '1']], AbstractActions::keepStoredSettings(['params' => ['a' => '1']], null, []));
        self::assertSame(['title' => 'x'], AbstractActions::keepStoredSettings(['title' => 'x'], ['params' => ['a' => '1']], []));
        self::assertSame(['params' => 'text'], AbstractActions::keepStoredSettings(['params' => 'text'], ['params' => ['a' => '1']], []));
    }

    public function testAFormWithoutTheFieldStillTakesChangesToStoredSettings(): void
    {
        // A template framework's style: the form has no params at all, so the filter returns none
        $before = ['params' => ['logo_height' => '97', 'h1_font' => '{"fontSize":"72px"}']];
        $out    = AbstractActions::keepStoredSettings(['title' => 'x'], $before, ['params' => ['logo_height' => '50', 'brand_new' => 'y']]);

        self::assertSame(['logo_height' => '50', 'h1_font' => '{"fontSize":"72px"}'], $out['params']);

        // Nothing stored is named: the field stays out, as before
        self::assertSame(['title' => 'x'], AbstractActions::keepStoredSettings(['title' => 'x'], $before, ['params' => ['brand_new' => 'y']]));
    }
}
