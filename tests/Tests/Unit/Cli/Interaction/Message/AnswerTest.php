<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Cli\Interaction\Message;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Cli\Interaction\Formatter\HighlightedTextFormatter;
use Valkyrja\Cli\Interaction\Message\Answer;
use Valkyrja\Cli\Interaction\Message\Contract\AnswerContract;
use Valkyrja\Cli\Interaction\Throwable\Exception\CliInteractionNoValidationCallableException;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function str_contains;
use function str_starts_with;

/**
 * Test the ErrorMessage class.
 */
final class AnswerTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('cli.interaction.message.answer.construct');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetTextVectors(): array
    {
        return VectorLoaderFixture::provide('cli.interaction.message.answer.get-text');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideIsValidResponseVectors(): array
    {
        return VectorLoaderFixture::provide('cli.interaction.message.answer.is-valid-response');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithAllowedResponsesVectors(): array
    {
        return VectorLoaderFixture::provide('cli.interaction.message.answer.with-allowed-responses');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithDefaultResponseVectors(): array
    {
        return VectorLoaderFixture::provide('cli.interaction.message.answer.with-default-response');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithUserResponseVectors(): array
    {
        return VectorLoaderFixture::provide('cli.interaction.message.answer.with-user-response');
    }

    /**
     * Build the answer that a case names, with its user response when the case gives one.
     *
     * @param array<string, mixed> $input The case input
     */
    private static function answerFromVector(array $input): AnswerContract
    {
        $named = ['defaultResponse' => (string) $input['defaultResponse']];

        if (isset($input['validationAccepts'])) {
            $accepts = (bool) $input['validationAccepts'];

            $named['validationCallable'] = static fn (string $response): bool => $accepts;
        }

        if (isset($input['text'])) {
            $named['text'] = (string) $input['text'];
        }

        if (isset($input['allowedResponses'])) {
            /** @var list<string> $allowed */
            $allowed = $input['allowedResponses'];

            $named['allowedResponses'] = $allowed;
        }

        $answer = new Answer(...$named);

        return isset($input['userResponse'])
            ? $answer->withUserResponse((string) $input['userResponse'])
            : $answer;
    }

    /**
     * Project an answer to neutral data.
     *
     * @return array<string, mixed>
     */
    private static function answerVectorData(AnswerContract $answer): array
    {
        return [
            'defaultResponse'  => $answer->getDefaultResponse(),
            'userResponse'     => $answer->getUserResponse(),
            'allowedResponses' => $answer->getAllowedResponses(),
            'hasBeenAnswered'  => $answer->hasBeenAnswered(),
        ];
    }

    public function testText(): void
    {
        $defaultResponse = 'text';
        $fullText        = "You answered: `$defaultResponse`";
        $formatter       = new HighlightedTextFormatter();

        $message = new Answer(defaultResponse: $defaultResponse, formatter: $formatter);

        self::assertSame($fullText, $message->getText());
        self::assertSame($formatter->formatText($fullText), $message->getFormattedText());
    }

    public function testDefaultResponse(): void
    {
        $defaultResponse  = 'text';
        $defaultResponse2 = 'text2';
        $formatter        = new HighlightedTextFormatter();

        $message = new Answer(defaultResponse: $defaultResponse, text: '%s', formatter: $formatter);

        self::assertSame($defaultResponse, $message->getDefaultResponse());
        self::assertContains($defaultResponse, $message->getAllowedResponses());
        self::assertSame($defaultResponse, $message->getText());
        self::assertSame($formatter->formatText($defaultResponse), $message->getFormattedText());

        $message2 = $message->withDefaultResponse($defaultResponse2);

        self::assertNotSame($message, $message2);
        self::assertSame($defaultResponse2, $message2->getDefaultResponse());
        self::assertContains($defaultResponse2, $message2->getAllowedResponses());
        self::assertSame($defaultResponse2, $message2->getText());
        self::assertSame($formatter->formatText($defaultResponse2), $message2->getFormattedText());

        $message3 = $message->withHasBeenAnswered(true)->withDefaultResponse($defaultResponse2);

        self::assertNotSame($message, $message3);
        self::assertSame($defaultResponse2, $message3->getDefaultResponse());
        self::assertSame($defaultResponse, $message3->getText());
        self::assertSame($formatter->formatText($defaultResponse), $message3->getFormattedText());
    }

    public function testUserResponse(): void
    {
        $defaultResponse = 'text';
        $userResponse    = 'user text';
        $formatter       = new HighlightedTextFormatter();

        $message = new Answer(defaultResponse: $defaultResponse, text: '%s', formatter: $formatter);

        self::assertSame($defaultResponse, $message->getUserResponse());
        self::assertFalse($message->hasBeenAnswered());
        self::assertSame($defaultResponse, $message->getText());
        self::assertSame($formatter->formatText($defaultResponse), $message->getFormattedText());

        $message2 = $message->withUserResponse($userResponse);

        self::assertNotSame($message, $message2);
        self::assertSame($defaultResponse, $message2->getDefaultResponse());
        self::assertTrue($message2->hasBeenAnswered());
        self::assertSame($userResponse, $message2->getUserResponse());
        self::assertSame($userResponse, $message2->getText());
        self::assertSame($formatter->formatText($userResponse), $message2->getFormattedText());
    }

    public function testHasBeenAnswered(): void
    {
        $defaultResponse = 'text';
        $formatter       = new HighlightedTextFormatter();

        $message = new Answer(defaultResponse: $defaultResponse, formatter: $formatter);

        self::assertFalse($message->hasBeenAnswered());

        $message2 = $message->withHasBeenAnswered(true);

        self::assertNotSame($message, $message2);
        self::assertTrue($message2->hasBeenAnswered());
    }

    public function testValidationCallback(): void
    {
        $defaultResponse     = 'text';
        $validationCallback  = static fn (string $response): bool => str_contains($response, 'text');
        $validationCallback2 = static fn (string $response): bool => str_contains($response, 'test');

        $message = new Answer(defaultResponse: $defaultResponse, validationCallable: $validationCallback);

        self::assertTrue($message->hasValidationCallable());
        self::assertSame($validationCallback, $message->getValidationCallable());
        self::assertTrue($message->isValidResponse());

        $message2 = $message->withValidationCallable($validationCallback2);

        self::assertNotSame($message, $message2);
        self::assertTrue($message2->hasValidationCallable());
        self::assertSame($validationCallback2, $message2->getValidationCallable());
        self::assertFalse($message2->withUserResponse('text2')->isValidResponse());
        self::assertTrue($message2->withUserResponse('test')->isValidResponse());

        $message3 = $message->withoutValidationCallable();

        self::assertNotSame($message, $message3);
        self::assertFalse($message3->hasValidationCallable());
        self::assertTrue($message3->isValidResponse());
        self::assertFalse($message3->withUserResponse('test')->isValidResponse());
    }

    public function testValidationCallbackThrowsWhenNotSet(): void
    {
        $this->expectException(CliInteractionNoValidationCallableException::class);
        $this->expectExceptionMessage('No validation callable has been set');

        $message = new Answer(defaultResponse: 'text');

        $message->getValidationCallable();
    }

    public function testAllowedResponses(): void
    {
        $defaultResponse   = 'text';
        $allowedResponses  = ['text2', 'text3'];
        $allowedResponses2 = ['text4', 'text5'];

        $message = new Answer(defaultResponse: $defaultResponse, allowedResponses: $allowedResponses);

        self::assertContains($defaultResponse, $message->getAllowedResponses());
        self::assertContains('text2', $message->getAllowedResponses());
        self::assertContains('text3', $message->getAllowedResponses());
        self::assertTrue($message->isValidResponse());
        self::assertTrue($message->withUserResponse('text2')->isValidResponse());
        self::assertTrue($message->withUserResponse('text3')->isValidResponse());
        self::assertFalse($message->withUserResponse('text4')->isValidResponse());

        $message2 = $message->withAllowedResponses(...$allowedResponses2);

        self::assertNotSame($message, $message2);
        self::assertContains($defaultResponse, $message2->getAllowedResponses());
        self::assertNotContains('text2', $message2->getAllowedResponses());
        self::assertNotContains('text3', $message2->getAllowedResponses());
        self::assertContains('text4', $message2->getAllowedResponses());
        self::assertContains('text5', $message2->getAllowedResponses());
        self::assertTrue($message2->isValidResponse());
        self::assertFalse($message2->withUserResponse('text2')->isValidResponse());
        self::assertFalse($message2->withUserResponse('text3')->isValidResponse());
        self::assertTrue($message2->withUserResponse('text4')->isValidResponse());
        self::assertTrue($message2->withUserResponse('text5')->isValidResponse());
    }

    /**
     * The allowed responses are never empty: the default response is always added to them, so an
     * Answer given neither an allowed-response list nor a validation callable accepts only the
     * default response.
     */
    public function testOnlyDefaultResponseIsValidWithoutAllowedResponsesOrCallable(): void
    {
        $message = new Answer(defaultResponse: 'yes');

        self::assertSame(['yes'], $message->getAllowedResponses());
        self::assertFalse($message->hasValidationCallable());
        self::assertTrue($message->isValidResponse());
        self::assertFalse($message->withUserResponse('no')->isValidResponse());

        // Emptying the allowed responses is not possible; the default response is re-added.
        self::assertSame(['yes'], $message->withAllowedResponses()->getAllowedResponses());
    }

    /**
     * With both an allowed-response list and a validation callable, a response outside the
     * list is still valid when the callable accepts it.
     */
    public function testValidResponseFromCallableWhenNotInAllowedResponses(): void
    {
        $message = new Answer(
            defaultResponse: 'yes',
            validationCallable: static fn (string $response): bool => str_starts_with($response, 'maybe'),
            allowedResponses: ['yes', 'no']
        );

        // In the allowed list.
        self::assertTrue($message->withUserResponse('no')->isValidResponse());
        // Not in the allowed list, but the callable accepts it.
        self::assertTrue($message->withUserResponse('maybe so')->isValidResponse());
        // Neither in the allowed list nor accepted by the callable.
        self::assertFalse($message->withUserResponse('nope')->isValidResponse());
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array<string, mixed> $input */
            return self::answerVectorData(self::answerFromVector($input));
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideGetTextVectors')]
    public function testGetTextVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): string {
            /** @var array<string, mixed> $input */
            return self::answerFromVector($input)->getText();
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideIsValidResponseVectors')]
    public function testIsValidResponseVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): bool {
            /** @var array<string, mixed> $input */
            return self::answerFromVector($input)->isValidResponse();
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideWithAllowedResponsesVectors')]
    public function testWithAllowedResponsesVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{newAllowed: list<string>} $input */
            return self::answerVectorData(self::answerFromVector($input)->withAllowedResponses(...$input['newAllowed']));
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideWithDefaultResponseVectors')]
    public function testWithDefaultResponseVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{newDefault: string} $input */
            return self::answerVectorData(self::answerFromVector($input)->withDefaultResponse($input['newDefault']));
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideWithUserResponseVectors')]
    public function testWithUserResponseVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{defaultResponse: string, userResponse: string} $input */
            $answer = new Answer($input['defaultResponse']);

            return self::answerVectorData($answer->withUserResponse($input['userResponse']));
        });
    }
}
