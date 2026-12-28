<?php

namespace Tests\Feature;

use App\Models\ClientAccount;
use App\Models\OrderProposal;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderProposalDeadlineTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_can_submit_a_proposal_with_a_deadline(): void
    {
        $deadline = now()->addDays(30)->toDateString();
        $data = $this->proposalData(['deadline' => $deadline]);

        $response = $this->post(route('order.store'), $data);
        $proposal = OrderProposal::query()->firstOrFail();

        $response->assertRedirect(route('order.show', $proposal->code));
        $this->assertSame($deadline, $proposal->deadline->format('Y-m-d'));
    }

    public function test_client_can_submit_a_proposal_without_a_deadline(): void
    {
        $data = $this->proposalData();

        $response = $this->post(route('order.store'), $data);
        $proposal = OrderProposal::query()->firstOrFail();

        $response->assertRedirect(route('order.show', $proposal->code));
        $this->assertNull($proposal->deadline);
    }

    public function test_client_cannot_submit_a_deadline_in_the_past(): void
    {
        $data = $this->proposalData(['deadline' => '2000-01-01']);

        $response = $this->post(route('order.store'), $data);

        $response->assertSessionHasErrors([
            'deadline' => 'Tanggal target selesai tidak boleh sebelum hari ini.',
        ]);
        $this->assertDatabaseMissing('order_proposals', [
            'client_account_id' => ClientAccount::query()->firstOrFail()->id,
        ]);
    }

    private function proposalData(array $overrides = []): array
    {
        $client = ClientAccount::create([
            'google_id' => 'test-google-id',
            'name' => 'Test Client',
            'email' => 'test@example.com',
        ]);
        $service = Service::create([
            'title' => 'Test Service',
            'slug' => 'test-service',
            'unit_label' => 'm2',
            'hpp_per_unit' => 1000,
            'target_margin' => 20,
            'min_margin' => 5,
        ]);

        $this->actingAs($client, 'client');

        return array_replace([
            'project_name' => 'Test Project',
            'phone' => '081234567890',
            'spec_level' => 'standard',
            'client_budget' => 100000,
            'items' => [
                [
                    'service_id' => $service->id,
                    'quantity' => 1,
                    'volume' => 1,
                ],
            ],
        ], $overrides);
    }
}
