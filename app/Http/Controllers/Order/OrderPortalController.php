<?php

namespace App\Http\Controllers\Order;

use App\Http\Controllers\Controller;
use App\Models\OrderProposal;
use App\Models\OrderProposalItem;
use App\Models\ProposalMessage;
use App\Models\Service;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

        $proposals = $client->proposals()->with(['service', 'items.service'])->latest()->get()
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
            'tax_label' => config('hpp.tax_label', 'PPh 2,2%'),
            'pending_limit_reached' => $this->pendingCount() >= config('hpp.max_pending_per_client'),
            'max_pending' => config('hpp.max_pending_per_client'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if ($this->pendingCount() >= config('hpp.max_pending_per_client')) {
            return back()->withErrors([
                'items' => 'Anda masih memiliki ' . config('hpp.max_pending_per_client') . ' proposal yang menunggu peninjauan. Mohon tunggu tanggapan owner terlebih dahulu.',
            ]);
        }

        $data = $request->validate([
            'project_name' => ['required', 'string', 'max:150'],
            'deadline' => ['nullable', 'date', 'after_or_equal:today'],
            'location' => ['nullable', 'string', 'max:200'],
            'phone' => ['required', 'string', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'spec_level' => ['required', Rule::in(array_keys(config('hpp.spec_levels')))],
            'client_budget' => ['required', 'numeric', 'min:1', 'max:9999999999999'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'rab_file' => ['nullable', 'file', 'mimes:xlsx,xls,csv,pdf', 'max:10240'],
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*.service_id' => ['required', 'exists:services,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.volume' => ['required', 'numeric', 'min:0.01', 'max:10000000'],
        ], [
            'phone.regex' => 'Nomor WhatsApp tidak valid.',
            'deadline.after_or_equal' => 'Tanggal target selesai tidak boleh sebelum hari ini.',
            'client_budget.min' => 'Budget harus lebih dari 0.',
            'items.required' => 'Pilih minimal 1 divisi pekerjaan.',
            'items.*.service_id.required' => 'Layanan pada setiap divisi wajib dipilih.',
            'rab_file.mimes' => 'File RAB harus berformat Excel (.xlsx, .xls), CSV, atau PDF.',
            'rab_file.max' => 'Ukuran file RAB maksimal 10 MB.',
        ]);

        $servicesById = Service::whereIn('id', collect($data['items'])->pluck('service_id'))->get()->keyBy('id');

        $rawItems = collect($data['items'])->map(fn (array $row) => [
            'service' => $servicesById[$row['service_id']],
            'quantity' => (int) $row['quantity'],
            'volume' => (float) $row['volume'],
        ])->all();

        $rabPath = null;
        $rabOriginalName = null;
        if ($request->hasFile('rab_file')) {
            $file = $request->file('rab_file');
            $rabOriginalName = $file->getClientOriginalName();
            $rabPath = $file->store('rab_attachments', 'public');
        }

        $proposal = DB::transaction(function () use ($data, $rawItems, $rabPath, $rabOriginalName) {
            $firstItem = $rawItems[0];

            $proposal = new OrderProposal([
                'service_id' => $firstItem['service']->id,
                'project_name' => $data['project_name'],
                'deadline' => $data['deadline'] ?? null,
                'location' => $data['location'] ?? null,
                'phone' => $data['phone'],
                'quantity' => (int) collect($rawItems)->sum('quantity'),
                'volume' => (float) collect($rawItems)->sum(fn ($i) => $i['quantity'] * $i['volume']),
                'spec_level' => $data['spec_level'],
                'client_budget' => $data['client_budget'],
                'notes' => $data['notes'] ?? null,
                'rab_attachment' => $rabPath,
                'rab_original_name' => $rabOriginalName,
                'tax_rate' => (float) config('hpp.tax_rate', 2.2),
            ]);

            $proposal->client_account_id = Auth::guard('client')->id();
            $result = $proposal->reanalyze($rawItems);
            $proposal->save();

            foreach ($result['items'] as $analyzedItem) {
                $proposal->items()->create($analyzedItem);
            }

            return $proposal;
        });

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

    public function downloadRab(string $code): StreamedResponse
    {
        $proposal = $this->ownProposal($code);
        abort_unless($proposal->rab_attachment && Storage::disk('public')->exists($proposal->rab_attachment), 404);

        return Storage::disk('public')->download(
            $proposal->rab_attachment,
            $proposal->rab_original_name ?: basename($proposal->rab_attachment)
        );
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
            'client_budget' => ['required', 'numeric', 'min:1', 'max:9999999999999'],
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
        return OrderProposal::with(['service', 'items.service', 'messages'])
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
            'deadline' => $p->deadline?->format('d M Y'),
            'service' => $p->serviceSummary(),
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
        $items = $p->items->map(fn (OrderProposalItem $i) => [
            'id' => $i->id,
            'service' => $i->service?->title ?? '-',
            'quantity' => $i->quantity,
            'volume' => $i->volume,
            'unit_label' => $i->unit_label ?: ($i->service?->unit_label ?: 'unit'),
        ])->values();

        return $this->summary($p) + [
            'location' => $p->location,
            'phone' => $p->phone,
            'quantity' => $p->quantity,
            'volume' => $p->volume,
            'unit_label' => $p->service?->unit_label ?: 'unit',
            'spec_label' => $p->specLabel(),
            'notes' => $p->notes,
            'rab_original_name' => $p->rab_original_name,
            'rab_download_url' => $p->rab_attachment ? route('order.rab.download', $p->code) : null,
            'items' => $items,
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
