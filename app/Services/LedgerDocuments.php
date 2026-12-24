<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Mpdf\Mpdf;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

class LedgerDocuments
{
    // Ledger labels and customer input are literals, including values beginning with "=".
    private function row(array $values): Row
    {
        return new Row(array_map(fn ($v) => new StringCell((string) $v, null), array_values($values)));
    }

    public function make(LedgerReports $book, array $report, string $format)
    {
        $t = $book->tenant;
        $a = $report['account'];
        $receipt = $report['receipt'];
        $heading = [$t->name.' · '.$t->currency, implode(' · ', array_filter([$t->address, $t->city, $t->phone, $t->contact_email])), $report['title'].' · '.$report['period']];
        if ($a) {
            $heading[] = implode(' · ', array_filter([$a->name, $a->company, $a->phone, $a->address]));
        }
        if ($receipt) {
            $heading[] = 'Payment '.Ledger::amount(-$receipt->delta).' · '.($receipt->reversal()->exists() ? 'REVERSED' : 'Recorded').' · '.($receipt->reference ?? '');
        }
        $footer = [];
        foreach ($report['meta'] + $report['totals'] as $key => $n) {
            $footer[] = ($report['cols'][$key] ?? $key).' '.Ledger::amount($n);
        }
        $rows = (clone $report['q'])->lazy(250);
        if ($format === 'xlsx') {
            $path = tempnam(sys_get_temp_dir(), 'khata');
            try {
                $writer = new Writer;
                $writer->openToFile($path);
                foreach ($heading as $line) {
                    $writer->addRow($this->row([$line]));
                }
                $writer->addRow($this->row(array_values($report['cols'])));
                foreach ($rows as $row) {
                    $writer->addRow($this->row($book->cells($row, $report)));
                }
                $writer->addRow($this->row($footer));
                $writer->close();

                return response()->download($path, 'khata-'.$report['view'].'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->deleteFileAfterSend();
            } catch (\Throwable $e) {
                if (is_file($path)) {
                    unlink($path);
                }
                throw $e;
            }
        }
        $logo = null;
        if ($t->logo && Storage::disk('local')->exists($t->logo->path)) {
            $img = imagecreatefromstring(Storage::disk('local')->get($t->logo->path));
            if ($img) {
                ob_start();
                imagepng($img);
                $logo = 'data:image/png;base64,'.base64_encode(ob_get_clean());
            }
        }
        if ($format === 'print') {
            return response()->view('digital.print', compact('book', 'report', 'heading', 'rows', 'footer', 'logo'));
        }
        $pdf = new Mpdf(['format' => 'A4-L', 'tempDir' => storage_path('framework/cache/khata-pdf'), 'default_font' => 'dejavusans', 'autoScriptToLang' => true, 'autoLangToFont' => true]);
        $pdf->SetFooter('Digital Khata · {PAGENO} / {nbpg}');
        $pdf->WriteHTML('<style>body{font-size:10pt}table{border-collapse:collapse;width:100%}th{background:#105748;color:white}td,th{padding:6px;border:1px solid #d5e2de;font-size:8pt;text-align:left}</style>'.($logo ? '<img width="68" src="'.$logo.'">' : '').'<h2>'.e($heading[0]).'</h2>'.implode('<br>', array_map('e', array_slice($heading, 1))).'<br><br>');
        $header = '<table><thead><tr><th>'.implode('</th><th>', array_map('e', $report['cols'])).'</th></tr></thead><tbody>';
        foreach ($rows->chunk(80) as $batch) {
            $html = $header;
            foreach ($batch as $row) {
                $html .= '<tr><td>'.implode('</td><td>', array_map('e', $book->cells($row, $report))).'</td></tr>';
            }
            $pdf->WriteHTML($html.'</tbody></table>');
        }
        $pdf->WriteHTML('<h3>'.e(implode(' · ', $footer)).'</h3>');

        return response($pdf->OutputBinaryData(), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="khata-'.$report['view'].'.pdf"']);
    }
}
