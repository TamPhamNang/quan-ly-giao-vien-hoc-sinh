<?php
declare(strict_types=1);

namespace SongKEdu\QuanTriTaiKhoan\Accounts;

final class AuthService
{
    private ?array $user = null;

    public function __construct(private AccountRepository $accounts)
    {
        if (isset($_SESSION['account_id'])) {
            $this->user = $accounts->activeById((int) $_SESSION['account_id']);
            if ($this->user === null || Role::tryFrom($this->user['vai_tro']) === null
                || !hash_equals(hash('sha256',$this->user['mat_khau_bam']),$_SESSION['password_version'] ?? '')) {
                unset($_SESSION['account_id'],$_SESSION['password_version']);
                $this->user = null;
            } else {
                unset($this->user['mat_khau_bam']);
            }
        }
    }

    public function login(string $login, string $password): bool
    {
        $account = $this->accounts->activeByLogin($login);
        if ($account === null || !password_verify($password, $account['mat_khau_bam'])) {
            return false;
        }
        if (Role::tryFrom($account['vai_tro']) === null) {
            return false;
        }
        $_SESSION = ['account_id' => (int) $account['id']];
        $this->refreshPasswordSession($account['mat_khau_bam']);
        unset($account['mat_khau_bam']);
        $this->user = $account;
        return true;
    }

    public function refreshPasswordSession(string $hash): void
    {
        session_regenerate_id(true);
        $_SESSION['password_version'] = hash('sha256',$hash);
    }

    public function user(): ?array
    {
        return $this->user;
    }

    public function role(): ?Role
    {
        return $this->user === null ? null : Role::tryFrom($this->user['vai_tro']);
    }

    public function logout(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
        $this->user = null;
    }
}
