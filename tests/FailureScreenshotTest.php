<?php

/*
 * This file is part of the Panther project.
 *
 * (c) Kévin Dunglas <kevin@dunglas.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Symfony\Component\Panther\Tests;

use Facebook\WebDriver\WebDriver;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Panther\Client;
use Symfony\Component\Panther\ProcessManager\BrowserManagerInterface;
use Symfony\Component\Panther\ServerExtensionLegacy;

class FailureScreenshotTest extends TestCase
{
    #[DataProvider('provideTestNames')]
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    /**
     * @dataProvider provideTestNames
     *
     * @runInSeparateProcess
     *
     * @preserveGlobalState disabled
     */
    public function testFailureScreenshotUsesAPortableFilename(
        string $testName,
        string $expectedFilename,
    ): void {
        $_SERVER['PANTHER_ERROR_SCREENSHOT_DIR'] = 'screenshots';
        $driver = $this->createMock(WebDriver::class);
        $driver->expects(self::once())->method('takeScreenshot')->with(self::matchesRegularExpression(
            '~^screenshots/[0-9_-]+_failure_'.preg_quote($expectedFilename, '~').'-0\.png$~'
        ))->willReturn('');
        $manager = $this->createStub(BrowserManagerInterface::class);
        $manager->method('start')->willReturn($driver);

        $extension = new ServerExtensionLegacy();
        $extension->executeBeforeFirstTest();
        ServerExtensionLegacy::registerClient(new Client($manager));
        ServerExtensionLegacy::takeScreenshots('failure', $testName);
    }

    public static function provideTestNames(): iterable
    {
        yield 'plain test' => ['Tests\\Example::testDate', 'Tests-Example__testDate'];
        yield 'named data set' => ['Tests\\Example::testDate with data set "12/31"', 'Tests-Example__testDate with data set _12-31_'];
        yield 'reserved characters' => ["<a>|b*c?d\r\n\t", '_a__b_c_d___'];
    }
}
