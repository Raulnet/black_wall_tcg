<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\DeckImport;

/**
 * One reason a list is refused, with the line that carries it — cyberpunk E4/3.2. `$lineNumber` is 0 when the issue is
 * the list's and not a line's (no title).
 */
final readonly class CyberpunkDeckImportIssue
{
    public function __construct(
        public int $lineNumber,
        public string $text,
        public CyberpunkDeckImportIssueReason $reason,
        public string $detail = '',
    ) {
    }

    public function message(): string
    {
        $where = 0 === $this->lineNumber
            ? 'list'
            : sprintf('line %d (« %s »)', $this->lineNumber, $this->text);

        return sprintf('%s: %s%s', $where, $this->reason->message(), '' === $this->detail ? '' : ' — '.$this->detail);
    }

    /** @return array{line: int, text: string, reason: string, detail: string} */
    public function toArray(): array
    {
        return [
            'line' => $this->lineNumber,
            'text' => $this->text,
            'reason' => $this->reason->value,
            'detail' => $this->detail,
        ];
    }
}
