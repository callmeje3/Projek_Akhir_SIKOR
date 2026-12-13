<?php

namespace App\Http\Controllers;

use App\Exports\FinancialReportExport;
use App\Http\Requests\MonthlyReportFilterRequest;
use App\Models\Category;
use App\Models\Transaction;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    /**
     * Nama bulan berbahasa Indonesia untuk filter dan judul laporan.
     *
     * @var array<int, string>
     */
    private const MONTH_NAMES = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    public function __construct(private readonly ReportService $reportService) {}

    /**
     * Tampilkan laporan keuangan bulanan dengan filter bulan, tahun, jenis, dan kategori.
     */
    public function index(MonthlyReportFilterRequest $request): View
    {
        $data = $this->reportData($request);

        $transactions = $this->reportService
            ->query($data['filters'])
            ->paginate(20)
            ->withQueryString();

        return view('reports.index', $data + [
            'transactions' => $transactions,
        ]);
    }

    /**
     * Halaman cetak ramah printer (tanpa sidebar dan navbar).
     */
    public function printReport(MonthlyReportFilterRequest $request): View
    {
        $data = $this->reportData($request);

        return view('reports.print', $data + [
            'transactions' => $this->reportService->query($data['filters'])->get(),
        ]);
    }

    /**
     * Unduh laporan sebagai PDF.
     */
    public function pdf(MonthlyReportFilterRequest $request): Response
    {
        $data = $this->reportData($request);
        $data['transactions'] = $this->reportService->query($data['filters'])->get();

        $pdf = Pdf::loadView('reports.pdf', $data)->setPaper('a4', 'landscape');

        return $pdf->download($this->fileName('pdf', $data['month'], $data['year']));
    }

    /**
     * Unduh laporan sebagai Excel.
     */
    public function excel(MonthlyReportFilterRequest $request): BinaryFileResponse
    {
        $data = $this->reportData($request);
        $data['transactions'] = $this->reportService->query($data['filters'])->get();

        return Excel::download(
            new FinancialReportExport($data),
            $this->fileName('xlsx', $data['month'], $data['year']),
        );
    }

    /**
     * Data bersama untuk tampilan HTML, cetak, PDF, dan Excel.
     *
     * @return array<string, mixed>
     */
    private function reportData(MonthlyReportFilterRequest $request): array
    {
        $filters = $request->validated();
        [$month, $year, $periodStart, $periodEnd] = $this->resolvePeriod($filters);

        $filters['month'] = $month;
        $filters['year'] = $year;
        $filters['date_from'] = $periodStart->format('Y-m-d');
        $filters['date_to'] = $periodEnd->format('Y-m-d');

        $type = $filters['type'] ?? null;
        $categoryId = isset($filters['category_id']) ? (int) $filters['category_id'] : null;

        $category = $categoryId !== null ? Category::query()->find($categoryId) : null;

        return [
            'filters' => $filters,
            'month' => $month,
            'year' => $year,
            'months' => self::MONTH_NAMES,
            'years' => $this->availableYears($year),
            'type' => $type,
            'categoryId' => $categoryId,
            'category' => $category,
            'categories' => Category::query()
                ->when($type !== null, fn ($query) => $query->where('type', $type))
                ->orderBy('type')
                ->orderBy('name')
                ->get(),
            'summary' => $this->reportService->summary($filters),
            'periodLabel' => $this->periodLabel($month, $year),
            'periodStartLabel' => $periodStart->format('d-m-Y'),
            'reportLabel' => $this->reportLabel($type),
            'categoryLabel' => $category?->name ?? 'Semua kategori',
            'generatedAt' => now(),
        ];
    }

    /**
     * Tentukan bulan dan tahun laporan.
     *
     * Tanpa parameter, laporan memakai bulan transaksi aktif terbaru agar
     * halaman langsung menampilkan data yang tersedia.
     *
     * @param  array<string, mixed>  $filters
     * @return array{0: int, 1: int, 2: CarbonImmutable, 3: CarbonImmutable}
     */
    private function resolvePeriod(array $filters): array
    {
        $month = isset($filters['month']) ? (int) $filters['month'] : null;
        $year = isset($filters['year']) ? (int) $filters['year'] : null;

        if ($month === null || $year === null) {
            $latestDate = Transaction::query()
                ->where('status', 'active')
                ->max('transaction_date');

            $reference = $latestDate !== null
                ? CarbonImmutable::parse($latestDate)
                : CarbonImmutable::now();

            $month ??= (int) $reference->format('n');
            $year ??= (int) $reference->format('Y');
        }

        $periodStart = CarbonImmutable::create($year, $month, 1)->startOfDay();

        return [$month, $year, $periodStart, $periodStart->endOfMonth()];
    }

    /**
     * Daftar tahun yang memiliki transaksi aktif.
     *
     * @return array<int, int>
     */
    private function availableYears(int $selectedYear): array
    {
        $years = Transaction::query()
            ->where('status', 'active')
            ->select('transaction_date')
            ->distinct()
            ->orderByDesc('transaction_date')
            ->pluck('transaction_date')
            ->map(fn (mixed $date): int => (int) CarbonImmutable::parse((string) $date)->format('Y'))
            ->unique()
            ->values()
            ->all();

        if (! in_array($selectedYear, $years, true)) {
            $years[] = $selectedYear;
            rsort($years);
        }

        return $years;
    }

    /**
     * Label jenis laporan yang dipilih.
     */
    private function reportLabel(?string $type): string
    {
        return match ($type) {
            'income' => 'Laporan Pemasukan',
            'expense' => 'Laporan Pengeluaran',
            default => 'Laporan Seluruh Transaksi',
        };
    }

    /**
     * Label bulan dan tahun laporan.
     */
    private function periodLabel(int $month, int $year): string
    {
        return self::MONTH_NAMES[$month].' '.$year;
    }

    /**
     * Nama file unduhan yang menyertakan periode laporan.
     */
    private function fileName(string $extension, int $month, int $year): string
    {
        return sprintf('laporan-keuangan-%04d-%02d.%s', $year, $month, $extension);
    }
}
