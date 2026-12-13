<?php

namespace Database\Factories;

use App\Enums\ProjectStatus;
use App\Enums\ScopeItemType;
use App\Enums\ScopeVersionStatus;
use App\Models\Project;
use App\Models\ScopeVersion;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->words(3, true),
            'client_name' => fake()->name(),
            'client_email' => fake()->safeEmail(),
            'description' => fake()->sentence(12),
            'price' => fake()->numberBetween(20000, 300000),
            'currency' => 'PKR',
            'deadline' => now()->addDays(fake()->numberBetween(14, 60)),
            'status' => ProjectStatus::Draft,
        ];
    }

    /** Project with a version 1 that is still being written. */
    public function withDraftScope(?array $items = null): static
    {
        return $this->afterCreating(function (Project $project) use ($items) {
            $version = $project->scopeVersions()->create([
                'version_number' => 1,
                'status' => ScopeVersionStatus::Draft,
            ]);

            self::createItems($version, $items ?? self::defaultItems());
        });
    }

    /** Project whose version 1 was submitted and waits for the client. */
    public function awaitingApproval(?array $items = null): static
    {
        return $this->state(fn () => ['status' => ProjectStatus::AwaitingApproval])
            ->afterCreating(function (Project $project) use ($items) {
                $version = $project->scopeVersions()->create([
                    'version_number' => 1,
                    'status' => ScopeVersionStatus::PendingApproval,
                    'submitted_at' => now(),
                ]);

                self::createItems($version, $items ?? self::defaultItems());
            });
    }

    /** Active project whose version 1 is approved and locked. */
    public function withApprovedScope(?array $items = null): static
    {
        return $this->state(fn () => ['status' => ProjectStatus::Active])
            ->afterCreating(function (Project $project) use ($items) {
                $version = $project->scopeVersions()->create([
                    'version_number' => 1,
                    'status' => ScopeVersionStatus::Approved,
                    'submitted_at' => now()->subDays(5),
                    'approved_at' => now()->subDays(4),
                    'approved_by_name' => $project->client_name,
                    'approved_by_ip' => '127.0.0.1',
                ]);

                self::createItems($version, $items ?? self::defaultItems());
            });
    }

    /**
     * Each item is an array with keys: type (ScopeItemType), title, description (optional).
     */
    public static function createItems(ScopeVersion $version, array $items): void
    {
        foreach (array_values($items) as $index => $item) {
            $version->items()->create([
                'type' => $item['type'],
                'title' => $item['title'],
                'description' => $item['description'] ?? null,
                'position' => $index + 1,
            ]);
        }
    }

    /** Two deliverables and one exclusion. */
    private static function defaultItems(): array
    {
        return [
            [
                'type' => ScopeItemType::Deliverable,
                'title' => 'Home page design',
                'description' => 'One responsive home page.',
            ],
            [
                'type' => ScopeItemType::Deliverable,
                'title' => 'Contact form',
                'description' => 'A form that sends messages to the client email.',
            ],
            [
                'type' => ScopeItemType::Exclusion,
                'title' => 'Online payments',
                'description' => 'Payment gateways are not included.',
            ],
        ];
    }
}
