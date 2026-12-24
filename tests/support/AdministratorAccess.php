<?php

declare(strict_types=1);

namespace yii2\framework\starter\frontend\tests\support;

use yii\rbac\CheckAccessInterface;

/**
 * Access rules an accounts extension could bring: only the user with the ID `1` has a permission, `viewUsers`.
 */
final class AdministratorAccess implements CheckAccessInterface
{
    /**
     * @param array<array-key, mixed> $params
     */
    public function checkAccess($userId, $permissionName, $params = []): bool
    {
        return (int) $userId === 1 && $permissionName === 'viewUsers';
    }
}
