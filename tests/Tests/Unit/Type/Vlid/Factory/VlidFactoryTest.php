<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Type\Vlid\Factory;

use DateTime;
use DateTimeInterface;
use Exception;
use InvalidArgumentException;
use Override;
<<<<<<< HEAD
use Valkyrja\Tests\Fixtures\Type\Ulid\Trait\MaxRandomBytesTrait;
use Valkyrja\Tests\Fixtures\Type\Ulid\Trait\UlidAssertionsTrait;
=======
use PHPUnit\Framework\Attributes\DataProvider;
>>>>>>> 455319104 ([Type] fix: Give a VLID from a date the same time scale as one from the current time (#1649))
use Valkyrja\Tests\Fixtures\Type\Vlid\VlidFactoryFixture;
use Valkyrja\Tests\Unit\Type\Vlid\Factory\Abstract\VlidTestCase;
use Valkyrja\Type\Ulid\Factory\UlidFactory;
use Valkyrja\Type\Vlid\Enum\Version;
use Valkyrja\Type\Vlid\Factory\VlidFactory;
use Valkyrja\Type\Vlid\Factory\VlidV1Factory;
use Valkyrja\Type\Vlid\Factory\VlidV2Factory;
use Valkyrja\Type\Vlid\Factory\VlidV3Factory;
use Valkyrja\Type\Vlid\Factory\VlidV4Factory;
use Valkyrja\Type\Vlid\Throwable\Exception\InvalidVlidException;

<<<<<<< HEAD
use function str_repeat;
use function strlen;
use function strtolower;
use function strtoupper;
use function substr;
use function time;

final class VlidFactoryTest extends VlidTestCase
{
    use UlidAssertionsTrait;
=======
use function strcmp;
use function strlen;
use function substr;

final class VlidFactoryTest extends VlidTestCase
{
    /**
     * @return array<string, array{class-string<VlidFactory>}>
     */
    public static function factories(): array
    {
        return [
            'default' => [VlidFactory::class],
            'v1'      => [VlidV1Factory::class],
            'v2'      => [VlidV2Factory::class],
            'v3'      => [VlidV3Factory::class],
            'v4'      => [VlidV4Factory::class],
        ];
    }
>>>>>>> 455319104 ([Type] fix: Give a VLID from a date the same time scale as one from the current time (#1649))

    #[Override]
    protected function setUp(): void
    {
        VlidFactoryFixture::reset();
    }

    #[Override]
    protected function tearDown(): void
    {
        VlidFactoryFixture::reset();
        parent::tearDown();
    }

    /**
     * @param class-string<VlidFactory> $factory The factory
     *
     * @throws Exception
     */
    #[DataProvider('factories')]
    public function testAnIdOfAnotherVersionDoesNotKeepTheFutureTime(string $factory): void
    {
        $future = $factory::generate(new DateTime('+1 minute'));
        VlidFactory::generate();
        $current = $factory::generate();

        self::assertLessThan(0, strcmp($current, $future));
    }

    /**
     * @throws Exception
     */
    public function testAnIdFromTheCurrentTimeContinuesFromTheLastOne(): void
    {
        $time = '400000000000000000';
        VlidFactoryFixture::setTime($time);
        VlidFactoryFixture::setRandomBytes([1 => 1, 2 => 2, 3 => 3]);

        VlidFactoryFixture::generate();

        self::assertSame($time, VlidFactoryFixture::getStoredTime());
        self::assertSame([1 => 1, 2 => 2, 3 => 4], VlidFactoryFixture::getRandomBytes());
    }

    /**
     * @throws Exception
     */
    public function testARejectedDateDoesNotChangeTheNextId(): void
    {
        $time = '400000000000000000';
        VlidFactoryFixture::setTime($time);
        VlidFactoryFixture::setRandomBytes([1 => 1, 2 => 2, 3 => 3]);

        try {
            VlidFactoryFixture::generate(new DateTime('@92233720368'));
            self::fail('The date must be rejected.');
        } catch (InvalidArgumentException) {
            VlidFactoryFixture::generate();
        }

        self::assertSame($time, VlidFactoryFixture::getStoredTime());
    }

    /**
     * @throws Exception
     */
    public function testTheLastDateIsValid(): void
    {
        $dateTime = new DateTime('@92233720367.999999');

        self::assertTrue(VlidFactory::isValid(VlidFactory::generate($dateTime)));
    }

    /**
     * @throws Exception
     */
    public function testADateThatDoesNotFitThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The date must not be after October 7 of the year 4892.');

        VlidFactory::generate(new DateTime('@92233720368'));
    }

    public function testDefaultVersion(): void
    {
        self::assertSame(Version::V1, VlidFactory::VERSION);
    }

    /**
     * @throws Exception
     */
    public function testGenerate(): void
    {
        self::assertTrue(VlidFactory::isValid($vlid = VlidFactory::generate()));
        self::assertTrue(VlidFactory::isValid($lvlid = VlidFactory::generateLowerCase()));
        $this->ensureVersionInGeneratedString(Version::V1, $vlid);
        $this->ensureVersionInGeneratedString(Version::V1, $lvlid);
    }

    /**
     * @throws Exception
     */
    public function testGenerateToEnsureDefaultsToV1(): void
    {
        self::assertTrue(VlidV1Factory::isValid($vlid = VlidFactory::generate()));
        self::assertTrue(VlidV1Factory::isValid($lvlid = VlidFactory::generateLowerCase()));
        $this->ensureVersionInGeneratedString(Version::V1, $vlid);
        $this->ensureVersionInGeneratedString(Version::V1, $lvlid);
    }

    /**
     * @throws Exception
     */
    public function testV1(): void
    {
        self::assertTrue(VlidV1Factory::isValid($vlid = VlidFactory::v1()));
        self::assertTrue(VlidV1Factory::isValid($lvlid = VlidFactory::v1(lowerCase: true)));
        $this->ensureVersionInGeneratedString(Version::V1, $vlid);
        $this->ensureVersionInGeneratedString(Version::V1, $lvlid);
        self::assertTrue(VlidFactory::isValid($vlid));
        self::assertTrue(VlidFactory::isValid($lvlid));
    }

    /**
     * @throws Exception
     */
    public function testV2(): void
    {
        self::assertTrue(VlidV2Factory::isValid($vlid = VlidFactory::v2()));
        self::assertTrue(VlidV2Factory::isValid($lvlid = VlidFactory::v2(lowerCase: true)));
        $this->ensureVersionInGeneratedString(Version::V2, $vlid);
        $this->ensureVersionInGeneratedString(Version::V2, $lvlid);
        self::assertTrue(VlidFactory::isValid($vlid));
        self::assertTrue(VlidFactory::isValid($lvlid));
    }

    public function testV3(): void
    {
        self::assertTrue(VlidV3Factory::isValid($vlid = VlidFactory::v3()));
        self::assertTrue(VlidV3Factory::isValid($lvlid = VlidFactory::v3(lowerCase: true)));
        $this->ensureVersionInGeneratedString(Version::V3, $vlid);
        $this->ensureVersionInGeneratedString(Version::V3, $lvlid);
        self::assertTrue(VlidFactory::isValid($vlid));
        self::assertTrue(VlidFactory::isValid($lvlid));
    }

    public function testV4(): void
    {
        self::assertTrue(VlidV4Factory::isValid($vlid = VlidFactory::v4()));
        self::assertTrue(VlidV4Factory::isValid($lvlid = VlidFactory::v4(lowerCase: true)));
        $this->ensureVersionInGeneratedString(Version::V4, $vlid);
        $this->ensureVersionInGeneratedString(Version::V4, $lvlid);
        self::assertTrue(VlidFactory::isValid($vlid));
        self::assertTrue(VlidFactory::isValid($lvlid));
    }

    public function testTheVersionSetsTheLength(): void
    {
        $lengths = [1 => 12, 2 => 16, 3 => 8, 4 => 4];

        foreach ($lengths as $version => $versionLength) {
            foreach ($lengths as $length) {
                $vlid = '04YHJMN6F5XHM' . $version . str_repeat('Z', $length);

                self::assertSame($length === $versionLength, VlidFactory::isValid($vlid));
            }
        }
    }

    public function testNotValidException(): void
    {
        $vlid = 'test';

        $this->expectException(InvalidVlidException::class);
        $this->expectExceptionMessage("Invalid VLID $vlid provided.");

        VlidFactory::validate($vlid);
    }

    public function testGetTimeFromDateTimeHasTheScaleOfTheCurrentTime(): void
    {
        $dateTime = new DateTime('2024-01-15 12:30:45.123456 UTC');

        self::assertSame('170532184512345600', VlidFactoryFixture::testGetTimeFromDateTime($dateTime));

        VlidFactoryFixture::generate();

        self::assertSame(18, strlen(VlidFactoryFixture::getStoredTime()));
    }

    /**
     * Test areAllRandomBytesMax returns correct values (line 153).
     * Note: Vlid has only 3 random bytes instead of 4 like Ulid.
     */
    public function testAreAllRandomBytesMax(): void
    {
        // Test with non-max bytes
        VlidFactoryFixture::setRandomBytes([
            1 => 100,
            2 => 200,
            3 => 300,
        ]);

        self::assertFalse(VlidFactoryFixture::testAreAllRandomBytesMax());

        // Test with all max bytes (Vlid uses 3 random bytes)
        VlidFactoryFixture::setRandomBytes([
            1 => UlidFactory::MAX_PART,
            2 => UlidFactory::MAX_PART,
            3 => UlidFactory::MAX_PART,
        ]);

        self::assertTrue(VlidFactoryFixture::testAreAllRandomBytesMax());
    }

    /**
     * Test that generate handles when all random bytes are at max.
     *
     * @throws Exception
     */
    public function testGenerateWithAllRandomBytesAtMax(): void
    {
        // First generate a VLID to initialize the state
        VlidFactoryFixture::generate();

        $currentTime = VlidFactoryFixture::getStoredTime();

        // Set the time to the same value and set all random bytes to max (3 for Vlid)
        VlidFactoryFixture::setTime($currentTime);
        VlidFactoryFixture::setRandomBytes([
            1 => UlidFactory::MAX_PART,
            2 => UlidFactory::MAX_PART,
            3 => UlidFactory::MAX_PART,
        ]);

        // Generate another VLID - this should trigger the elseif branch
        $vlid = VlidFactoryFixture::generate();

        // The generated VLID should be valid
        self::assertTrue(VlidFactoryFixture::isValid($vlid));

        // The time should have been incremented
        self::assertGreaterThan($currentTime, VlidFactoryFixture::getStoredTime());
    }

    /**
     * Test generate with a DateTime (covers line 133 via normal flow).
     *
     * @throws Exception
     */
    public function testGenerateWithDateTime(): void
    {
        $dateTime = new DateTime('2024-06-15 10:30:00.123456');

        $vlid = VlidFactoryFixture::generate($dateTime);

        self::assertTrue(VlidFactoryFixture::isValid($vlid));
    }

    /**
<<<<<<< HEAD
     * @throws Exception
     */
    public function testEachBitAfterTheTimeIsRandom(): void
    {
        self::assertEachBitIsRandom(
            static fn (DateTimeInterface $dateTime): string => VlidFactory::generate($dateTime),
            position: 14
        );
    }

    /**
     * @throws Exception
     */
    public function testTheTimeMovesOnAfterTheLastRandomValue(): void
    {
        $factory = new class extends VlidFactory {
            use MaxRandomBytesTrait;
        };

        self::assertTheTimeMovesOnAfterTheLastRandomValue(
            static fn (DateTimeInterface $dateTime): string => $factory::generate($dateTime),
            length: 13
        );
    }

    /**
     * The time of a VLID starts with the seconds since 1970.
     *
     * @throws Exception
     */
    public function testGenerateHoldsTheCurrentSecond(): void
    {
        $before = time();
        $vlid   = VlidFactory::generate();
        $after  = time();

        $second = (int) substr((string) self::toNumber(substr($vlid, 0, 13)), 0, 10);

        self::assertGreaterThanOrEqual($before, $second);
        self::assertLessThanOrEqual($after, $second);
    }

    /**
     * @throws Exception
     */
    public function testEachVersionIsInUpperCaseUnlessLowerCaseIsAskedFor(): void
    {
        $date = new DateTime('@1469918176.385');

        foreach ([VlidFactory::v1(...), VlidFactory::v2(...), VlidFactory::v3(...), VlidFactory::v4(...)] as $generate) {
            $upperCase = $generate($date);
            $lowerCase = $generate($date, lowerCase: true);

            // The time of this date holds letters, so the two cases differ
            self::assertSame(strtoupper($upperCase), $upperCase);
            self::assertSame(strtolower($lowerCase), $lowerCase);
            self::assertSame(strtolower(substr($upperCase, 0, 13)), substr($lowerCase, 0, 13));
            self::assertNotSame(substr($upperCase, 0, 13), substr($lowerCase, 0, 13));
        }
=======
     * @param class-string<VlidFactory> $factory The factory
     *
     * @throws Exception
     */
    #[DataProvider('factories')]
    public function testIdsFromADateSortWithIdsFromTheCurrentTime(string $factory): void
    {
        $current = $factory::generate();
        $before  = $factory::generate(new DateTime('-1 minute'));
        $after   = $factory::generate(new DateTime('+1 minute'));

        self::assertLessThan(0, strcmp($before, $current));
        self::assertLessThan(0, strcmp($current, $after));
    }

    /**
     * @param class-string<VlidFactory> $factory The factory
     *
     * @throws Exception
     */
    #[DataProvider('factories')]
    public function testAnIdAfterAFutureDateHasTheCurrentTime(string $factory): void
    {
        $future  = $factory::generate(new DateTime('+1 minute'));
        $current = $factory::generate();
        $next    = $factory::generate();

        self::assertLessThan(0, strcmp($current, $future));
        self::assertLessThan(0, strcmp($current, $next));
        self::assertLessThan(0, strcmp($next, $future));
    }

    /**
     * @param class-string<VlidFactory> $factory The factory
     *
     * @throws Exception
     */
    #[DataProvider('factories')]
    public function testIdsFromTheSameDateStaySorted(string $factory): void
    {
        $dateTime = new DateTime('2024-06-15 10:30:00.123456');

        $first  = $factory::generate($dateTime);
        $second = $factory::generate($dateTime);

        self::assertLessThan(0, strcmp($first, $second));
        self::assertSame(substr($first, 0, 14), substr($second, 0, 14));
>>>>>>> 455319104 ([Type] fix: Give a VLID from a date the same time scale as one from the current time (#1649))
    }
}
