<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Workspace>
 */
class WorkspaceFactory extends Factory
{
    protected $model = Workspace::class;

    public function definition(): array
    {
        $name = fake()->company();

        return [
            'name' => $name,
            'slug' => Workspace::uniqueSlug($name),
            'owner_id' => User::factory(),
            'settings' => [
                'notifications' => [
                    'events' => [],
                ],
            ],
        ];
    }
}
