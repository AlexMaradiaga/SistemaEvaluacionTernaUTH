<?php

namespace App\Services;

use App\Models\Expedient;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Carbon;
use RuntimeException;
use ZipArchive;

class InstitutionalDocuments
{
    private const WORD = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    private const EXCEL = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    public function make(Expedient $record, string $role, string $format): array
    {
        $record->loadMissing('professional', 'technical', 'jury');
        $rubric = Rubrics::all()[$role];
        $code = $format === 'xlsx' ? $rubric['code'] : ($role === 'professional' ? 'REG-GAC-057' : 'REG-GAC-058');
        $filename = $code.'-expediente-'.$record->id.'.'.$format;
        $part = $format === 'docx' ? 'word/document.xml' : 'xl/worksheets/sheet1.xml';
        $path = tempnam(sys_get_temp_dir(), 'uth-');
        $archive = new ZipArchive;
        try {
            if (! copy(resource_path('templates/'.$code.'.'.$format), $path) || $archive->open($path) !== true) {
                throw new RuntimeException('No fue posible abrir la plantilla institucional.');
            }
            try {
                $xml = new DOMDocument;
                if (! $xml->loadXML($archive->getFromName($part), LIBXML_NONET)) {
                    throw new RuntimeException('La plantilla institucional no es válida.');
                }
                if ($format === 'docx') {
                    $this->populateWord($xml, $record, $role);
                } else {
                    $this->populateExcel($xml, $record, $role, $rubric);
                }
                $modifiedAt = $archive->statName($part)['mtime'];
                if (! $archive->addFromString($part, $xml->saveXML()) || ! $archive->setMtimeName($part, $modifiedAt)) {
                    throw new RuntimeException('No fue posible modificar la plantilla.');
                }
            } finally {
                $closed = $archive->close();
            }
            if (! $closed || ($bytes = file_get_contents($path)) === false) {
                throw new RuntimeException('No fue posible generar el documento.');
            }

            return [$filename, $bytes];
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    private function populateWord(DOMDocument $xml, Expedient $record, string $role): void
    {
        $query = new DOMXPath($xml);
        $query->registerNamespace('w', self::WORD);
        $start = $query->query('//w:p[w:r/w:t="{{session_start}}"]')->item(0);
        $end = $query->query('//w:p[w:r/w:t="{{session_end}}"]')->item(0);
        $body = $start->parentNode;
        $block = [];
        for ($current = $start->nextSibling; $current !== $end;) {
            $next = $current->nextSibling;
            if ($current instanceof DOMElement) {
                $block[] = $current;
            }
            $body->removeChild($current);
            $current = $next;
        }
        $body->removeChild($start);

        $merge = [
            '{{advisor}}' => $record->$role->name, '{{student}}' => $record->student,
            '{{career}}' => $record->career, '{{account}}' => $record->account, '{{topic}}' => $record->topic,
        ];
        foreach ($query->query('//w:body/w:p/w:r/w:t') as $text) {
            $this->wordText($xml, $text, strtr($text->textContent, $merge));
        }

        $sessions = $record->sessions()->where('role', $role)->orderBy('held_on')->orderBy('starts_at')->orderBy('id')->get();
        abort_if($sessions->isEmpty(), 409, 'Registra al menos una sesión de asesoría.');
        foreach ($sessions as $session) {
            $fields = [
                '{{date}}' => $session->held_on->format('d/m/Y'),
                '{{start}}' => $session->starts_at,
                '{{end}}' => $session->ends_at,
                '{{review}}' => $session->review,
                '{{observations}}' => $session->observations ?? '',
            ];
            foreach ($block as $paragraph) {
                $clone = $paragraph->cloneNode(true);
                $body->insertBefore($clone, $end);
                foreach ($query->query('w:r/w:t', $clone) as $text) {
                    $this->wordText($xml, $text, strtr($text->textContent, $fields));
                }
            }
        }
        $body->removeChild($end);
    }

    private function wordText(DOMDocument $document, DOMElement $node, string $value): void
    {
        $lines = preg_split('/\R/u', $this->xmlText($value));
        $node->textContent = array_shift($lines);
        $run = $node->parentNode;
        $after = $node->nextSibling;
        foreach ($lines as $line) {
            $run->insertBefore($document->createElementNS(self::WORD, 'w:br'), $after);
            $text = $document->createElementNS(self::WORD, 'w:t');
            $text->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:space', 'preserve');
            $text->textContent = $line;
            $run->insertBefore($text, $after);
        }
    }

    private function populateExcel(DOMDocument $xml, Expedient $record, string $role, array $rubric): void
    {
        $evaluation = $record->evaluations()->where('role', $role)->whereNotNull('finalized_at')->first();
        abort_unless($evaluation, 409, 'Finaliza la evaluación para descargar el archivo.');
        $fields = ['B7' => $record->student, $rubric['city_cell'] => $record->city];
        $date = $evaluation->finalized_at;
        $total = $evaluation->subtotal;
        if ($role === 'jury') {
            $totals = $record->evaluations()->whereIn('role', ['professional', 'technical'])->whereNotNull('finalized_at')->pluck('subtotal', 'role');
            $fields += [
                'E11' => $record->professional->name, 'E13' => $record->technical->name, 'E15' => $record->jury->name,
                'G23' => (int) $totals['professional'], 'G24' => (int) $totals['technical'],
            ];
            $total += $fields['G23'] + $fields['G24'];
            $date = $record->defense_date;
        } else {
            $fields += ['C9' => $record->career, 'G9' => $record->account, 'B11' => $record->$role->name];
        }
        $fields[$rubric['date_cell']] = (int) Carbon::parse('1899-12-30', 'UTC')->diffInDays(Carbon::parse($date->toDateString(), 'UTC'));
        foreach ($rubric['criteria'] as $index => $criterion) {
            $fields[$criterion['cell']] = $evaluation->scores[$index];
        }

        $query = new DOMXPath($xml);
        $query->registerNamespace('s', self::EXCEL);
        $fields[$rubric['total_cell']] = (int) $total;
        foreach ($fields as $address => $value) {
            $cell = $query->query('//s:c[@r="'.$address.'"]')->item(0);
            if (! $cell instanceof DOMElement) {
                throw new RuntimeException('La plantilla no contiene la celda '.$address.'.');
            }
            foreach ($query->query('s:v|s:is', $cell) as $child) {
                $cell->removeChild($child);
            }
            if (is_int($value)) {
                $cell->removeAttribute('t');
                $child = $xml->createElementNS(self::EXCEL, 'v');
                $child->textContent = (string) $value;
            } else {
                $cell->setAttribute('t', 'inlineStr');
                $child = $xml->createElementNS(self::EXCEL, 'is');
                $text = $xml->createElementNS(self::EXCEL, 't');
                $text->textContent = $this->xmlText($value);
                $child->appendChild($text);
            }
            $cell->appendChild($child);
        }
    }

    private function xmlText(string $value): string
    {
        return preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $value);
    }
}
