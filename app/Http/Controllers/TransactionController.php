<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTransactionRequest;
use App\Http\Requests\UpdateTransactionRequest;
use App\Models\Activity;
use App\Models\Category;
use App\Models\Member;
use App\Models\Transaction;
use App\Services\BalanceService;
use App\Services\TransactionService;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

abstract class TransactionController extends Controller
{
    /**
     * Jenis transaksi yang ditangani controller ini: income atau expense.
     */
    abstract protected function type(): string;

    /**
     * Label tampilan untuk jenis transaksi.
     */
    abstract protected function label(): string;

    /**
     * Prefix nama route: income atau expense.
     */
    abstract protected function routePrefix(): string;

    public function index(Request $request): View
    {
        $searchParameter = $request->query('search');
        $search = is_string($searchParameter) ? trim($searchParameter) : '';
        $categoryParameter = $request->query('category_id');
        $statusParameter = $request->query('status');
        $status = is_string($statusParameter) ? $statusParameter : null;
        $dateFrom = $this->filterDate($request->query('date_from'));
        $dateTo = $this->filterDate($request->query('date_to'));

        $transactions = Transaction::query()
            ->where('type', $this->type())
            ->with(['category', 'member', 'user'])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('transaction_number', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhereHas('category', fn (Builder $categoryQuery) => $categoryQuery->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('member', fn (Builder $memberQuery) => $memberQuery->where('full_name', 'like', "%{$search}%"));
                });
            })
            ->when(is_numeric($categoryParameter), function (Builder $query) use ($categoryParameter): void {
                $query->where('category_id', (int) $categoryParameter);
            })
            ->when(in_array($status, ['active', 'cancelled'], true), function (Builder $query) use ($status): void {
                $query->where('status', $status);
            })
            ->when($dateFrom !== null, function (Builder $query) use ($dateFrom): void {
                $query->whereDate('transaction_date', '>=', $dateFrom);
            })
            ->when($dateTo !== null, function (Builder $query) use ($dateTo): void {
                $query->whereDate('transaction_date', '<=', $dateTo);
            })
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $categories = Category::query()
            ->where('type', $this->type())
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        return view('transactions.index', $this->typeData() + [
            'transactions' => $transactions,
            'categories' => $categories,
            'search' => $search,
            'categoryId' => is_numeric($categoryParameter) ? (int) $categoryParameter : null,
            'status' => $status,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'totals' => BalanceService::totals(),
        ]);
    }

    public function create(): View
    {
        return view('transactions.form', $this->formData(new Transaction([
            'type' => $this->type(),
            'transaction_date' => today(),
            'status' => 'active',
        ])));
    }

    public function store(StoreTransactionRequest $request, TransactionService $service): RedirectResponse
    {
        $data = $request->validated();
        $proof = $data['proof'] ?? null;
        unset($data['proof']);

        $transaction = $service->create($this->type(), $data, $request->user(), $proof);

        $this->recordActivity(
            $request,
            'created',
            'transaction',
            "{$this->label()} {$transaction->transaction_number} ditambahkan.",
        );

        return redirect()
            ->route($this->routePrefix().'.show', $transaction)
            ->with('success', "{$this->label()} berhasil disimpan.");
    }

    public function show(Transaction $transaction): View
    {
        $this->ensureTransactionType($transaction);

        $transaction->load([
            'category',
            'member',
            'activity',
            'user',
            'logs' => fn (HasMany $query) => $query->with('user')->orderByDesc('created_at')->orderByDesc('id'),
        ]);

        return view('transactions.show', $this->typeData() + [
            'transaction' => $transaction,
            'logFieldLabels' => [
                'transaction_number' => 'Nomor',
                'type' => 'Jenis',
                'transaction_date' => 'Tanggal',
                'amount' => 'Nominal',
                'description' => 'Deskripsi',
                'category_name' => 'Kategori',
                'member_name' => 'Anggota',
                'activity_name' => 'Kegiatan',
                'proof_path' => 'Bukti',
                'status' => 'Status',
                'cancelled_at' => 'Dibatalkan pada',
            ],
        ]);
    }

    public function edit(Transaction $transaction): View|RedirectResponse
    {
        $this->ensureTransactionType($transaction);

        if ($transaction->status !== 'active') {
            return redirect()
                ->route($this->routePrefix().'.show', $transaction)
                ->withErrors(['transaction' => 'Transaksi yang dibatalkan tidak dapat diubah.']);
        }

        return view('transactions.form', $this->formData($transaction));
    }

    public function update(UpdateTransactionRequest $request, Transaction $transaction, TransactionService $service): RedirectResponse
    {
        $this->ensureTransactionType($transaction);

        $data = $request->validated();
        $proof = $data['proof'] ?? null;
        unset($data['proof']);

        $service->update($transaction, $data, $request->user(), $proof);

        $this->recordActivity(
            $request,
            'updated',
            'transaction',
            "{$this->label()} {$transaction->transaction_number} diperbarui.",
        );

        return redirect()
            ->route($this->routePrefix().'.show', $transaction)
            ->with('success', "{$this->label()} berhasil diperbarui.");
    }

    public function destroy(Request $request, Transaction $transaction, TransactionService $service): RedirectResponse
    {
        $this->ensureTransactionType($transaction);

        $number = $transaction->transaction_number;
        $service->delete($transaction);

        $this->recordActivity(
            $request,
            'deleted',
            'transaction',
            "Transaksi {$number} dihapus permanen.",
        );

        return redirect()
            ->route($this->routePrefix().'.index')
            ->with('success', 'Transaksi berhasil dihapus.');
    }

    public function cancel(Request $request, Transaction $transaction, TransactionService $service): RedirectResponse
    {
        $this->ensureTransactionType($transaction);

        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $service->cancel($transaction, $request->user(), $validated['note'] ?? null);

        $this->recordActivity(
            $request,
            'cancelled',
            'transaction',
            "Transaksi {$transaction->transaction_number} dibatalkan.",
        );

        return redirect()
            ->route($this->routePrefix().'.show', $transaction)
            ->with('success', 'Transaksi berhasil dibatalkan.');
    }

    /**
     * Data yang dipakai halaman index/detail.
     *
     * @return array<string, string>
     */
    private function typeData(): array
    {
        return [
            'type' => $this->type(),
            'label' => $this->label(),
            'routePrefix' => $this->routePrefix(),
        ];
    }

    /**
     * Data yang dipakai form create/edit.
     *
     * @return array<string, mixed>
     */
    private function formData(Transaction $transaction): array
    {
        return $this->typeData() + [
            'transaction' => $transaction,
            'categories' => Category::query()
                ->where('type', $this->type())
                ->orderByDesc('is_active')
                ->orderBy('name')
                ->get(),
            'members' => Member::query()->orderBy('full_name')->get(),
            'activities' => Activity::query()->orderByDesc('start_date')->get(),
        ];
    }

    private function ensureTransactionType(Transaction $transaction): void
    {
        abort_unless($transaction->type === $this->type(), 404);
    }

    /**
     * Terima hanya tanggal berformat YYYY-MM-DD yang valid.
     */
    private function filterDate(mixed $value): ?string
    {
        if (! is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value ? $value : null;
    }
}
