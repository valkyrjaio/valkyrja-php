<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Session\Manager;

use ArrayObject;
use Exception;
use Override;
use Valkyrja\Http\Message\Enum\SameSite;
use Valkyrja\Session\Data\SessionPhpConfig;
use Valkyrja\Session\Manager\Abstract\Session;
use Valkyrja\Session\Manager\Contract\SessionContract;
use Valkyrja\Session\Manager\PhpSession;
use Valkyrja\Session\Throwable\Exception\SessionDestroyFailureException;
use Valkyrja\Session\Throwable\Exception\SessionIdFailureException;
use Valkyrja\Session\Throwable\Exception\SessionInvalidSessionIdException;
use Valkyrja\Session\Throwable\Exception\SessionNameFailureException;
use Valkyrja\Session\Throwable\Exception\SessionStartFailureException;
use Valkyrja\Tests\Fixtures\Session\FailingDestroySessionHandlerFixture;
use Valkyrja\Tests\Fixtures\Session\LazySessionHandlerFixture;
use Valkyrja\Tests\Fixtures\Session\PhpSessionWithAlreadyActiveFixture;
use Valkyrja\Tests\Fixtures\Session\PhpSessionWithFailingGetIdFixture;
use Valkyrja\Tests\Fixtures\Session\PhpSessionWithFailingGetNameFixture;
use Valkyrja\Tests\Fixtures\Session\PhpSessionWithFailingStartFixture;
use Valkyrja\Tests\Fixtures\Session\PhpSessionWithHeadersSentFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_combine;
use function array_keys;
use function array_map;
use function array_walk;
use function ini_get;
use function ini_set;
use function restore_error_handler;
use function session_destroy;
use function session_get_cookie_params;
use function session_id;
use function session_set_cookie_params;
use function session_set_save_handler;
use function session_start;
use function session_status;
use function session_write_close;
use function set_error_handler;
use function str_repeat;
use function uniqid;

use const PHP_SESSION_ACTIVE;

final class PhpSessionTest extends TestCase
{
    protected SessionPhpConfig $cookieConfig;

    /** @var non-empty-string */
    protected string $newId;

    /**
     * Read the values that the session store holds under an id.
     *
     * @return array<array-key, mixed>
     */
    private static function readStoredSession(string $id): array
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        session_id($id);
        session_start();

        $data = $_SESSION;

        session_destroy();

