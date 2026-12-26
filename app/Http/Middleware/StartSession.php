<?php

namespace App\Http\Middleware;

use Illuminate\Contracts\Session\Session;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession as Middleware;

/**
 * Keeps background reloads (deferred props, cover photo polling) from using up
 * one-time session data, such as the validation errors and toasts of a save
 * made at the same moment. Those reloads neither see flash data nor write the
 * session back, which could also overwrite what the save just stored.
 */
class StartSession extends Middleware
{
    /** Sent by resources/js/lib/backgroundReloads.ts. */
    public const BACKGROUND_HEADER = 'X-Background-Reload';

    /**
     * @param  Session  $session
     * @return Session
     */
    protected function startSession(Request $request, $session)
    {
        $session = parent::startSession($request, $session);

        if ($this->isBackgroundReload($request)) {
            $session->forget($session->get('_flash.old', []));
        }

        return $session;
    }

    /**
     * @param  Request  $request
     */
    protected function saveSession($request): void
    {
        $session = $this->manager->driver();

        // A new session id (first visit, "remember me" login) must be stored.
        $isExistingSession = $request->cookies->get($session->getName()) === $session->getId();

        if ($this->isBackgroundReload($request) && $isExistingSession) {
            return;
        }

        parent::saveSession($request);
    }

    private function isBackgroundReload(Request $request): bool
    {
        return $request->isMethod('GET') && $request->hasHeader(self::BACKGROUND_HEADER);
    }
}
