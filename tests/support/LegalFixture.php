<?php
declare(strict_types=1);

use App\Services\Auth\AuthService;
use App\Services\Member\LegalDocuments;
use App\Services\Member\MemberAudit;

/**
 * LS-91 T9: member sign-in and sending a listing need a published privacy notice and terms. Tests of those flows publish test documents
 * (made-up text, test database only) and switch the legal pages on.
 */
final class LegalFixture
{
    /** @return list<int> the ids of the documents now published */
    public static function publish(PDO $db, array $types = ['privacy', 'buyer_terms']): array
    {
        global $config;
        $config['legal_pages']['enabled'] = true;
        $admin = (int)$db->query("SELECT id FROM users WHERE role = 'admin' AND is_active = 1 ORDER BY id LIMIT 1")->fetchColumn();
        if ($admin === 0) {
            $admin = (int)(new AuthService())->createUser('legal-' . bin2hex(random_bytes(4)) . '@example.test', 'Legal', bin2hex(random_bytes(12)) . 'Aa9', 'admin')['user_id'];
        }
        $documents = new LegalDocuments($db, new MemberAudit($db));
        $ids = [];
        foreach ($types as $type) {
            $id = $documents->createDraft($type, 't-' . bin2hex(random_bytes(4)), "Test $type", 'Test text for automated checks only.');
            $documents->publish($id, $admin);
            $ids[] = $id;
        }
        return $ids;
    }

    public static function accept(PDO $db, int $memberId): void
    {
        $documents = new LegalDocuments($db, new MemberAudit($db));
        foreach ($documents->published() as $d) {
            $documents->accept($memberId, (int)$d['id']);
        }
    }
}