        return $data;
    }

    protected function setUp(): void
    {
        // Runs at the same time share one session directory
        $this->newId = uniqid('new-session-id-');

        $this->cookieConfig = new SessionPhpConfig(
            phpCookiePath: '/',
            phpCookieDomain: null,
            phpCookieLifetime: 0,
            phpCookieSecure: false,
            phpCookieHttpOnly: false,
            phpCookieSameSite: SameSite::NONE,
        );
    }

    #[Override]
    protected function tearDown(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }

        // PHP keeps the id of a session that did not start, and the next test would find it
        if (session_id() !== '') {
            session_id('');
        }
    }

    public function testImplementsSessionContract(): void
    {
        $session = new PhpSession($this->cookieConfig);

        self::assertInstanceOf(SessionContract::class, $session);
    }

    public function testExtendsSession(): void
    {
        $session = new PhpSession($this->cookieConfig);

        self::assertInstanceOf(Session::class, $session);
    }

    public function testDoesNotStartTwice(): void
    {
        $session = new PhpSessionWithAlreadyActiveFixture($this->cookieConfig);

        self::assertSame(1, $session->sessionStartCount);

        $session->start();

        self::assertSame(1, $session->sessionStartCount);
    }

    public function testStartGivesTheSessionCookieTheConfiguredParameters(): void
    {
        $previous = session_get_cookie_params();

        try {
            new PhpSession(new SessionPhpConfig(
                phpCookiePath: '/shop',
                phpCookieDomain: 'example.com',
                phpCookieLifetime: 600,
                phpCookieSecure: true,
                phpCookieHttpOnly: true,
                phpCookieSameSite: SameSite::LAX,
            ));

            $params = session_get_cookie_params();

            self::assertSame(PHP_SESSION_ACTIVE, session_status());
            self::assertSame('/shop', $params['path']);
            self::assertSame('example.com', $params['domain']);
            self::assertSame(600, $params['lifetime']);
            self::assertTrue($params['secure']);
            self::assertTrue($params['httponly']);
            self::assertSame(SameSite::LAX->value, $params['samesite']);
        } finally {
            session_destroy();
            session_set_cookie_params($previous);
        }
    }

    public function testSetIdMovesTheValuesToTheNewId(): void
    {
        $session = new PhpSession($this->cookieConfig);
        $session->set('user', 'one');

        $previousId = $session->getId();

        $session->setId($this->newId);
        $session->set('role', 'admin');

        self::assertTrue($session->isActive());
        self::assertSame($this->newId, $session->getId());
        self::assertSame(['user' => 'one', 'role' => 'admin'], $session->all());
        self::assertSame(['user' => 'one', 'role' => 'admin'], self::readStoredSession($this->newId));
        self::assertSame([], self::readStoredSession($previousId));
    }

    public function testSetIdOpensTheSessionThatTheStoreHoldsUnderTheId(): void
    {
        // Strict mode, which PHP 8.6 turns on by default, gives a new session another id
        ini_set('session.use_strict_mode', '0');
        session_id($this->newId);
        session_start();
        $_SESSION['user'] = 'two';
        session_write_close();
        session_id('');
        ini_set('session.use_strict_mode', '1');

        $session = new PhpSession($this->cookieConfig);
        $session->set('user', 'one');

        $previousId = $session->getId();

        $session->setId($this->newId);

        self::assertTrue($session->isActive());
        self::assertSame($this->newId, $session->getId());
        self::assertSame(['user' => 'two'], $session->all());
        self::assertSame(['user' => 'two'], self::readStoredSession($this->newId));
        self::assertSame(['user' => 'one'], self::readStoredSession($previousId));
    }

    public function testSetIdToTheCurrentIdKeepsTheSession(): void
    {
        $session = new PhpSession($this->cookieConfig);
        $session->set('user', 'one');
        $session->setId($id = $session->getId());

        self::assertSame(['user' => 'one'], $session->all());
        self::assertSame(['user' => 'one'], self::readStoredSession($id));
    }

    public function testSetGeneratedIdMovesTheValuesToARandomId(): void
    {
        $session = new PhpSession($this->cookieConfig);
        $session->set('user', 'one');

        $previousId = $session->getId();

        $session->setGeneratedId();

        $id = $session->getId();

        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $id);
        self::assertSame(['user' => 'one'], self::readStoredSession($id));
        self::assertSame([], self::readStoredSession($previousId));
    }

    public function testSetIdKeepsTheNewIdInStrictMode(): void
    {
        $strictMode = ini_get('session.use_strict_mode');
        ini_set('session.use_strict_mode', '1');

        try {
            $session = new PhpSession($this->cookieConfig);
            $session->set('user', 'one');
            $session->setId($this->newId);

            self::assertSame($this->newId, $session->getId());
            self::assertSame(['user' => 'one'], $session->all());
            self::assertSame('1', ini_get('session.use_strict_mode'));
        } finally {
            session_destroy();
            ini_set('session.use_strict_mode', (string) $strictMode);
        }
    }

    public function testSetIdMovesASessionWithoutValuesInStrictMode(): void
    {
        $settings = [
            'session.use_strict_mode'   => '1',
            'session.lazy_write'        => '1',
            'session.serialize_handler' => 'php_serialize',
        ];
        $previous = array_map(ini_get(...), array_combine(array_keys($settings), array_keys($settings)));

        array_walk($settings, static fn (string $value, string $name) => ini_set($name, $value));

        // A lazy write skips data that equals what the store returned, as an empty session does here
        session_set_save_handler($store = new LazySessionHandlerFixture('a:0:{}'));

        try {
            $session = new PhpSession($this->cookieConfig);
            $session->setId($this->newId);

            self::assertSame($this->newId, $session->getId());
            self::assertSame([$this->newId => 'a:0:{}'], $store->sessions);
            self::assertSame('1', ini_get('session.lazy_write'));
        } finally {
            session_destroy();
            ini_set('session.save_handler', 'files');
            array_walk($previous, static fn (string|false $value, string $name) => ini_set($name, (string) $value));
        }
    }

    public function testSetIdBeforeTheStartSelectsTheStoredSession(): void
    {
        $session = new PhpSession($this->cookieConfig);
        $session->set('user', 'one');

        $id = $session->getId();

        session_write_close();
        session_id('');

        $session->setId($id);

        self::assertFalse($session->isActive());

        $session->start();

        self::assertSame($id, $session->getId());
        self::assertSame(['user' => 'one'], $session->all());
    }

    public function testSetIdThrowsWhenTheHeadersAreSent(): void
    {
        $session = new PhpSessionWithHeadersSentFixture($this->cookieConfig);

        $this->expectException(SessionIdFailureException::class);

        $session->setId($this->newId);
    }

    public function testSetIdThatFailsRestoresTheSettingsOfPhp(): void
    {
        $strictMode = ini_get('session.use_strict_mode');
        $lazyWrite  = ini_get('session.lazy_write');
        ini_set('session.use_strict_mode', '1');
        ini_set('session.lazy_write', '1');

        $session = new class($this->cookieConfig) extends PhpSession {
            public bool $canStart = true;

            #[Override]
            protected function sessionStart(): bool
            {
                return $this->canStart && parent::sessionStart();
            }
        };

        $session->canStart = false;

        try {
            $session->setId($this->newId);

            self::fail('The session must fail to start under the new id');
        } catch (SessionStartFailureException) {
            self::assertSame('1', ini_get('session.use_strict_mode'));
            self::assertSame('1', ini_get('session.lazy_write'));
        } finally {
            ini_set('session.use_strict_mode', (string) $strictMode);
            ini_set('session.lazy_write', (string) $lazyWrite);
        }
    }

    public function testSetIdThrowsWhenTheStoreKeepsThePreviousSession(): void
    {
        session_set_save_handler(new FailingDestroySessionHandlerFixture());

        // PHP warns about the failure too
        set_error_handler(static fn (): bool => true);

        try {
            $session = new PhpSession($this->cookieConfig);

            $this->expectException(SessionDestroyFailureException::class);

            $session->setId($this->newId);
        } finally {
            restore_error_handler();
            session_write_close();
            ini_set('session.save_handler', 'files');
        }
    }

    public function testStartReadsASessionThatIsActiveAlready(): void
    {
        session_start();
        $_SESSION['user'] = 'one';

        $session = new PhpSession($this->cookieConfig);

        self::assertSame('one', $session->get('user'));

        $session->set('role', 'admin');

        self::assertSame(['user' => 'one', 'role' => 'admin'], $_SESSION);
    }

    public function testStartReadsASessionThatStartedAgain(): void
    {
        $session = new PhpSession($this->cookieConfig);
        $session->set('user', 'one');

        session_write_close();
        session_start();

        $session->start();
        $session->set('role', 'admin');

        self::assertSame(['user' => 'one', 'role' => 'admin'], $_SESSION);

        session_write_close();
        session_start();

        $next = new PhpSession($this->cookieConfig);

        self::assertSame(['user' => 'one', 'role' => 'admin'], $next->all());
    }

    public function testStartGivesTheNextVisitorAnotherSessionThanTheOneLeftOpen(): void
    {
        $previous = new PhpSession($this->cookieConfig);
        $previous->set('user', 'one');

        $id = $previous->getId();

        unset($previous);

        $next = new PhpSession($this->cookieConfig);

        self::assertSame([], $next->all());
        self::assertTrue($next->isActive());
        self::assertNotSame($id, $next->getId());

        $next->destroy();

        self::assertSame(['user' => 'one'], self::readStoredSession($id));
    }

    public function testStartGivesNoVisitorTheSessionThatFailedToClose(): void
    {
        $previous = new PhpSession($this->cookieConfig);
        $previous->set('user', static fn (): string => 'a value that the store cannot hold');

        $id = $previous->getId();

        try {
            new PhpSession($this->cookieConfig);

            self::fail('The session of the previous visitor must fail to close');
        } catch (Exception $exception) {
            self::assertStringContainsString('Closure', $exception->getMessage());
        }

        $next = new PhpSession($this->cookieConfig);

        self::assertSame([], $next->all());
        self::assertNotSame($id, $next->getId());
    }

    public function testStartClosesTheSessionLeftOpenWhenTheHeadersAreSent(): void
    {
        $previous = new PhpSession($this->cookieConfig);
        $previous->set('user', 'one');

        $id = $previous->getId();

        $next = new PhpSessionWithHeadersSentFixture($this->cookieConfig);
        $next->destroy();

        self::assertSame([], $next->all());
        self::assertSame(['user' => 'one'], self::readStoredSession($id));
    }

    public function testSetIdKeepsTheObjectsThatTheCallerHolds(): void
    {
        $cart    = new ArrayObject(['book']);
        $session = new PhpSession($this->cookieConfig);
        $session->set('cart', $cart);

        $session->setId($this->newId);
        $cart->append('pen');

        self::assertSame($cart, $session->get('cart'));

        $stored = self::readStoredSession($this->newId)['cart'];

        self::assertInstanceOf(ArrayObject::class, $stored);
        self::assertSame(['book', 'pen'], $stored->getArrayCopy());
    }

    public function testDestroyEndsTheSessionAndRemovesItFromTheStore(): void
    {
        $session = new PhpSession($this->cookieConfig);
        $session->set('user', 'one');

        $id = $session->getId();

        $session->destroy();

        self::assertFalse($session->isActive());
        self::assertSame('', $session->getId());
        self::assertSame([], $session->all());
        self::assertSame([], self::readStoredSession($id));
    }

    public function testStartAfterDestroyGivesTheSessionANewId(): void
    {
        $strictMode = ini_get('session.use_strict_mode');
        $session    = new class($this->cookieConfig) extends PhpSession {
            public string $createdId = '';

            #[Override]
            public function generateId(): string
            {
                return $this->createdId = parent::generateId();
            }
        };

        $session->destroy();
        ini_set('session.use_strict_mode', '0');

        try {
            $session->start();

            self::assertNotSame('', $session->getId());
            self::assertSame($session->createdId, $session->getId());
        } finally {
            $session->destroy();
            ini_set('session.use_strict_mode', (string) $strictMode);
        }
    }

    public function testASubclassCanOverrideTheStepsOfStart(): void
    {
        // The close step runs only when another manager left its session open
        new PhpSession($this->cookieConfig);

        $session = new class($this->cookieConfig) extends PhpSession {
            /** @var list<string> */
            public array $steps = [];

            #[Override]
            protected function closeLeftOpenSession(): void
            {
                $this->steps[] = 'close';

                parent::closeLeftOpenSession();
            }

            #[Override]
            protected function setSessionCookieParams(): void
            {
                $this->steps[] = 'cookie';

                parent::setSessionCookieParams();
            }

            #[Override]
            protected function replaceEndedSessionId(): void
            {
                $this->steps[] = 'id';

                parent::replaceEndedSessionId();
            }

            #[Override]
            protected function openSession(): void
            {
                $this->steps[] = 'open';

                parent::openSession();
            }
        };

        self::assertSame(['close', 'cookie', 'id', 'open'], $session->steps);
    }

    public function testASubclassCanReadWhetherTheSessionEnded(): void
    {
        $session = new class($this->cookieConfig) extends PhpSession {
            public function hasEnded(): bool
            {
                return $this->isDestroyed;
            }
        };

        self::assertFalse($session->hasEnded());

        $session->destroy();

        self::assertTrue($session->hasEnded());

        $session->start();

        self::assertFalse($session->hasEnded());
    }

    public function testStartAfterDestroyKeepsAnIdThatTheApplicationSet(): void
    {
        $strictMode = ini_get('session.use_strict_mode');
        $session    = new PhpSession($this->cookieConfig);

        $session->destroy();
        ini_set('session.use_strict_mode', '0');

        try {
            $session->setId('chosen-id');
            $session->start();

            self::assertSame('chosen-id', $session->getId());
        } finally {
            $session->destroy();
            ini_set('session.use_strict_mode', (string) $strictMode);
        }
    }

    public function testDestroyOfASessionThatDidNotStartRemovesTheValues(): void
    {
        $session = new PhpSessionWithHeadersSentFixture($this->cookieConfig);
        $session->set('user', 'one');

        $session->destroy();

        self::assertSame([], $session->all());
    }

    public function testConstructorIgnoresTheSessionId(): void
    {
        $session = new PhpSession($this->cookieConfig, 'test-session-id', 'MY_SESSION');

        self::assertNotSame('test-session-id', $session->getId());
        self::assertSame('MY_SESSION', $session->getName());
    }

    public function testSetStoresValue(): void
    {
        $session = new PhpSession($this->cookieConfig);
        $session->set('key', 'value');

        self::assertSame('value', $session->get('key'));
    }

    public function testGetReturnsDefaultForNonExistent(): void
    {
        $session = new PhpSession($this->cookieConfig);

        self::assertSame('default', $session->get('nonexistent', 'default'));
    }

    public function testHasReturnsTrueForExistingItem(): void
    {
        $session = new PhpSession($this->cookieConfig);
        $session->set('key', 'value');

        self::assertTrue($session->has('key'));
    }

    public function testHasReturnsFalseForNonExistentItem(): void
    {
        $session = new PhpSession($this->cookieConfig);

        self::assertFalse($session->has('nonexistent'));
    }

    public function testRemoveReturnsTrueAndRemovesItem(): void
    {
        $session = new PhpSession($this->cookieConfig);
        $session->set('key', 'value');

        self::assertTrue($session->remove('key'));
        self::assertFalse($session->has('key'));
    }

    public function testRemoveReturnsFalseForNonExistent(): void
    {
        $session = new PhpSession($this->cookieConfig);

        self::assertFalse($session->remove('nonexistent'));
    }

    public function testAllReturnsAllData(): void
    {
        $session = new PhpSession($this->cookieConfig);
        $session->set('key1', 'value1');
        $session->set('key2', 'value2');

        self::assertSame(['key1' => 'value1', 'key2' => 'value2'], $session->all());
    }

    public function testClearRemovesAllData(): void
    {
        $session = new PhpSession($this->cookieConfig);
        $session->set('key1', 'value1');
        $session->set('key2', 'value2');

        $session->clear();

        self::assertSame([], $session->all());
    }

    public function testClearRemovesTheValuesOfASessionThatStartedAgain(): void
    {
        $session = new PhpSession($this->cookieConfig);
        $session->set('user', 'one');

        $id = $session->getId();

        // The application restarts the session, so the values of the manager are no longer those of PHP
        session_write_close();
        session_start();

        $session->clear();

        self::assertSame([], $session->all());
        self::assertSame([], self::readStoredSession($id));
    }

    public function testClearOfASessionThatDidNotStartRemovesTheValues(): void
    {
        $session = new PhpSessionWithHeadersSentFixture($this->cookieConfig);
        $session->set('user', 'one');

        $session->clear();

        self::assertSame([], $session->all());
    }

    public function testDestroyRemovesAllData(): void
    {
        $session = new PhpSession($this->cookieConfig);
        $session->set('key1', 'value1');

        $session->destroy();

        self::assertSame([], $session->all());
    }

    public function testStartThrowsSessionStartFailureOnFailure(): void
    {
        $this->expectException(SessionStartFailureException::class);
        $this->expectExceptionMessage('The session failed to start');

        new PhpSessionWithFailingStartFixture($this->cookieConfig);
    }

    public function testGetIdThrowsSessionIdFailureOnFailure(): void
    {
        $session = new PhpSessionWithFailingGetIdFixture($this->cookieConfig);

        $this->expectException(SessionIdFailureException::class);
        $this->expectExceptionMessage('Retrieval of session id failed');

        $session->getId();
    }

    public function testGetNameThrowsSessionNameFailureOnFailure(): void
    {
        $session = new PhpSessionWithFailingGetNameFixture($this->cookieConfig);

        $this->expectException(SessionNameFailureException::class);
        $this->expectExceptionMessage('Retrieval of session id failed');

        $session->getName();
    }

    public function testSetIdThrowsInvalidSessionIdForInvalidId(): void
    {
        $session = new PhpSession($this->cookieConfig);

        $this->expectException(SessionInvalidSessionIdException::class);
        $this->expectExceptionMessage("The session id, 'invalid id with spaces!', is invalid!");

        $session->setId('invalid id with spaces!');
    }

    public function testConstructorThrowsInvalidSessionIdForInvalidId(): void
    {
        $this->expectException(SessionInvalidSessionIdException::class);
        $this->expectExceptionMessage("The session id, 'invalid@id#chars', is invalid!");

        new PhpSession($this->cookieConfig, 'invalid@id#chars');
    }

    public function testSetIdThrowsInvalidSessionIdForTooLongId(): void
    {
        $session = new PhpSession($this->cookieConfig);

        $this->expectException(SessionInvalidSessionIdException::class);

        $session->setId(str_repeat('a', 129));
    }

    public function testSetIdThrowsInvalidSessionIdForEmptyId(): void
    {
        $session = new PhpSession($this->cookieConfig);

        $this->expectException(SessionInvalidSessionIdException::class);

        $session->setId('');
    }
}
