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
use Valkyrja\Cli\Interaction\Message\Answer;
use Valkyrja\Cli\Interaction\Message\Message;
use Valkyrja\Cli\Interaction\Message\Question;
use Valkyrja\Cli\Interaction\Message\SuccessMessage;
use Valkyrja\Cli\Interaction\Output\Contract\OutputContract;
use Valkyrja\Cli\Interaction\Output\StreamOutput;
use Valkyrja\Cli\Interaction\Throwable\Exception\CliInteractionStreamWriteException;
use Valkyrja\Cli\Interaction\Throwable\Exception\CliInteractionUnwritableStreamException;
use Valkyrja\Tests\Fixtures\Cli\Interaction\InteractionVectorFixture;
use Valkyrja\Tests\Fixtures\Cli\Interaction\Output\StreamOutputDiagnosticFwriteFixture;
use Valkyrja\Tests\Fixtures\Cli\Interaction\Output\StreamOutputFalseFwriteFixture;
use Valkyrja\Tests\Fixtures\Cli\Interaction\Output\StreamOutputPartialFwriteFixture;
use Valkyrja\Tests\Fixtures\Cli\Interaction\Output\StreamOutputShortFwriteFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function error_get_last;
use function fclose;
use function fopen;
use function ob_get_clean;
use function ob_start;
use function restore_error_handler;
use function rewind;
use function set_error_handler;
use function stream_get_contents;
use function trigger_error;

/**
 * Test the StreamOutput class.
 */
