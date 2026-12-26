<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Cli\Server\Middleware\RouteNotMatched;

use Override;
use Valkyrja\Cli\Interaction\Message\Contract\MessageContract;
use Valkyrja\Cli\Interaction\Message\Contract\QuestionContract;
use Valkyrja\Cli\Interaction\Output\Contract\OutputContract;
use Valkyrja\Cli\Interaction\Writer\QuestionWriter;
use Valkyrja\Tests\Fixtures\Cli\Interaction\Message\QuestionFalseFopenFixture;

/**
 * A question writer whose user gives no response, so an interactive question takes its default answer.
 */
final class NoResponseQuestionWriterFixture extends QuestionWriter
{
    /**
     * Whether the writer wrote a question.
     */
    public bool $wroteQuestion = false;

    #[Override]
    public function write(OutputContract $output, MessageContract $message): OutputContract
    {
        if ($message instanceof QuestionContract) {
            $this->wroteQuestion = true;

            // The standard input of a test run is not the user, so the question reads no line.
            $message = new QuestionFalseFopenFixture(
                $message->getText(),
                $message->getCallable(),
                $message->getAnswer(),
                $message->getFormatter(),
            );
        }

        return parent::write($output, $message);
    }
}
