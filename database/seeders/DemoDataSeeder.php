<?php

namespace Database\Seeders;

use App\Enums\AiVerdict;
use App\Enums\ChangeRequestStatus;
use App\Enums\ScopeItemType;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        // Run once only. Use "php artisan migrate:fresh --seed" to start again.
        if (User::where('email', 'admin@scopeanchor.test')->exists()) {
            return;
        }

        // Both accounts use the password: password
        User::factory()->admin()->create([
            'name' => 'Admin',
            'email' => 'admin@scopeanchor.test',
        ]);

        $freelancer = User::factory()->create([
            'name' => 'Demo Freelancer',
            'email' => 'freelancer@scopeanchor.test',
        ]);

        // Project 1: active, with an approved scope and three change requests.
        $bakery = Project::factory()
            ->for($freelancer)
            ->withApprovedScope($this->bakeryItems())
            ->create([
                'title' => 'Bakery Website',
                'client_name' => 'Sana Bakers',
                'client_email' => 'sana@example.com',
                'description' => 'A five page website for a local bakery.',
                'price' => 150000,
                'currency' => 'PKR',
                'deadline' => now()->addDays(30),
            ]);

        $version = $bakery->approvedVersion;
        $items = $version->items->keyBy('title');

        // 1. Waiting for the freelancer to decide. AI says it is extra work.
        $bakery->changeRequests()->create([
            'scope_version_id' => $version->id,
            'client_message' => 'Can you also add an online ordering page where customers can pay by card?',
            'ai_verdict' => AiVerdict::Extra,
            'ai_reason' => 'Online payments are listed as an exclusion in the approved scope.',
            'ai_matched_item_id' => $items['Online payments']->id,
            'ai_status' => 'ok',
            'status' => ChangeRequestStatus::PendingReview,
        ]);

        // 2. Freelancer decided it is extra work. Waiting for the client.
        $bakery->changeRequests()->create([
            'scope_version_id' => $version->id,
            'client_message' => 'We would like a blog section with five posts.',
            'ai_verdict' => AiVerdict::Extra,
            'ai_reason' => 'A blog is not part of the approved pages.',
            'ai_status' => 'ok',
            'status' => ChangeRequestStatus::AwaitingClient,
            'title' => 'Blog section with 5 posts',
            'extra_cost' => 25000,
            'extra_days' => 5,
            'freelancer_note' => 'Includes the blog design and setup. You provide the post text.',
            'decided_at' => now(),
        ]);

        // 3. Already covered by the scope. Closed as included.
        $bakery->changeRequests()->create([
            'scope_version_id' => $version->id,
            'client_message' => 'Can you add a Gallery page with 12 photos?',
            'ai_verdict' => AiVerdict::Included,
            'ai_reason' => 'A Gallery page is already an approved deliverable.',
            'ai_matched_item_id' => $items['Gallery page']->id,
            'ai_status' => 'ok',
            'status' => ChangeRequestStatus::ClosedIncluded,
            'decided_at' => now(),
        ]);

        $logs = [
            ['freelancer', $freelancer->id, 'project_created', 'Project created.'],
            ['freelancer', $freelancer->id, 'scope_submitted', 'Scope version 1 sent to the client for approval.'],
            ['client', null, 'scope_approved', 'Scope version 1 approved by Sana Bakers.'],
            ['freelancer', $freelancer->id, 'change_request_created', 'Change request created: online ordering page.'],
            ['freelancer', $freelancer->id, 'change_request_sent', 'Extra work "Blog section with 5 posts" sent to the client.'],
        ];

        foreach ($logs as [$actorType, $actorId, $action, $description]) {
            $bakery->activityLogs()->create([
                'actor_type' => $actorType,
                'actor_id' => $actorId,
                'action' => $action,
                'description' => $description,
            ]);
        }

        // Project 2: still a draft scope, nothing sent to the client yet.
        Project::factory()
            ->for($freelancer)
            ->withDraftScope([
                [
                    'type' => ScopeItemType::Deliverable,
                    'title' => 'Portfolio home page',
                    'description' => 'One page with projects and contact details.',
                ],
                [
                    'type' => ScopeItemType::Exclusion,
                    'title' => 'Hosting and domain',
                    'description' => 'The client buys hosting and the domain name.',
                ],
            ])
            ->create([
                'title' => 'Portfolio Website',
                'client_name' => 'Ali Khan',
                'client_email' => 'ali@example.com',
                'description' => 'A simple portfolio site for a photographer.',
                'price' => 60000,
                'currency' => 'PKR',
                'deadline' => now()->addDays(21),
            ]);
    }

    private function bakeryItems(): array
    {
        return [
            ['type' => ScopeItemType::Deliverable, 'title' => 'Home page', 'description' => 'Landing page with a hero image and opening hours.'],
            ['type' => ScopeItemType::Deliverable, 'title' => 'Menu page', 'description' => 'Cakes, bread and drinks with prices.'],
            ['type' => ScopeItemType::Deliverable, 'title' => 'About page', 'description' => 'Story of the bakery and the team.'],
            ['type' => ScopeItemType::Deliverable, 'title' => 'Contact page', 'description' => 'Contact form, phone number and a map.'],
            ['type' => ScopeItemType::Deliverable, 'title' => 'Gallery page', 'description' => 'A photo gallery with photos supplied by the client.'],
            ['type' => ScopeItemType::Deliverable, 'title' => 'Responsive design', 'description' => 'Works on phones, tablets and desktops.'],
            ['type' => ScopeItemType::Note, 'title' => 'Two rounds of revisions', 'description' => 'Two rounds of changes are included in the price.'],
            ['type' => ScopeItemType::Exclusion, 'title' => 'Online payments', 'description' => 'Payment gateways and online ordering are not included.'],
            ['type' => ScopeItemType::Exclusion, 'title' => 'Logo design', 'description' => 'The client supplies the logo.'],
            ['type' => ScopeItemType::Exclusion, 'title' => 'Hosting and domain', 'description' => 'The client buys hosting and the domain name.'],
        ];
    }
}
