<?php

namespace Tests;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    // Switching users in one test must not carry the previous user's session password hash.
    public function be(Authenticatable $user, $guard = null)
    {
        $this->app['session']->flush();

        return parent::be($user, $guard);
    }
}
