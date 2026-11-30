<?php

namespace App\Http\Controllers\Order;

use App\Http\Controllers\Controller;
use App\Models\OrderProposal;
use App\Models\ProposalMessage;
use App\Models\Service;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class OrderPortalController extends Controller
{
    private const STATUS_LABELS = [
        OrderProposal::STATUS_PENDING => 'Menunggu Peninjauan',
        OrderProposal::STATUS_NEGOTIATING => 'Negosiasi Harga',
        OrderProposal::STATUS_ACCEPTED => 'Disetujui',
        OrderProposal::STATUS_REJECTED => 'Belum Dapat Diterima',
    ];

    public function index(): RedirectResponse
    {
        return redirect()->route(Auth::guard('client')->check() ? 'order.dashboard' : 'order.login');
    }

    public function dashboard(): Response
    {
        $client = Auth::guard('client')->user();

        $proposals = $client->proposals()->with('service')->latest()->get()
            ->map(fn (OrderProposal $p) => $this->summary($p));

        return Inertia::render('Order/Dashboard', $this->shared() + [
            'proposals' => $proposals,
        ]);
    }

    public function create(): Response
    {
        $services = Service::orderBy('id')->get(['id', 'title', 'unit_label'])->map(fn ($s) => [
            'id' => $s->id,
            'title' => $s->title,
            'unit_label' => $s->unit_label ?: 'unit',
        ]);

        $specLevels = collect(config('hpp.spec_levels'))
            ->map(fn ($v, $k) => ['value' => $k, 'label' => $v['label']])->values();

        return Inertia::render('Order/Create', $this->shared() + [
            'services' => $services,
            'spec_levels' => $specLevels,
            'pending_limit_reached' => $this->pendingCount() >= config('hpp.max_pending_per_client'),
            'max_pending' => config('hpp.max_pending_per_client'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if ($this->pendingCount() >= config('hpp.max_pending_per_client')) {
            return back()->withErrors([
                'service_id' => 'Anda masih memiliki ' . config('hpp.max_pending_per_client') . ' proposal yang menunggu peninjauan. Mohon tunggu tanggapan owner terlebih dahulu.',
            ]);
        }

        $data = $request->validate([
            'service_id' => ['required', 'exists:services,id'],
            'project_name' => ['required', 'string', 'max:150'],
            'location' => ['nullable', 'string', 'max:200'],
            'phone' => ['required', 'string', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'volume' => ['required', 'numeric', 'min:0.01', 'max:10000000'],
            'spec_level' => ['required', Rule::in(array_keys(config('hpp.spec_levels')))],
            'client_budget' => ['required', 'numeric', 'min:1', 'max:999999999999'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'phone.regex' => 'Nomor WhatsApp tidak valid.',
            'client_budget.min' => 'Budget harus lebih dari 0.',
        ]);

        $proposal = new OrderProposal($data);
        $proposal->client_account_id = Auth::guard('client')->id();
        $proposal->setRelation('service', Service::findOrFail($data['service_id']));
        $proposal->reanalyze();
        $proposal->save();

        return redirect()->route('order.show', $proposal->code)
            ->with('order_success', 'Proposal berhasil dikirim. Tim kami akan segera meninjaunya.');
    }

    public function show(string $code): Response
    {
        $proposal = $this->ownProposal($code);

        return Inertia::render('Order/Show', $this->shared() + [
            'proposal' => $this->detail($proposal),
            'flash_success' => session('order_success'),
        ]);
    }

    public function accept(string $code): RedirectResponse
    {
        $proposal = $this->ownProposal($code);
        abort_unless($proposal->status === OrderProposal::STATUS_NEGOTIATING && $proposal->owner_offer, 403);

        DB::transaction(function () use ($proposal) {
            $proposal->update([
                'status' => OrderProposal::STATUS_ACCEPTED,
                'final_price' => $proposal->owner_offer,
                'decided_at' => now(),
            ]);
            $proposal->messages()->create([
                'sender' => 'client',
                'message' => 'Klien menyetujui penawaran owner.',
                'offer_amount' => $proposal->owner_offer,
            ]);
        });

        return back()->with('order_success', 'Anda menyetujui penawaran. Tim kami akan menghubungi Anda untuk langkah selanjutnya.');
    }

    public function counter(Request $request, string $code): RedirectResponse
    {
        $proposal = $this->ownProposal($code);
        abort_unless($proposal->status === OrderProposal::STATUS_NEGOTIATING, 403);

        $data = $request->validate([
            'client_budget' => ['required', 'numeric', 'min:1', 'max:999999999999'],
            'message' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($proposal, $data) {
            $proposal->client_budget = $data['client_budget'];
            $proposal->status = OrderProposal::STATUS_PENDING;
            $proposal->owner_offer = null;
            $proposal->reanalyze();
            $proposal->save();

            $proposal->messages()->create([
                'sender' => 'client',
                'message' => $data['message'] ?? null,
                'offer_amount' => $data['client_budget'],
            ]);
        });

        return back()->with('order_success', 'Penawaran balik Anda telah dikirim ke owner.');
    }

    // ------------------------------------------------------------------

    private function pendingCount(): int
    {
        return OrderProposal::where('client_account_id', Auth::guard('client')->id())
            ->where('status', OrderProposal::STATUS_PENDING)->count();
    }

    private function ownProposal(string $code): OrderProposal
    {
        return OrderProposal::with(['service', 'messages'])
            ->where('client_account_id', Auth::guard('client')->id())
            ->where('code', $code)
            ->firstOrFail();
    }

    private function shared(): array
    {
        $client = Auth::guard('client')->user();

        return [
            'company_settings' => Setting::pluck('value', 'key'),
            'client' => ['name' => $client->name, 'email' => $client->email, 'avatar' => $client->avatar],
        ];
    }

    private function summary(OrderProposal $p): array
    {
        return [
            'code' => $p->code,
            'project_name' => $p->project_name,
            'service' => $p->service?->title,
            'client_budget' => $p->client_budget,
            'owner_offer' => $p->owner_offer,
            'status' => $p->status,
            'status_label' => self::STATUS_LABELS[$p->status] ?? $p->status,
            'created_at' => $p->created_at->format('d M Y'),
        ];
    }

    /** Data proposal untuk klien. TIDAK menyertakan HPP/margin/rekomendasi sistem. */
    private function detail(OrderProposal $p): array
    {
        return $this->summary($p) + [
            'location' => $p->location,
            'phone' => $p->phone,
            'quantity' => $p->quantity,
            'volume' => $p->volume,
            'unit_label' => $p->service?->unit_label ?: 'unit',
            'spec_label' => $p->specLabel(),
            'notes' => $p->notes,
            'final_price' => $p->final_price,
            'messages' => $p->messages->map(fn (ProposalMessage $m) => [
                'id' => $m->id,
                'sender' => $m->sender,
                'message' => $m->message,
                'offer_amount' => $m->offer_amount,
                'created_at' => $m->created_at->format('d M Y, H:i'),
            ])->values(),
        ];
    }
}

