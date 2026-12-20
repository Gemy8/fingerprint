<?php

namespace App\Imports\Support;

use Illuminate\Support\Facades\Log;

/**
 * Minimal cell reader for old Excel (BIFF) workbooks that are NOT wrapped in an
 * OLE2 container, which PhpSpreadsheet cannot open (its Xls reader always reads
 * through the OLE layer).
 *
 * It also accepts the older BIFF2-style cell records (0x0004 LABEL, 0x0003
 * NUMBER, 0x0002 INTEGER, 0x0001 BLANK) because some attendance devices write a
 * BIFF8 BOF header but then store every cell with the BIFF2 record ids.
 *
 * It only extracts cell values and returns null whenever it cannot make sense of
 * the file, so the caller shows a clear message instead of importing wrong data.
 */
class RawBiffRows
{
    private const MAX_ROWS = 50000;

    private const MAX_COLUMNS = 200;

    private const MAX_SHARED_STRINGS = 100000;

    private int $version = 0;

    /** @var array<int, array<int, mixed>> */
    private array $cells = [];

    /** @var array<int, string> */
    private array $sharedStrings = [];

    /** @var array<int, int> */
    private array $recordCounts = [];

    private int $cellRecords = 0;

    private int $maxRow = -1;

    private int $maxColumn = -1;

    private ?int $biff2LabelOffset = null;

    private int $biff2LabelWidth = 1;

    private ?int $formulaRow = null;

    private ?int $formulaColumn = null;

    /**
     * @return array<int, array<int, mixed>>|null
     */
    public static function read(string $path): ?array
    {
        $data = @file_get_contents($path);

        if (! is_string($data) || strlen($data) < 8) {
            Log::warning('RawBiffRows: file unreadable or too small', ['path' => $path]);

            return null;
        }

        $reader = new self();

        try {
            return $reader->parse($data);
        } catch (\Throwable $exception) {
            Log::warning('RawBiffRows: parse failed', [
                'path' => $path,
                'exception' => get_class($exception),
                'message' => $exception->getMessage(),
                'line' => $exception->getLine(),
            ]);

            return null;
        }
    }

    /**
     * @return array<int, array<int, mixed>>|null
     */
    private function parse(string $data): ?array
    {
        $totalLength = strlen($data);
        $offset = 0;
        $records = 0;
        $sawBof = false;

        while ($offset + 4 <= $totalLength) {
            $header = unpack('vtype/vlength', substr($data, $offset, 4));

            if (! is_array($header)) {
                break;
            }

            $type = (int) $header['type'];
            $length = (int) $header['length'];
            $offset += 4;

            if ($length < 0 || $offset + $length > $totalLength) {
                break;
            }

            $body = substr($data, $offset, $length);
            $offset += $length;
            $records++;
            $this->recordCounts[$type] = ($this->recordCounts[$type] ?? 0) + 1;

            if (! $sawBof) {
                if (! in_array($type, [0x0809, 0x0409, 0x0209, 0x0009], true)) {
                    Log::warning('RawBiffRows: first record is not a BOF record', ['type' => $type]);

                    return null;
                }

                $sawBof = true;

                if ($length >= 2) {
                    $version = unpack('v', substr($body, 0, 2));

                    if (is_array($version)) {
                        $this->version = (int) $version[1];
                    }
                }

                continue;
            }

            if ($type === 0x000A) {
                continue;
            }

            $this->readRecord($type, $body);
        }

        if (! $sawBof || $records < 2 || $this->maxRow < 0 || $this->maxColumn < 0) {
            $this->logFailure($records, 'no cells were parsed');

            return null;
        }

        if ($this->cellRecords === 0) {
            $this->logFailure($records, 'no cell records found');

            return null;
        }

        return $this->toRows();
    }

    private function logFailure(int $records, string $reason): void
    {
        arsort($this->recordCounts);
        $types = [];

        foreach (array_slice($this->recordCounts, 0, 10, true) as $type => $count) {
            $types['0x' . str_pad(dechex((int) $type), 4, '0', STR_PAD_LEFT)] = $count;
        }

        Log::warning('RawBiffRows: ' . $reason, [
            'bof_version' => '0x' . str_pad(dechex($this->version), 4, '0', STR_PAD_LEFT),
            'records' => $records,
            'cell_records' => $this->cellRecords,
            'max_row' => $this->maxRow,
            'max_column' => $this->maxColumn,
            'record_types' => $types,
        ]);
    }

