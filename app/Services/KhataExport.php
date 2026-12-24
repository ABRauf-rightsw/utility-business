<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\InvoicePayment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KhataExport
{
    public function download(Builder $query, string $view, bool $sample): StreamedResponse
    {
        $collections = $view === 'collections';
        // Materialize the global tenant predicates before the streaming callback outlives BusinessAccess.
        $rows = (clone $query)->reorder()->toBase();
        if ($collections) {
            $rows->join('invoices as bill', fn ($j) => $j->on('invoice_payments.tenant_id', '=', 'bill.tenant_id')->on('invoice_payments.invoice_id', '=', 'bill.id'))
                ->select(['invoice_payments.id as row_id', 'bill.number', 'bill.customer', 'bill.customer_phone', 'bill.currency', 'invoice_payments.received_on', 'invoice_payments.method', 'invoice_payments.amount_minor']);
        } else {
            $rows->select(['invoices.id as row_id', 'number', 'customer', 'customer_phone', 'currency', 'issued_on', 'total_minor', 'balance_minor', 'due_on']);
        }
        $key = $collections ? 'invoice_payments.id' : 'invoices.id';
        $name = ($sample ? 'practice-' : '').'khata-'.$view.'-'.now('Asia/Karachi')->toDateString().'.csv';

        return response()->streamDownload(function () use ($rows, $collections, $key) {
            $out = fopen('php://output', 'wb');
            fwrite($out, "\xEF\xBB\xBF");
            $fields = ['Invoice', 'Customer', 'Phone', 'Currency'];
            fputcsv($out, array_merge($fields, $collections ? ['Received date', 'Method', 'Received'] : ['Issued date', 'Invoice total', 'Balance', 'Due date']), ',', '"', '');
            DB::transaction(function () use ($rows, $collections, $key, $out) {
                foreach ($rows->lazyById(500, $key, 'row_id') as $row) {
                    $common = [$this->text($row->number), $this->text($row->customer), $this->text($row->customer_phone), $row->currency];
                    $values = $collections ? [$row->received_on, InvoicePayment::METHODS[$row->method], $this->decimal($row->amount_minor)] : [$row->issued_on, $this->decimal($row->total_minor), $row->balance_minor === null ? 'Unclassified' : $this->decimal($row->balance_minor), $row->due_on];
                    fputcsv($out, array_merge($common, $values), ',', '"', '');
                }
            });
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function decimal(int $value): string
    {
        return str_replace(',', '', Invoice::amount($value));
    }

    private function text(?string $value): string
    {
        $value = trim(str_replace(["\r", "\n", "\t"], ' ', $value ?? ''));

        return preg_match('/^[\p{Z}\p{C}]*[=+@-]/u', $value) ? "'".$value : $value;
    }
}
