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
use Valkyrja\Application\Directory\Directory;
use Valkyrja\Cli\Interaction\Message\Answer;
use Valkyrja\Cli\Interaction\Message\Message;
use Valkyrja\Cli\Interaction\Message\Question;
use Valkyrja\Cli\Interaction\Message\SuccessMessage;
use Valkyrja\Cli\Interaction\Output\Contract\OutputContract;
use Valkyrja\Cli\Interaction\Output\FileOutput;
use Valkyrja\Cli\Interaction\Throwable\Exception\CliInteractionFileWriteException;
use Valkyrja\Tests\Fixtures\Cli\Interaction\InteractionVectorFixture;
use Valkyrja\Tests\Fixtures\Cli\Interaction\Output\FileOutputShortFilePutContentsFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function error_get_last;
use function file_get_contents;
use function is_string;
use function ob_get_clean;
use function ob_start;
use function restore_error_handler;
use function set_error_handler;
use function sys_get_temp_dir;
use function trigger_error;
use function uniqid;

/**
 * Test the FileOutput class.
 */
final class FileOutputTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWriteMessagesVectors(): array
    {
        return VectorLoaderFixture::provide('cli.interaction.output.file-output.write-messages');
    }

    public function testOutputMessage(): void
    {
        $text     = 'text';
        $message  = new Message($text);
        $filepath = $this->getFilepath();

        $output = new FileOutput($filepath)
            ->withAddedMessage($message);

        ob_start();
        $outputWritten = $output->writeMessages();
        $contents      = ob_get_clean();

        self::assertSame([$message], $outputWritten->getMessages());
        self::assertCount(1, $outputWritten->getWrittenMessages());
        self::assertEmpty($outputWritten->getUnwrittenMessages());
        self::assertTrue($outputWritten->hasWrittenMessage());
        self::assertFalse($outputWritten->hasUnwrittenMessage());
        self::assertEmpty($contents);
        self::assertSame($message->getFormattedText(), file_get_contents($filepath));
    }

    public function testOutputMessageAppends(): void
    {
        $first    = new Message('first');
        $second   = new Message('second');
        $filepath = $this->getFilepath();

        $output = new FileOutput($filepath)
            ->withAddedMessages($first, $second);

        ob_start();
        $output->writeMessages();
        ob_get_clean();

        self::assertSame(
            $first->getFormattedText() . $second->getFormattedText(),
            file_get_contents($filepath)
        );
    }

    public function testOutputMessageWritesTheFormattedText(): void
    {
        $filepath = $this->getFilepath();
        $message  = new SuccessMessage('text');

        $output = new FileOutput($filepath)
            ->withAddedMessage($message);

        ob_start();
        $output->writeMessages();
        ob_get_clean();

        self::assertSame("\e[97;42mtext\e[39;49m", file_get_contents($filepath));
    }

    public function testOutputMessageThrowsAndReportsTheDiagnosticWhenTheWriteFails(): void
    {
        $filepath = Directory::storagePath('missing/file-output-test.txt');

        $output = new FileOutput($filepath)
            ->withAddedMessage(new Message('text'));

        $this->expectException(CliInteractionFileWriteException::class);
        $this->expectExceptionMessage("Unable to write the whole message to the file `$filepath`: file_put_contents");

        $output->writeMessages();
    }

    public function testOutputMessageThrowsWhenTheWriteIsShort(): void
    {
        $filepath = $this->getFilepath();

        $output = new FileOutputShortFilePutContentsFixture($filepath)
            ->withAddedMessage(new Message('text'));

        $this->expectException(CliInteractionFileWriteException::class);
        $this->expectExceptionMessage(
            "Unable to write the whole message to the file `$filepath`: no diagnostic available"
        );

        $output->writeMessages();
    }

    public function testOutputMessageWritesNothingWhenTheOutputIsQuiet(): void
    {
        $filepath = $this->getFilepath();

        $output = new FileOutput($filepath, isQuiet: true)
            ->withAddedMessage(new Message('text'));

        ob_start();
        $output->writeMessages();
        ob_get_clean();

        // A quiet run that succeeds leaves the destination empty.
        self::assertFileDoesNotExist($filepath);
    }

    public function testOutputMessageWritesAQuestionToTheFile(): void
    {
        $filepath = $this->getFilepath();

        $question = new Question(
            text: 'Continue?',
            callable: static fn (OutputContract $output): OutputContract => $output,
            answer: new Answer('yes')
        );

        // The output reads no answer while it is not interactive, and it writes the prompt to
        // the file all the same.
        $output = new FileOutput($filepath, isInteractive: false)
            ->withAddedMessage($question);

        ob_start();
        $output->writeMessages();
        $terminal = ob_get_clean();

        self::assertStringContainsString('Continue?', (string) file_get_contents($filepath));
        self::assertSame('', (string) $terminal);
    }

    public function testFilePath(): void
    {
        $filepath  = $this->getFilepath();
        $filepath2 = Directory::storagePath('file-output-test2.txt');

        $output  = (new FileOutput($filepath));
        $output2 = $output->withFilepath($filepath2);

        self::assertNotSame($output, $output2);
        self::assertSame($filepath, $output->getFilepath());
        self::assertSame($filepath2, $output2->getFilepath());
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
            // The loader gives a fixture as the path of a fresh copy; {"missingDirectory": true} names a file in a directory that does not exist.
            $path = is_string($input['file'])
                ? $input['file']
                : sys_get_temp_dir() . '/valkyrja-vector-missing-' . uniqid('', true) . '/file.txt';

            $output = new FileOutput($path, ...InteractionVectorFixture::outputFlags($input), ...InteractionVectorFixture::messages($messages));
            $result = InteractionVectorFixture::writeMessages($output);

            return [
                'fileAfter' => file_get_contents($path),
                'written'   => InteractionVectorFixture::writtenText($result['output']),
            ];
        });
    }

    public function testAnOutputIsInteractiveByDefault(): void
    {
        self::assertTrue(new FileOutput('test.txt')->isInteractive());
    }

    public function testAShortWriteDoesNotReportAnEarlierError(): void
    {
        $this->raiseAnEarlierError();

        $output = new FileOutputShortFilePutContentsFixture($this->getFilepath())
            ->withAddedMessage(new Message('text'));

        $this->expectException(CliInteractionFileWriteException::class);
        $this->expectExceptionMessage('no diagnostic available');

        $output->writeMessages();
    }

    /**
     * Leave an error that PHP holds as the last one.
     */
    protected function raiseAnEarlierError(): void
    {
        // PHP records an error only when the handler returns false
        set_error_handler(static fn (): bool => false);

        try {
            @trigger_error('an earlier error');
        } finally {
            restore_error_handler();
        }

        self::assertSame('an earlier error', error_get_last()['message'] ?? null);
    }

    /**
     * @return non-empty-string
     */
    private function getFilepath(): string
    {
        return Directory::storagePath('file-output-test.txt');
    }
}
