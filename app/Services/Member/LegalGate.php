<?php
declare(strict_types=1);

namespace App\Services\Member;

use PDO;
use Throwable;

/**
 * LS-91 T9: nobody becomes a member and no listing is sent for review unless the privacy notice and the terms can be read and are accepted.
 * "Can be read" means published at /admin/legal-documents AND the public pages switched on (LEGAL_PAGES_ENABLED). Sellers also accept
 * the seller terms when the owner has published them. A database that cannot answer counts as closed.
 */
final class LegalGate
{
    /** a visitor accepts these when signing in */
    public const MEMBER_TYPES = ['privacy', 'buyer_terms'];
    /** accepted too before a listing is sent, once published */
    public const SELLER_EXTRA = 'seller_terms';

    private bool $pagesEnabled;

    public function __construct(private PDO $db, ?bool $pagesEnabled = null)
    {
        global $config;
        $this->pagesEnabled = $pagesEnabled ?? !empty($config['legal_pages']['enabled']);
    }

    /** @return list<string> what is missing before members can be taken: 'LEGAL_PAGES_OFF' and the unpublished document types; empty when open */
    public function missing(): array
    {
        $missing = $this->pagesEnabled ? [] : ['LEGAL_PAGES_OFF'];
        $published = $this->published();
        foreach (self::MEMBER_TYPES as $type) {
            if (!isset($published[$type])) { $missing[] = $type; }
        }
        return $missing;
    }

    public function open(): bool
    {
        return $this->missing() === [];
    }

    /** @return list<int> ids of the current documents a visitor is asked to accept at sign-in */
    public function memberDocumentIds(): array
    {
        return array_values(array_intersect_key($this->published(), array_flip(self::MEMBER_TYPES)));
    }

    /** @return ?string null when the member may send a listing for review, else LEGAL_NOT_PUBLISHED or LEGAL_NOT_ACCEPTED */
    public function sellerProblem(int $memberId): ?string
    {
        if (!$this->open()) { return 'LEGAL_NOT_PUBLISHED'; }
        $needed = self::MEMBER_TYPES;
        if (isset($this->published()[self::SELLER_EXTRA])) { $needed[] = self::SELLER_EXTRA; }
        $documents = new LegalDocuments($this->db, new MemberAudit($this->db));
        foreach ($needed as $type) {
            if (!$documents->hasAccepted($memberId, $type)) { return 'LEGAL_NOT_ACCEPTED'; }
        }
        return null;
    }

    /** @return array<string,int> published document id per type */
    private function published(): array
    {
        try {
            $out = [];
            foreach ((new LegalDocuments($this->db, new MemberAudit($this->db)))->published() as $d) { $out[(string)$d['doc_type']] = (int)$d['id']; }
            return $out;
        } catch (Throwable $e) {
            error_log('LEGAL_GATE_UNAVAILABLE ' . get_class($e));
            return [];
        }
    }
}