    private function readRecord(int $type, string $body): void
    {
        switch ($type) {
            // ---- BIFF2-era cell records (some devices write these) ----------
            case 0x0004: // LABEL (BIFF2)
                $this->readBiff2Label($body);

                break;

            case 0x0003: // NUMBER (BIFF2)
                if (strlen($body) >= 15) {
                    $row = unpack('v', substr($body, 0, 2));
                    $column = unpack('v', substr($body, 2, 2));
                    $number = unpack('e', substr($body, 7, 8));

                    if (is_array($row) && is_array($column) && is_array($number)) {
                        $this->setCell((int) $row[1], (int) $column[1], (float) $number[1]);
                    }
                }

                break;

            case 0x0002: // INTEGER (BIFF2)
                if (strlen($body) >= 9) {
                    $row = unpack('v', substr($body, 0, 2));
                    $column = unpack('v', substr($body, 2, 2));
                    $number = unpack('v', substr($body, 7, 2));

                    if (is_array($row) && is_array($column) && is_array($number)) {
                        $value = (int) $number[1];

                        if ($value > 0x7FFF) {
                            $value -= 0x10000;
                        }

                        $this->setCell((int) $row[1], (int) $column[1], $value);
                    }
                }

                break;

            // ---- BIFF5 / BIFF8 cell records --------------------------------
            case 0x00FC: // SST
                foreach ($this->parseSharedStrings($body) as $index => $text) {
                    $this->sharedStrings[$index] = $text;
                }

                break;

            case 0x00FD: // LABELSST
                if (strlen($body) >= 10) {
                    $cell = unpack('vrow/vcol/vxf/Vindex', substr($body, 0, 10));

                    if (is_array($cell)) {
                        $index = (int) $cell['index'];
                        $text = $this->sharedStrings[$index] ?? null;

                        if ($text === null) {
                            return;
                        }

                        $this->setCell((int) $cell['row'], (int) $cell['col'], $text);
                    }
                }

                break;

            case 0x0204: // LABEL
            case 0x00D6: // RSTRING
                if (strlen($body) >= 8) {
                    $cell = unpack('vrow/vcol/vxf/vcch', substr($body, 0, 8));

                    if (is_array($cell)) {
                        $this->setCell(
                            (int) $cell['row'],
                            (int) $cell['col'],
                            $this->readLabelText($body, (int) $cell['cch'])
                        );
                    }
                }

                break;

            case 0x0203: // NUMBER
                if (strlen($body) >= 14) {
                    $cell = unpack('vrow/vcol/vxf', substr($body, 0, 6));
                    $number = unpack('e', substr($body, 6, 8));

                    if (is_array($cell) && is_array($number)) {
                        $this->setCell((int) $cell['row'], (int) $cell['col'], (float) $number[1]);
                    }
                }

                break;

            case 0x027E: // RK
                if (strlen($body) >= 10) {
                    $cell = unpack('vrow/vcol/vxf/Vrk', substr($body, 0, 10));

                    if (is_array($cell)) {
                        $this->setCell((int) $cell['row'], (int) $cell['col'], $this->decodeRk((int) $cell['rk']));
                    }
                }

                break;

            case 0x00BD: // MULRK
                if (strlen($body) >= 12) {
                    $row = unpack('v', substr($body, 0, 2));
                    $firstColumn = unpack('v', substr($body, 2, 2));

                    if (is_array($row) && is_array($firstColumn)) {
                        $rowIndex = (int) $row[1];
                        $columnIndex = (int) $firstColumn[1];
                        $pairs = intdiv(strlen($body) - 6, 6);

                        for ($pair = 0; $pair < $pairs; $pair++) {
                            $rk = unpack('V', substr($body, 6 + ($pair * 6) + 2, 4));

                            if (! is_array($rk)) {
                                continue;
                            }

                            $this->setCell($rowIndex, $columnIndex + $pair, $this->decodeRk((int) $rk[1]));
                        }
                    }
                }

                break;

            case 0x0006: // FORMULA
                if (strlen($body) >= 14) {
                    $cell = unpack('vrow/vcol/vxf', substr($body, 0, 6));

                    if (is_array($cell)) {
                        $rowIndex = (int) $cell['row'];
                        $columnIndex = (int) $cell['col'];
                        $result = substr($body, 6, 8);
                        $isSpecial = ord($result[6]) === 0xFF && ord($result[7]) === 0xFF;

                        if ($isSpecial) {
                            $kind = ord($result[0]);

                            if ($kind === 0x00) {
                                $this->formulaRow = $rowIndex;
                                $this->formulaColumn = $columnIndex;

                                break;
                            }

                            if ($kind === 0x01) {
                                $this->setCell($rowIndex, $columnIndex, ord($result[2]) === 0 ? 0 : 1);
                            }

                            break;
                        }

                        $number = unpack('e', $result);

                        if (is_array($number)) {
                            $this->setCell($rowIndex, $columnIndex, (float) $number[1]);
                        }
                    }
                }

                break;

            case 0x0207: // STRING (formula text result)
                if ($this->formulaRow !== null && $this->formulaColumn !== null && strlen($body) >= 3) {
                    $this->setCell($this->formulaRow, $this->formulaColumn, $this->readStringBody($body, 0));
                    $this->formulaRow = null;
                    $this->formulaColumn = null;
                }

                break;

            case 0x0205: // BOOLERR
                if (strlen($body) >= 8) {
                    $cell = unpack('vrow/vcol/vxf/Cvalue/CisError', substr($body, 0, 8));

                    if (is_array($cell) && (int) $cell['isError'] === 0) {
                        $this->setCell((int) $cell['row'], (int) $cell['col'], (int) $cell['value'] === 0 ? 0 : 1);
                    }
                }

                break;

            default:
                break;
        }
    }

