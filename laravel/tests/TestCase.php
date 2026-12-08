<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Feature tests check the HTML from Laravel; they do not need `npm run build`.
        $this->withoutVite();
    }

    /** A fictional student account (Lab 7 roles). */
    protected function student(array $attributes = []): User
    {
        return User::factory()->student()->create($attributes);
    }

    /** A fictional organizer account (Lab 7 roles). */
    protected function organizer(array $attributes = []): User
    {
        return User::factory()->organizer()->create($attributes);
    }
}
