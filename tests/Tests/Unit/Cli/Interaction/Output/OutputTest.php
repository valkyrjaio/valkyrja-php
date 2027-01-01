<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Cli\Interaction\Output;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Cli\Interaction\Enum\ExitCode;
use Valkyrja\Cli\Interaction\Message\Answer;
use Valkyrja\Cli\Interaction\Message\Message;
use Valkyrja\Cli\Interaction\Message\Question;
use Valkyrja\Cli\Interaction\Output\Contract\OutputContract;
use Valkyrja\Cli\Interaction\Output\EmptyOutput;
use Valkyrja\Cli\Interaction\Output\Output;
use Valkyrja\Tests\Fixtures\Cli\Interaction\InteractionVectorFixture;
use Valkyrja\Tests\Fixtures\Cli\Interaction\Message\QuestionAskManipulationFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function count;
use function ob_get_clean;
use function ob_start;

/**
 * Test the Output class.
 */
final class OutputTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('cli.interaction.output.output.construct');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWriteMessagesVectors(): array
    {
        return VectorLoaderFixture::provide('cli.interaction.output.output.write-messages');
    }

    public function testDefaults(): void
    {
        $output = new Output();

        self::assertTrue($output->isInteractive());
        self::assertFalse($output->isQuiet());
        self::assertFalse($output->isSilent());
        self::assertSame(ExitCode::SUCCESS, $output->getExitCode());
        self::assertEmpty($output->getMessages());
        self::assertEmpty($output->getWrittenMessages());
        self::assertEmpty($output->getUnwrittenMessages());
        self::assertFalse($output->hasWrittenMessage());
        self::assertFalse($output->hasUnwrittenMessage());
        self::assertNotEmpty($output->getWriters());
        self::assertCount(1, $output->getWriters());
    }

    public function testInteractive(): void
    {
        $output = new Output();

        self::assertTrue($output->isInteractive());

        $output2 = $output->withIsInteractive(false);

        self::assertNotSame($output, $output2);
        self::assertFalse($output2->isInteractive());
    }

    public function testQuiet(): void
    {
        $output = new Output();

        self::assertFalse($output->isQuiet());

        $output2 = $output->withIsQuiet(true);

        self::assertNotSame($output, $output2);
        self::assertTrue($output2->isQuiet());
    }

    public function testSilent(): void
    {
        $output = new Output();

        self::assertFalse($output->isSilent());

        $output2 = $output->withIsSilent(true);

        self::assertNotSame($output, $output2);
        self::assertTrue($output2->isSilent());
    }

    public function testExitCode(): void
    {
        $output = new Output();

        self::assertSame(ExitCode::SUCCESS, $output->getExitCode());

        $output2 = $output->withExitCode(ExitCode::AUTO_EXIT);

        self::assertNotSame($output, $output2);
        self::assertSame(ExitCode::AUTO_EXIT, $output2->getExitCode());
    }

    public function testWriters(): void
    {
        $output = new Output();

        $writers = $output->getWriters();

        self::assertCount(1, $writers);

        $output2 = $output->withWriters();

        self::assertNotSame($output, $output2);
        self::assertEmpty($output2->getWriters());
    }

    public function testWithMessagesReplacesUnwrittenMessages(): void
    {
        $message = new Message('text');

        $output = new Output()->withMessages($message);

        self::assertSame([$message], $output->getUnwrittenMessages());
    }

    public function testMessage(): void
    {
        $text    = 'text';
        $message = new Message($text);

        $output = new Output();

        self::assertEmpty($output->getMessages());
        self::assertEmpty($output->getWrittenMessages());
        self::assertEmpty($output->getUnwrittenMessages());
        self::assertFalse($output->hasWrittenMessage());
        self::assertFalse($output->hasUnwrittenMessage());

        $output2 = $output->withAddedMessages($message);

        self::assertNotSame($output, $output2);
        self::assertSame([$message], $output2->getMessages());
        self::assertEmpty($output2->getWrittenMessages());
        self::assertSame([$message], $output2->getUnwrittenMessages());
        self::assertFalse($output2->hasWrittenMessage());
        self::assertTrue($output2->hasUnwrittenMessage());

        $output3 = $output->withAddedMessage($message);

        self::assertNotSame($output, $output3);
        self::assertSame([$message], $output3->getMessages());
        self::assertEmpty($output3->getWrittenMessages());
        self::assertSame([$message], $output3->getUnwrittenMessages());
        self::assertFalse($output3->hasWrittenMessage());
        self::assertTrue($output3->hasUnwrittenMessage());

        ob_start();
        $outputWritten  = $output->writeMessages();
        $outputContents = ob_get_clean();

        ob_start();
        $output2Written  = $output2->writeMessages();
        $output2Contents = ob_get_clean();

        ob_start();
        $output3Written  = $output3->writeMessages();
        $output3Contents = ob_get_clean();

        self::assertEmpty($outputWritten->getMessages());
        self::assertEmpty($outputWritten->getWrittenMessages());
        self::assertEmpty($outputWritten->getUnwrittenMessages());
        self::assertFalse($outputWritten->hasWrittenMessage());
        self::assertFalse($outputWritten->hasUnwrittenMessage());
        self::assertEmpty($outputContents);

        self::assertSame([$message], $output2Written->getMessages());
        self::assertCount(1, $output2Written->getWrittenMessages());
        self::assertEmpty($output2Written->getUnwrittenMessages());
        self::assertTrue($output2Written->hasWrittenMessage());
        self::assertFalse($output2Written->hasUnwrittenMessage());
        self::assertNotEmpty($output2Contents);

        self::assertSame([$message], $output3Written->getMessages());
        self::assertCount(1, $output3Written->getWrittenMessages());
        self::assertEmpty($output3Written->getUnwrittenMessages());
        self::assertTrue($output3Written->hasWrittenMessage());
        self::assertFalse($output3Written->hasUnwrittenMessage());
        self::assertNotEmpty($output3Contents);
    }

    public function testQuestion(): void
    {
        $callableCalled = false;
        $callable       = static function (OutputContract $output, Answer $answer) use (&$callableCalled): OutputContract {
            $callableCalled = true;

            return $output;
        };
        $question       = new Question(
            text: 'text',
            callable: $callable,
            answer: new Answer('defaultResponse')
        );

        $output = new Output(isSilent: true)
            ->withAddedMessages($question);

        self::assertSame([$question], $output->getMessages());
        self::assertEmpty($output->getWrittenMessages());
        self::assertSame([$question], $output->getUnwrittenMessages());
        self::assertFalse($output->hasWrittenMessage());
        self::assertTrue($output->hasUnwrittenMessage());

        ob_start();
        $outputWritten  = $output->writeMessages();
        $outputContents = ob_get_clean();

        self::assertTrue($callableCalled);
        self::assertNotEmpty($outputWritten->getWrittenMessages());
        self::assertTrue($outputWritten->hasWrittenMessage());
        self::assertFalse($outputWritten->hasUnwrittenMessage());
        self::assertEmpty($outputContents);
    }

    /**
     * Quiet mode only suppresses output on a successful exit code. With a failing exit
     * code the message is still written, so the operator sees why the run failed.
     */
    public function testQuietOutputStillWritesMessagesOnFailureExitCode(): void
    {
        $message = new Message('text');

        $quietSuccess = new Output(isQuiet: true, exitCode: ExitCode::SUCCESS)
            ->withAddedMessage($message);
        $quietFailure = new Output(isQuiet: true, exitCode: ExitCode::ERROR)
            ->withAddedMessage($message);

        ob_start();
        $quietSuccess->writeMessages();
        $quietSuccessContents = ob_get_clean();

        ob_start();
        $quietFailure->writeMessages();
        $quietFailureContents = ob_get_clean();

        self::assertEmpty($quietSuccessContents);
        self::assertStringContainsString('text', (string) $quietFailureContents);
    }

    public function testQuietOutputTreatsIntegerExitCodesByValue(): void
    {
        $message = new Message('text');

        $quietSuccess = new Output(isQuiet: true, exitCode: 0)
            ->withAddedMessage($message);
        $quietFailure = new Output(isQuiet: true, exitCode: 3)
            ->withAddedMessage($message);

        ob_start();
        $quietSuccessWritten  = $quietSuccess->writeMessages();
        $quietSuccessContents = ob_get_clean();

        ob_start();
        $quietFailure->writeMessages();
        $quietFailureContents = ob_get_clean();

        self::assertSame('', $quietSuccessContents);
        self::assertSame([$message], $quietSuccessWritten->getWrittenMessages());
        self::assertSame('text', $quietFailureContents);
    }

    public function testReAskQuestionOnInvalidAnswer(): void
    {
        $callableCalled = false;
        $callable       = static function (OutputContract $output, Answer $answer) use (&$callableCalled): OutputContract {
            $callableCalled = true;

            return $output;
        };
        $question       = new QuestionAskManipulationFixture(
            text: 'text',
            callable: $callable,
            answer: new Answer(
                defaultResponse: 'defaultResponse',
                allowedResponses: ['defaultResponse']
            )
        );

        $output = new EmptyOutput()
            ->withAddedMessages($question);

        $outputWritten = $output->writeMessages();

        self::assertTrue($callableCalled);
        self::assertSame(2, $question->getTimesAsked());
        self::assertNotEmpty($outputWritten->getWrittenMessages());
        self::assertTrue($outputWritten->hasWrittenMessage());
        self::assertFalse($outputWritten->hasUnwrittenMessage());
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array<string, mixed> $input */
            /** @var list<string|array<string, mixed>> $messages */
            $messages = $input['messages'] ?? [];
            $output   = new Output(...InteractionVectorFixture::outputFlags($input), ...InteractionVectorFixture::messages($messages));
            $exitCode = $output->getExitCode();

            return [
                'isInteractive' => $output->isInteractive(),
                'isQuiet'       => $output->isQuiet(),
                'isSilent'      => $output->isSilent(),
                'exitCode'      => $exitCode instanceof ExitCode ? $exitCode->name : $exitCode,
                'written'       => count($output->getWrittenMessages()),
                'unwritten'     => count($output->getUnwrittenMessages()),
            ];
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideWriteMessagesVectors')]
    public function testWriteMessagesVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array<string, mixed> $input */
            /** @var list<string|array<string, mixed>> $messages */
            $messages = $input['messages'] ?? [];
            $output   = new Output(...InteractionVectorFixture::outputFlags($input), ...InteractionVectorFixture::messages($messages));
            $result   = InteractionVectorFixture::writeMessages($output, (int) ($input['times'] ?? 1));

            return [
                'stdout'    => $result['stdout'],
                'written'   => InteractionVectorFixture::writtenText($result['output']),
                'unwritten' => count($result['output']->getUnwrittenMessages()),
            ];
        });
    }

    public function testWithMessagesKeepsTheOriginal(): void
    {
        $output = new Output();

        $output->withMessages(new Message('text'));

        self::assertSame([], $output->getMessages());
    }
}
