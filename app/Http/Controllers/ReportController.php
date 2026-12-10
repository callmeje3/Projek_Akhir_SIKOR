<?php

namespace App\Http\Controllers;

use App\Exports\FinancialReportExport;
use App\Http\Requests\ReportFilterRequest;
use App\Models\Category;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reportService) {}

    /**
     * Tampilkan laporan keuangan dengan filter periode, jenis, dan kategori.
     */
    public function index(ReportFilterRequest $request): View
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
    public function printReport(ReportFilterRequest $request): View
    {
        $data = $this->reportData($request);

        return view('reports.print', $data + [
            'transactions' => $this->reportService->query($data['filters'])->get(),
        ]);
    }

    /**
     * Unduh laporan sebagai PDF.
     */
    public function pdf(ReportFilterRequest $request): Response
    {
        $data = $this->reportData($request);
        $data['transactions'] = $this->reportService->query($data['filters'])->get();

        $pdf = Pdf::loadView('reports.pdf', $data)->setPaper('a4', 'landscape');

        return $pdf->download($this->fileName('pdf'));
    }

    /**
     * Unduh laporan sebagai Excel.
     */
    public function excel(ReportFilterRequest $request): BinaryFileResponse
    {
        $data = $this->reportData($request);
        $data['transactions'] = $this->reportService->query($data['filters'])->get();

        return Excel::download(new FinancialReportExport($data), $this->fileName('xlsx'));
    }

    /**
     * Data bersama untuk tampilan HTML, cetak, PDF, dan Excel.
     *
     * @return array<string, mixed>
     */
    private function reportData(ReportFilterRequest $request): array
    {
        $filters = $request->validated();
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;
        $type = $filters['type'] ?? null;
        $categoryId = isset($filters['category_id']) ? (int) $filters['category_id'] : null;

        $category = $categoryId !== null ? Category::query()->find($categoryId) : null;

        return [
            'filters' => $filters,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'type' => $type,
            'categoryId' => $categoryId,
            'category' => $category,
            'categories' => Category::query()
                ->when($type !== null, fn ($query) => $query->where('type', $type))
                ->orderBy('type')
                ->orderBy('name')
                ->get(),
            'summary' => $this->reportService->summary($filters),
            'periodLabel' => $this->periodLabel($dateFrom, $dateTo),
            'reportLabel' => $this->reportLabel($type),
            'categoryLabel' => $category?->name ?? 'Semua kategori',
            'generatedAt' => now(),
        ];
    }

    /**
     * Label periode yang dipilih.
     */
    private function periodLabel(?string $dateFrom, ?string $dateTo): string
    {
        if ($dateFrom === null && $dateTo === null) {
            return 'Semua periode';
        }

        if ($dateFrom !== null && $dateTo !== null) {
            return $this->formatDate($dateFrom).' s.d. '.$this->formatDate($dateTo);
        }

        return $dateFrom !== null
            ? 'Sejak '.$this->formatDate($dateFrom)
            : 'Sampai '.$this->formatDate($dateTo);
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
     * Format tanggal Indonesia untuk tampilan.
     */
    private function formatDate(string $date): string
    {
        return date('d-m-Y', strtotime($date));
    }

    /**
     * Nama file unduhan yang menyertakan periode laporan.
     */
    private function fileName(string $extension): string
    {
        $period = request()->query('date_from', 'awal').'-'.request()->query('date_to', 'akhir');
        $period = preg_replace('/[^0-9a-zA-Z-]+/', '', (string) $period);

        return 'laporan-keuangan-'.$period.'.'.$extension;
    }
}
