<?php

/**
 * TOBENTO
 *
 * @copyright   Tobias Strub, TOBENTO
 * @license     MIT License, see LICENSE file distributed with this source code.
 * @author      Tobias Strub
 * @link        https://www.tobento.ch
 */

declare(strict_types=1);

namespace Tobento\Service\Cart\Test\Console;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Tobento\Service\Cart\Console\DeleteExpiredCartsCommand;
use Tobento\Service\Cart\Storage\CartRepository;
use Tobento\Service\Cart\Storage\InMemoryStorage;
use Tobento\Service\Cart\Storage\RepositoryStorage;
use Tobento\Service\Cart\Storage\StorageInterface;
use Tobento\Service\Cart\Test\Factory;
use Tobento\Service\Cart\Test\Mock\FailingStorage;
use Tobento\Service\Cart\Test\Mock\FailingTokenStorage;
use Tobento\Service\Cart\Token\CartTokenRepository;
use Tobento\Service\Cart\Token\InMemoryTokenStorage;
use Tobento\Service\Cart\Token\RepositoryTokenStorage;
use Tobento\Service\Cart\Token\TokenStorageInterface;
use Tobento\Service\Clock\FrozenClock;
use Tobento\Service\Console\CommandInterface;
use Tobento\Service\Console\Test\TestCommand;
use Tobento\Service\Container\Container;
use Tobento\Service\Storage\InMemoryStorage as DatabaseStorage;
use Tobento\Service\Storage\Tables\Tables;

class DeleteExpiredCartsCommandTest extends TestCase
{
    public function testThatImplementsCommandInterface()
    {
        $this->assertInstanceOf(CommandInterface::class, new DeleteExpiredCartsCommand());
    }

    public function testHandleMethodDeletesExpiredCartsAndTokensOfRepositoryStorages()
    {
        $databaseStorage = new DatabaseStorage(
            items: [],
            tables: new Tables()
                ->add(table: 'carts', columns: ['id', 'user_id', 'cart', 'updated_at'], primaryKey: 'id')
                ->add(table: 'cart_tokens', columns: ['id', 'cart_id', 'token', 'issued_at', 'expires_at'], primaryKey: 'id'),
        );

        $cartRepository = new CartRepository(storage: $databaseStorage, table: 'carts');
        $tokenRepository = new CartTokenRepository(storage: $databaseStorage, table: 'cart_tokens');
        $cartFactory = Factory::createCartFactory();
        $clock = new FrozenClock(new DateTimeImmutable('2026-03-01 12:00:00'));

        // a cart changed 40 days ago, expired after 30 days, and a cart changed today:
        $oldStorage = new RepositoryStorage(repository: $cartRepository, cartFactory: $cartFactory, lifetime: 2592000, clock: $clock->modify('-40 days'));
        $oldStorage->updateCart(cart: $oldStorage->createCart());

        $storage = new RepositoryStorage(repository: $cartRepository, cartFactory: $cartFactory, lifetime: 2592000, clock: $clock);
        $cart = $storage->updateCart(cart: $storage->createCart());

        // an expired token, a valid one and one without expiry:
        $tokenStorage = new RepositoryTokenStorage(repository: $tokenRepository, clock: $clock);
        $tokenStorage->createToken(cartId: $cart->id(), issuedAt: $clock->now(), expiresAt: $clock->now()->modify('-1 second'));
        $validToken = $tokenStorage->createToken(cartId: $cart->id(), issuedAt: $clock->now(), expiresAt: $clock->now()->modify('+1 day'));
        $unlimitedToken = $tokenStorage->createToken(cartId: $cart->id(), issuedAt: $clock->now(), expiresAt: null);

        $container = new Container();
        $container->set(StorageInterface::class, $storage);
        $container->set(TokenStorageInterface::class, $tokenStorage);

        new TestCommand(command: DeleteExpiredCartsCommand::class)
            ->expectsOutput('Deleted the expired carts of the repository storage.')
            ->expectsOutput('Deleted the expired cart tokens of the repository token storage.')
            ->expectsExitCode(0)
            ->execute($container);

        $this->assertSame([$cart->id()], array_column($cartRepository->findAll()->all(), 'id'));
        // the expired token is deleted, the others are kept:
        $this->assertSame(2, count($tokenRepository->findAll()->all()));
        $this->assertSame($cart->id(), $tokenStorage->fetchToken(id: $validToken->id())->cartId());
        $this->assertSame($cart->id(), $tokenStorage->fetchToken(id: $unlimitedToken->id())->cartId());
    }

