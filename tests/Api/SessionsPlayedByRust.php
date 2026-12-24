<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkSessionMotor;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * Every test of the parent class, its Cyberpunk sessions on the Rust engine — cyberpunk E12/4.1. The class fails without
 * the `engine` service, and fails too when none of its tests asked it anything.
 */
trait SessionsPlayedByRust
{
    private static ?AskedNativeEngine $rust = null;

    private static int $questions = 0;

    /** @var array{mixed, mixed} */
    private array $settingBefore;

    protected function setUp(): void
    {
        $this->settingBefore = SessionEngineSetting::read();
        SessionEngineSetting::requireTheService();
        SessionEngineSetting::set(CyberpunkSessionMotor::Rust);
        parent::setUp();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        SessionEngineSetting::restore($this->settingBefore);
        self::$questions += array_sum(self::$rust->asked ?? []);
        self::$rust = null;
    }

    public static function tearDownAfterClass(): void
    {
        parent::tearDownAfterClass();
        $questions = self::$questions;
        self::$questions = 0;
        if (0 === $questions) {
            throw new \LogicException(static::class . ' asked the Rust engine nothing: its sessions were played by PHP.');
        }
    }

    /** @param array<string, mixed> $options */
    protected static function bootKernel(array $options = []): KernelInterface
    {
        $kernel = parent::bootKernel($options);
        self::$rust = new AskedNativeEngine();
        static::getContainer()->set('cyberpunk.session.native_engine', self::$rust);

        return $kernel;
    }
}
