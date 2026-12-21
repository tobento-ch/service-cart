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

namespace Tobento\Service\Cart\Console;

use Tobento\Service\Cart\Storage\CanDeleteExpiredCarts;
use Tobento\Service\Cart\Storage\StorageInterface;
use Tobento\Service\Cart\Token\CanDeleteExpiredTokens;
use Tobento\Service\Cart\Token\TokenStorageInterface;
use Tobento\Service\Console\AbstractCommand;
use Tobento\Service\Console\InteractorInterface;

/**
 * Deletes the expired carts and cart tokens of the storages supporting it, e.g. run daily by a schedule.
 */
class DeleteExpiredCartsCommand extends AbstractCommand
{
    /**
     * The signature of the console command.
     */
    public const SIGNATURE = '
        cart:purge | Deletes the expired carts and cart tokens.
    ';

    /**
     * Handle the command.
     *
     * @param InteractorInterface $io
     * @param StorageInterface $storage
     * @param TokenStorageInterface $tokenStorage
     * @return int The exit status code:
     *     0 SUCCESS
     *     1 FAILURE If deleting failed
     */
    public function handle(
        InteractorInterface $io,
        StorageInterface $storage,
        TokenStorageInterface $tokenStorage,
    ): int {
        $failed = false;

        if ($storage instanceof CanDeleteExpiredCarts) {
            if ($storage->deleteExpiredCarts()) {
                $io->success(sprintf('Deleted the expired carts of the %s storage.', $storage->name()));
            } else {
                $io->error(sprintf('Deleting the expired carts of the %s storage failed.', $storage->name()));
                $failed = true;
            }
        } else {
            $io->info(sprintf('The %s storage does not support deleting expired carts.', $storage->name()));
        }

        if ($tokenStorage instanceof CanDeleteExpiredTokens) {
            if ($tokenStorage->deleteExpiredTokens()) {
                $io->success(sprintf('Deleted the expired cart tokens of the %s token storage.', $tokenStorage->name()));
            } else {
                $io->error(sprintf('Deleting the expired cart tokens of the %s token storage failed.', $tokenStorage->name()));
                $failed = true;
            }
        } else {
            $io->info(sprintf('The %s token storage does not support deleting expired cart tokens.', $tokenStorage->name()));
        }

        return $failed ? static::FAILURE : static::SUCCESS;
    }
}