final class StreamOutputTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWriteMessagesVectors(): array
    {
        return VectorLoaderFixture::provide('cli.interaction.output.stream-output.write-messages');
    }

    public function testOutputMessage(): void
    {
        $text    = 'text';
        $message = new Message($text);
        $stream  = $this->createStream();

        $output = new StreamOutput($stream)
            ->withAddedMessage($message);

        ob_start();
        $outputWritten = $output->writeMessages();
        $contents      = ob_get_clean();

        rewind($stream);

        self::assertSame([$message], $outputWritten->getMessages());
        self::assertCount(1, $outputWritten->getWrittenMessages());
        self::assertEmpty($outputWritten->getUnwrittenMessages());
        self::assertTrue($outputWritten->hasWrittenMessage());
        self::assertFalse($outputWritten->hasUnwrittenMessage());
        self::assertEmpty($contents);
        self::assertSame($message->getFormattedText(), stream_get_contents($stream));
    }

    public function testOutputMessageAppends(): void
    {
        $first  = new Message('first');
        $second = new Message('second');
        $stream = $this->createStream();

        $output = new StreamOutput($stream)
            ->withAddedMessages($first, $second);

        ob_start();
        $output->writeMessages();
        ob_get_clean();

        rewind($stream);

        self::assertSame(
            $first->getFormattedText() . $second->getFormattedText(),
            stream_get_contents($stream)
        );
    }

    public function testOutputMessageWritesTheFormattedText(): void
    {
        $stream = $this->createStream();

        $output = new StreamOutput($stream)
            ->withAddedMessage(new SuccessMessage('text'));

        ob_start();
        $output->writeMessages();
        ob_get_clean();

        rewind($stream);

        self::assertSame("\e[97;42mtext\e[39;49m", stream_get_contents($stream));
    }

    public function testOutputMessageWritesTheRemainderOfAShortWrite(): void
    {
        $stream = $this->createStream();

        $output = new StreamOutputPartialFwriteFixture($stream)
            ->withAddedMessage(new Message('text'));

        ob_start();
        $output->writeMessages();
        ob_get_clean();

        rewind($stream);

        self::assertSame('text', stream_get_contents($stream));
    }

    public function testOutputMessageThrowsWhenTheStreamModeTakesNoWrite(): void
    {
        $stream = fopen(filename: 'php://memory', mode: 'rb');

        self::assertNotFalse($stream);

        $output = new StreamOutput($stream)
            ->withAddedMessage(new Message('text'));

        $this->expectException(CliInteractionUnwritableStreamException::class);
        $this->expectExceptionMessage('The stream mode `rb` takes no write');

        $output->writeMessages();
    }

    public function testOutputMessageThrowsWhenTheWriteFails(): void
    {
        $output = new StreamOutputFalseFwriteFixture($this->createStream())
            ->withAddedMessage(new Message('text'));

        $this->expectException(CliInteractionStreamWriteException::class);
        $this->expectExceptionMessage('Unable to write the whole message to the stream: the write failed');

        $output->writeMessages();
    }

    public function testOutputMessageThrowsWhenTheStreamStopsTakingData(): void
    {
        $output = new StreamOutputShortFwriteFixture($this->createStream())
            ->withAddedMessage(new Message('text'));

        $this->expectException(CliInteractionStreamWriteException::class);
        $this->expectExceptionMessage('Unable to write the whole message to the stream: the stream took no byte of the offer');

        $output->writeMessages();
    }

    public function testOutputMessageReportsTheDiagnosticOfAFailedWrite(): void
    {
        $output = new StreamOutputDiagnosticFwriteFixture($this->createStream())
            ->withAddedMessage(new Message('text'));

        $this->expectException(CliInteractionStreamWriteException::class);
        $this->expectExceptionMessage('Unable to write the whole message to the stream: Write of 4 bytes failed with errno=32');

        $output->writeMessages();
    }

    public function testOutputMessageDoesNotRecordAMessageAFailedWriteDidNotStore(): void
    {
        $stream = fopen(filename: 'php://memory', mode: 'rb');

        self::assertNotFalse($stream);

        $output = new StreamOutput($stream);

        try {
            $output->writeMessage(new Message('text'));
        } catch (CliInteractionUnwritableStreamException) {
            self::assertFalse($output->hasWrittenMessage());
            self::assertSame([], $output->getWrittenMessages());

            return;
        }

        self::fail('The write did not throw.');
    }

    public function testOutputMessageWritesNothingWhenTheOutputIsQuiet(): void
    {
        $stream = fopen(filename: 'php://memory', mode: 'rb');

        self::assertNotFalse($stream);

        // A read mode would fail verifyWritable, so a quiet write must not reach it.
        $output = new StreamOutput($stream, isQuiet: true)
            ->withAddedMessage(new Message('text'));

        ob_start();
        $output->writeMessages();
        $contents = ob_get_clean();

        rewind($stream);

        self::assertEmpty($contents);
        self::assertSame('', stream_get_contents($stream));
    }

    public function testOutputMessageThrowsWhenTheStreamIsClosed(): void
    {
        $stream = $this->createStream();

        fclose($stream);

        $output = new StreamOutput($stream)
            ->withAddedMessage(new Message('text'));

        $this->expectException(CliInteractionUnwritableStreamException::class);
        $this->expectExceptionMessage('The stream is closed');

        $output->writeMessages();
    }

    public function testStream(): void
    {
        $stream  = $this->createStream();
        $stream2 = $this->createStream();

        $output  = (new StreamOutput($stream));
        $output2 = $output->withStream($stream2);

        self::assertNotSame($output, $output2);
        self::assertSame($stream, $output->getStream());
        self::assertSame($stream2, $output2->getStream());
    }

    public function testOutputMessageWritesAQuestionToTheStream(): void
    {
        $stream = $this->createStream();

        $question = new Question(
            text: 'Continue?',
            callable: static fn (OutputContract $output): OutputContract => $output,
            answer: new Answer('yes')
        );

        // The output reads no answer while it is not interactive, and it writes the prompt to
        // the stream all the same.
        $output = new StreamOutput($stream, isInteractive: false)
            ->withAddedMessage($question);

        ob_start();
        $output->writeMessages();
        $terminal = ob_get_clean();

        rewind($stream);

        self::assertStringContainsString('Continue?', (string) stream_get_contents($stream));
        self::assertSame('', (string) $terminal);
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
            $stream   = fopen('php://memory', 'w+');

            self::assertNotFalse($stream);

            if ($input['stream'] === 'closed') {
                fclose($stream);
            }

            $output = new StreamOutput($stream, ...InteractionVectorFixture::outputFlags($input), ...InteractionVectorFixture::messages($messages));
            $result = InteractionVectorFixture::writeMessages($output);

            rewind($stream);

            return [
                'streamAfter' => stream_get_contents($stream),
                'written'     => InteractionVectorFixture::writtenText($result['output']),
            ];
        });
    }

    public function testAnOutputIsInteractiveByDefault(): void
    {
        self::assertTrue(new StreamOutput($this->createStream())->isInteractive());
    }

    public function testAFailedWriteDoesNotReportAnEarlierError(): void
    {
        // PHP records an error only when the handler returns false
        set_error_handler(static fn (): bool => false);

        try {
            @trigger_error('an earlier error');
        } finally {
            restore_error_handler();
        }

        self::assertSame('an earlier error', error_get_last()['message'] ?? null);

        $output = new StreamOutputFalseFwriteFixture($this->createStream())
            ->withAddedMessage(new Message('text'));

        $this->expectException(CliInteractionStreamWriteException::class);
        $this->expectExceptionMessage('the write failed');

        $output->writeMessages();
    }

    /**
     * @return resource
     */
    private function createStream()
    {
        $stream = fopen(filename: 'php://memory', mode: 'wb+');

        self::assertNotFalse($stream);

        return $stream;
    }
}
