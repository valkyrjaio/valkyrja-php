<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Cli\Interaction\Message;

use Override;
use Valkyrja\Cli\Interaction\Formatter\Contract\FormatterContract;
use Valkyrja\Cli\Interaction\Formatter\QuestionFormatter;
use Valkyrja\Cli\Interaction\Message\Contract\AnswerContract;
use Valkyrja\Cli\Interaction\Message\Contract\QuestionContract;
use Valkyrja\Cli\Interaction\Output\Contract\OutputContract;

use function fgets;
use function fopen;
use function stream_set_chunk_size;
use function trim;

class Question extends Message implements QuestionContract
{
    /**
     * @var callable(OutputContract, AnswerContract):OutputContract
     */
    protected $callable;

    /**
     * @param non-empty-string                                        $text     The text
     * @param callable(OutputContract, AnswerContract):OutputContract $callable The callable
     */
    public function __construct(
        string $text,
        callable $callable,
        protected AnswerContract $answer,
        FormatterContract|null $formatter = new QuestionFormatter()
    ) {
        $this->callable = $callable;

        parent::__construct($text, $formatter);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getCallable(): callable
    {
        return $this->callable;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withCallable(callable $callable): static
    {
        $new = clone $this;

        $new->callable = $callable;

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getAnswer(): AnswerContract
    {
        return $this->answer;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withAnswer(AnswerContract $answer): static
    {
        $new = clone $this;

        $new->answer = $answer;

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function ask(): AnswerContract
    {
        $answer = $this->answer;
        $handle = $this->fopen(filename: 'php://stdin', mode: 'rb');

        if ($handle === false) {
            return $answer;
        }

        // Each question opens its own handle, so a line that this one reads ahead is lost.
        stream_set_chunk_size($handle, 1);

        $line = $this->fgets($handle);

        if ($line === false) {
            return $answer;
        }

        $response = trim($line);

        if ($response === '') {
            return $answer;
        }

        return $answer->withUserResponse($response);
    }

    /**
     * @param non-empty-string $filename The filename to open
     * @param non-empty-string $mode     The mode
     *
     * @return resource|false
     */
    protected function fopen(string $filename, string $mode)
    {
        return fopen(filename: $filename, mode: $mode);
    }

    /**
     * @param resource $stream The stream
     */
    protected function fgets($stream): string|false
    {
        return fgets($stream);
    }
}