    /**
     * BIFF2 LABEL: row(2) column(2) attributes(3) charCount(2) text(charCount bytes).
     * Falls back to the BIFF5 header layout when the BIFF2 one does not fit.
     */
    private function readBiff2Label(string $body): void
    {
        $totalLength = strlen($body);

        if ($totalLength < 8) {
            return;
        }

        $row = unpack('v', substr($body, 0, 2));
        $column = unpack('v', substr($body, 2, 2));

        if (! is_array($row) || ! is_array($column)) {
            return;
        }

        $rowIndex = (int) $row[1];
        $columnIndex = (int) $column[1];

        // Devices differ on this header. Verified layout for the ZKTeco-style
        // export: row(2) col(2) attributes(3) one-byte count, then the text.
        // The 2-byte variants are kept as fallbacks for other writers.
        $candidates = [];

        if ($this->biff2LabelOffset !== null) {
            $candidates[] = [$this->biff2LabelOffset, $this->biff2LabelWidth];
        }

        $candidates[] = [7, 1];
        $candidates[] = [7, 2];
        $candidates[] = [6, 2];
        $candidates[] = [8, 2];

        foreach ($candidates as $candidate) {
            [$offset, $width] = $candidate;

            if ($totalLength < $offset + $width) {
                continue;
            }

            if ($width === 1) {
                $count = ord($body[$offset]);
            } else {
                $unpacked = unpack('v', substr($body, $offset, 2));
                $count = is_array($unpacked) ? (int) $unpacked[1] : -1;
            }

            if ($count < 0 || $offset + $width + $count > $totalLength) {
                continue;
            }

            $text = $this->decodeByteString(substr($body, $offset + $width, $count));

            if (! $this->looksLikeText($text)) {
                continue;
            }

            if ($this->biff2LabelOffset === null && $text !== '') {
                $this->biff2LabelOffset = $offset;
                $this->biff2LabelWidth = $width;
            }

            $this->setCell($rowIndex, $columnIndex, $text);

            return;
        }
    }