    public function testHandleMethodDeletesNoCartsIfStorageHasNoLifetime()
    {
        $databaseStorage = new DatabaseStorage(
            items: [],
            tables: new Tables()->add(table: 'carts', columns: ['id', 'user_id', 'cart', 'updated_at'], primaryKey: 'id'),
        );

        $cartRepository = new CartRepository(storage: $databaseStorage, table: 'carts');
        $clock = new FrozenClock(new DateTimeImmutable('2026-03-01 12:00:00'));

        $oldStorage = new RepositoryStorage(repository: $cartRepository, cartFactory: Factory::createCartFactory(), lifetime: null, clock: $clock->modify('-400 days'));
        $cart = $oldStorage->updateCart(cart: $oldStorage->createCart());

        $container = new Container();
        $container->set(StorageInterface::class, new RepositoryStorage(repository: $cartRepository, cartFactory: Factory::createCartFactory(), lifetime: null, clock: $clock));
        $container->set(TokenStorageInterface::class, new InMemoryTokenStorage(clock: $clock));

        new TestCommand(command: DeleteExpiredCartsCommand::class)
            ->expectsOutput('Deleted the expired carts of the repository storage.')
            ->expectsExitCode(0)
            ->execute($container);

        $this->assertSame([$cart->id()], array_column($cartRepository->findAll()->all(), 'id'));
    }

    public function testHandleMethodInformsIfStoragesDoNotSupportDeleting()
    {
        $container = new Container();
        $container->set(StorageInterface::class, new InMemoryStorage(cartFactory: Factory::createCartFactory(), name: 'inmemory'));
        $container->set(TokenStorageInterface::class, new InMemoryTokenStorage());

        new TestCommand(command: DeleteExpiredCartsCommand::class)
            ->expectsOutput('The inmemory storage does not support deleting expired carts.')
            ->expectsOutput('The inmemory token storage does not support deleting expired cart tokens.')
            ->expectsExitCode(0)
            ->execute($container);
    }

    public function testHandleMethodFailsIfDeletingCartsFails()
    {
        $container = new Container();
        $container->set(StorageInterface::class, new FailingStorage(cartFactory: Factory::createCartFactory(), name: 'failing'));
        $container->set(TokenStorageInterface::class, new InMemoryTokenStorage());

        new TestCommand(command: DeleteExpiredCartsCommand::class)
            ->expectsOutput('Deleting the expired carts of the failing storage failed.')
            ->expectsOutput('The inmemory token storage does not support deleting expired cart tokens.')
            ->expectsExitCode(1)
            ->execute($container);
    }

    public function testHandleMethodFailsIfDeletingTokensFails()
    {
        $container = new Container();
        $container->set(StorageInterface::class, new InMemoryStorage(cartFactory: Factory::createCartFactory(), name: 'inmemory'));
        $container->set(TokenStorageInterface::class, new FailingTokenStorage());

        new TestCommand(command: DeleteExpiredCartsCommand::class)
            ->expectsOutput('The inmemory storage does not support deleting expired carts.')
            ->expectsOutput('Deleting the expired cart tokens of the inmemory token storage failed.')
            ->expectsExitCode(1)
            ->execute($container);
    }

    public function testHandleMethodDeletesTokensEvenIfDeletingCartsFails()
    {
        $databaseStorage = new DatabaseStorage(
            items: [],
            tables: new Tables()->add(table: 'cart_tokens', columns: ['id', 'cart_id', 'token', 'issued_at', 'expires_at'], primaryKey: 'id'),
        );

        $tokenRepository = new CartTokenRepository(storage: $databaseStorage, table: 'cart_tokens');
        $clock = new FrozenClock(new DateTimeImmutable('2026-03-01 12:00:00'));
        $tokenStorage = new RepositoryTokenStorage(repository: $tokenRepository, clock: $clock);
        $tokenStorage->createToken(cartId: 'a3f9c2', issuedAt: $clock->now(), expiresAt: $clock->now()->modify('-1 second'));

        $container = new Container();
        $container->set(StorageInterface::class, new FailingStorage(cartFactory: Factory::createCartFactory(), name: 'failing'));
        $container->set(TokenStorageInterface::class, $tokenStorage);

        new TestCommand(command: DeleteExpiredCartsCommand::class)
            ->expectsOutput('Deleting the expired carts of the failing storage failed.')
            ->expectsOutput('Deleted the expired cart tokens of the repository token storage.')
            ->expectsExitCode(1)
            ->execute($container);

        $this->assertSame([], $tokenRepository->findAll()->all());
    }
}