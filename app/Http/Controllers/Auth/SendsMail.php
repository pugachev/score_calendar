<?php

namespace App\Http\Controllers\Auth;

use Closure;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

trait SendsMail
{
    /** メールサーバーの不調で画面ごとエラーにせず、記録だけ残して false を返す */
    private function trySending(Closure $send): bool
    {
        try {
            $send();

            return true;
        } catch (TransportExceptionInterface $e) {
            report($e);

            return false;
        }
    }
}
