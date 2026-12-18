<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Cli\Interaction\Writer;

use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Cli\Interaction\Enum\ExitCode;
use Valkyrja\Cli\Interaction\Message\Answer;
use Valkyrja\Cli\Interaction\Message\Contract\AnswerContract;
use Valkyrja\Cli\Interaction\Message\Message;
use Valkyrja\Cli\Interaction\Message\Question;
use Valkyrja\Cli\Interaction\Output\Contract\OutputContract;
use Valkyrja\Cli\Interaction\Output\EmptyOutput;
use Valkyrja\Cli\Interaction\Output\Output;
use Valkyrja\Cli\Interaction\Throwable\Exception\CliInteractionExpectedQuestionOutputException;
use Valkyrja\Cli\Interaction\Writer\QuestionWriter;
use Valkyrja\Tests\Fixtures\Cli\Interaction\InteractionVectorFixture;
use Valkyrja\Tests\Fixtures\Cli\Interaction\Message\QuestionAskManipulationFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function ob_get_clean;
use function ob_start;

final class QuestionWriterTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideShouldWriteMessageVectors(): array
    {
        return VectorLoaderFixture::provide('cli.interaction.writer.question-writer.should-write-message');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWriteVectors(): array
    {
        return VectorLoaderFixture::provide('cli.interaction.writer.question-writer.write');
    }

    public function testShouldWriteMessage(): void
    {
        $writer   = new QuestionWriter();
        $question = new Question(
            text: 'text',
            callable: static fn (OutputContract $output, Answer $answer): OutputContract => $output,
            answer: new Answer('default'),
        );

        self::assertTrue($writer->shouldWriteMessage($question));
        self::assertFalse($writer->shouldWriteMessage(new Message('text')));
    }

    public function testInvalidMessage(): void
    {
        $this->expectException(CliInteractionExpectedQuestionOutputException::class);

        $questionWriter = new QuestionWriter();

        $questionWriter->write(new Output(), new Message('text'));
    }

    public function testReadsNoAnswerForASilentOutput(): void
    {
        $called   = false;
        $callable = static function (OutputContract $output, Answer $answer) use (&$called): OutputContract {
            $called = true;

            return $output;
        };
        $question = new QuestionAskManipulationFixture(
            text: 'text',
            callable: $callable,
            answer: new Answer(defaultResponse: 'default', allowedResponses: ['default', 'other']),
        );

        $writer = new QuestionWriter();

        // The silent flag alone stops the read.
        ob_start();
        $result  = $writer->write(new Output(isSilent: true), $question);
        $printed = ob_get_clean();

        self::assertTrue($called);
        // A silent output writes no prompt, and the silent flag also stops the read.
        self::assertSame('', (string) $printed);
        self::assertSame(0, $question->getTimesAsked());
        self::assertInstanceOf(OutputContract::class, $result);
    }

    public function testReadsNoAnswerForANonInteractiveOutput(): void
    {
        $called   = false;
        $callable = static function (OutputContract $output, Answer $answer) use (&$called): OutputContract {
            $called = true;

            return $output;
        };
        $question = new QuestionAskManipulationFixture(
            text: 'text',
            callable: $callable,
            answer: new Answer(defaultResponse: 'default', allowedResponses: ['default', 'other']),
        );

        $writer = new QuestionWriter();

        // The interactive flag alone stops the read.
        ob_start();
        $result  = $writer->write(new Output(isInteractive: false), $question);
        $printed = ob_get_clean();

        self::assertTrue($called);
        // The prompt still reaches the destination, and the interactive flag stops the read.
        self::assertStringContainsString('text', (string) $printed);
        self::assertSame(0, $question->getTimesAsked());
        self::assertInstanceOf(OutputContract::class, $result);
    }

    public function testReadsNoAnswerForAQuietOutputThatHoldsAnErrorCode(): void
    {
        $called   = false;
        $callable = static function (OutputContract $output, Answer $answer) use (&$called): OutputContract {
            $called = true;

            return $output;
        };
        $question = new QuestionAskManipulationFixture(
            text: 'text',
            callable: $callable,
            answer: new Answer(defaultResponse: 'defaultResponse', allowedResponses: ['defaultResponse']),
        );

        $writer = new QuestionWriter();

        // A quiet output that holds an error code writes, and the quiet flag alone stops the
        // read.
        $output = new Output(isQuiet: true)->withExitCode(ExitCode::ERROR);

        ob_start();
        $result  = $writer->write($output, $question);
        $printed = ob_get_clean();

        self::assertTrue($called);
        // The prompt still reaches the destination, and the quiet flag stops the read.
        self::assertStringContainsString('text', (string) $printed);
        self::assertSame(0, $question->getTimesAsked());
        self::assertInstanceOf(OutputContract::class, $result);
    }

    public function testReAsksQuestionUntilValidResponse(): void
    {
        $called   = false;
        $callable = static function (OutputContract $output, Answer $answer) use (&$called): OutputContract {
            $called = true;

            return $output;
        };
        $question = new QuestionAskManipulationFixture(
            text: 'text',
            callable: $callable,
            answer: new Answer(defaultResponse: 'defaultResponse', allowedResponses: ['defaultResponse']),
        );

        $writer = new QuestionWriter();

        $result = $writer->write(new EmptyOutput(), $question);

        self::assertTrue($called);
        self::assertSame(2, $question->getTimesAsked());
        self::assertInstanceOf(OutputContract::class, $result);
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideShouldWriteMessageVectors')]
    public function testShouldWriteMessageVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): bool {
            /** @var array{message: string} $input */
            $message = match ($input['message']) {
                'question' => new Question('question', static fn (OutputContract $output): OutputContract => $output, new Answer('yes')),
                'message'  => new Message('message'),
                default    => throw new LogicException("Unknown message `{$input['message']}`"),
            };

            return new QuestionWriter()->shouldWriteMessage($message);
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideWriteVectors')]
    public function testWriteVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array<string, mixed> $input */
            /** @var list<string> $allowed */
            $allowed  = $input['allowedResponses'] ?? [];
            $response = null;
            $question = new Question(
                (string) $input['question'],
                static function (OutputContract $output, AnswerContract $answer) use (&$response): OutputContract {
                    $response = $answer->getUserResponse();

                    return $output;
                },
                new Answer((string) $input['defaultResponse'], allowedResponses: $allowed)
            );

            ob_start();

            try {
                new QuestionWriter()->write(new Output(...InteractionVectorFixture::outputFlags($input)), $question);
            } finally {
                ob_get_clean();
            }

            return ['callbackResponse' => $response];
        });
    }
}
