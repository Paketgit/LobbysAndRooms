<?php

require_once __DIR__ . '/../Database.php';
require_once __DIR__ . '/Lobby.php';

class Invitation
{
    public static function send($lobby, $sender, $receiver)
    {
        if (!Lobby::isMember($lobby, $sender)) {
            return;
        }

        $db = Database::connect();

        $q = $db->prepare("INSERT INTO invitations (lobby_id, sender_id, receiver_id) VALUES (?, ?, ?)");
        $q->execute([$lobby, $sender, $receiver]);
    }

    public static function incoming($user)
    {
        $db = Database::connect();

        $q = $db->prepare(
            "SELECT i.*, l.title, u.username AS sender
             FROM invitations i
             JOIN lobbies l ON i.lobby_id = l.id
             JOIN users u ON i.sender_id = u.id
             WHERE i.receiver_id = ?
             ORDER BY i.id DESC"
        );
        $q->execute([$user]);

        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function accept($id, $user): bool
    {
        $db = Database::connect();
        $db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
        $db->beginTransaction();

        try {
            $q = $db->prepare(
                "SELECT lobby_id FROM invitations
                 WHERE id = ? AND receiver_id = ? AND status = 'pending'"
            );
            $q->execute([$id, $user]);
            $lobby = $q->fetchColumn();

            if ($lobby === false || !Lobby::joinInTransaction($db, $lobby, $user)) {
                $db->rollBack();
                return false;
            }

            $q = $db->prepare(
                "UPDATE invitations SET status = 'accepted'
                 WHERE id = ? AND receiver_id = ? AND status = 'pending'"
            );
            $q->execute([$id, $user]);
            if ($q->rowCount() !== 1) {
                $db->rollBack();
                return false;
            }
            $db->commit();
            return true;
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    public static function decline($id, $user)
    {
        $db = Database::connect();

        $q = $db->prepare(
            "UPDATE invitations SET status = 'declined'
             WHERE id = ? AND receiver_id = ? AND status = 'pending'"
        );
        $q->execute([$id, $user]);
    }
}
