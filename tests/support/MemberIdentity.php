<?php

declare(strict_types=1);

namespace yii2\framework\starter\frontend\tests\support;

use yii\base\Model;
use yii\web\IdentityInterface;

/**
 * Identity an accounts extension could bring: it has a user name, can export its fields and holds a password hash.
 *
 * The ID `1` is the user `admin`; every other ID is the user `member`.
 */
final class MemberIdentity extends Model implements IdentityInterface
{
    public string $email = '';
    public int $id = 0;
    public string $password_hash = 'secret-hash';
    public string $username = '';

    public static function findIdentity($id): self
    {
        $username = (int) $id === 1 ? 'admin' : 'member';

        return new self(['id' => (int) $id, 'email' => "{$username}@example.com", 'username' => $username]);
    }

    public static function findIdentityByAccessToken($token, $type = null): null
    {
        return null;
    }

    public function getAuthKey(): string
    {
        return "key-{$this->id}";
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function validateAuthKey($authKey): bool
    {
        return $authKey === $this->getAuthKey();
    }
}