    private function looksLikeText(string $text): bool
    {
        if ($text === '') {
            return true;
        }

        return preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $text) !== 1;
    }

    private function readLabelText(string $body, int $charCount): string
    {
        if ($charCount <= 0) {
            return '';
        }

        if ($this->version >= 0x0600) {
            return $this->readStringBody($body, 8);
        }

        if (strlen($body) < 8 + $charCount) {
            return '';
        }

        return $this->decodeByteString(substr($body, 8, $charCount));
    }

    private function readStringBody(string $body, int $offset): string
    {
        $totalLength = strlen($body);

        if ($offset + 3 > $totalLength) {
            return '';
        }

        $charCount = unpack('v', substr($body, $offset, 2));

        if (! is_array($charCount)) {
            return '';
        }

        $count = (int) $charCount[1];
        $flags = ord($body[$offset + 2]);
        $position = $offset + 3;

        if ($count <= 0) {
            return '';
        }

        if (($flags & 0x08) === 0x08) {
            $position += 2;
        }

        if (($flags & 0x04) === 0x04) {
            $position += 4;
        }

        $byteLength = ($flags & 0x01) === 0x01 ? $count * 2 : $count;

        if ($position + $byteLength > $totalLength) {
            return '';
        }

        $raw = substr($body, $position, $byteLength);

        if (($flags & 0x01) === 0x01) {
            return (string) mb_convert_encoding($raw, 'UTF-8', 'UTF-16LE');
        }

        return $this->decodeByteString($raw);
    }

    /**
     * @return array<int, string>
     */
    private function parseSharedStrings(string $body): array
    {
        $totalLength = strlen($body);

        if ($totalLength < 8) {
            return [];
        }

        $unique = unpack('V', substr($body, 4, 4));

        if (! is_array($unique)) {
            return [];
        }

        $count = min((int) $unique[1], self::MAX_SHARED_STRINGS);
        $position = 8;
        $strings = [];

        for ($index = 0; $index < $count; $index++) {
            if ($position + 3 > $totalLength) {
                break;
            }

            $charCount = unpack('v', substr($body, $position, 2));

            if (! is_array($charCount)) {
                break;
            }

            $length = (int) $charCount[1];
            $flags = ord($body[$position + 2]);
            $position += 3;
            $richRuns = 0;
            $extendedSize = 0;

            if (($flags & 0x08) === 0x08) {
                if ($position + 2 > $totalLength) {
                    break;
                }

                $runs = unpack('v', substr($body, $position, 2));
                $richRuns = is_array($runs) ? (int) $runs[1] : 0;
                $position += 2;
            }

            if (($flags & 0x04) === 0x04) {
                if ($position + 4 > $totalLength) {
                    break;
                }

                $extended = unpack('V', substr($body, $position, 4));
                $extendedSize = is_array($extended) ? (int) $extended[1] : 0;
                $position += 4;
            }

            $byteLength = ($flags & 0x01) === 0x01 ? $length * 2 : $length;

            if ($position + $byteLength > $totalLength) {
                break;
            }

            $raw = substr($body, $position, $byteLength);
            $position += $byteLength;
            $position += $richRuns * 4;
            $position += $extendedSize;

            $strings[$index] = ($flags & 0x01) === 0x01
                ? (string) mb_convert_encoding($raw, 'UTF-8', 'UTF-16LE')
                : $this->decodeByteString($raw);
        }

        return $strings;
    }

    private function decodeByteString(string $text): string
    {
        if ($text === '') {
            return '';
        }

        if (mb_check_encoding($text, 'UTF-8')) {
            return $text;
        }

        return (string) mb_convert_encoding($text, 'UTF-8', 'Windows-1256');
    }

    private function decodeRk(int $rk): float
    {
        if (($rk & 0x02) === 0x02) {
            $value = $rk >> 2;

            if (($value & 0x20000000) !== 0) {
                $value -= 0x40000000;
            }

            $number = (float) $value;
        } else {
            $bytes = pack('V', 0) . pack('V', $rk & 0xFFFFFFFC);
            $double = unpack('e', $bytes);
            $number = is_array($double) ? (float) $double[1] : 0.0;
        }

        if (($rk & 0x01) === 0x01) {
            $number /= 100;
        }

        return $number;
    }

    private function setCell(int $row, int $column, mixed $value): void
    {
        if ($row < 0 || $column < 0 || $row > self::MAX_ROWS || $column > self::MAX_COLUMNS) {
            return;
        }

        $this->cellRecords++;

        if ($value === null || $value === '') {
            return;
        }

        $this->cells[$row][$column] = $value;

        if ($row > $this->maxRow) {
            $this->maxRow = $row;
        }

        if ($column > $this->maxColumn) {
            $this->maxColumn = $column;
        }
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    private function toRows(): array
    {
        $rows = [];

        for ($row = 0; $row <= $this->maxRow; $row++) {
            $cells = [];

            for ($column = 0; $column <= $this->maxColumn; $column++) {
                $cells[$column] = $this->cells[$row][$column] ?? null;
            }

            $rows[] = $cells;
        }

        return $rows;
    }
}
