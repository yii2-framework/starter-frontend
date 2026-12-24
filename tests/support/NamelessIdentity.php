<?php

declare(strict_types=1);

namespace yii2\framework\starter\frontend\tests\support;

use yii\web\IdentityInterface;

/**
 * Identity with only the members {@see IdentityInterface} declares: it has no user name and cannot export its fields.
 */
final readonly class NamelessIdentity implements IdentityInterface
{
    public function __construct(private int $id) {}

    public static function findIdentity($id): IdentityInterface|null
    {
        return null;
    }

    public static function findIdentityByAccessToken($token, $type = null): IdentityInterface|null
    {
        return null;
    }

    public function getAuthKey(): string|null
    {
        return null;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function validateAuthKey($authKey): bool
    {
        return false;
    }
}
