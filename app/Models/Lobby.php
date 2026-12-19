<?php

require_once __DIR__ . '/../Database.php';

class Lobby
{
    public const PLAYER_LIMITS = [2, 4, 5, 8];

    public static function all()
    {
        $db = Database::connect();

        return $db->query(
            "SELECT l.*, u.username,
                (SELECT COUNT(*) FROM members m WHERE m.lobby_id = l.id) AS player_count
             FROM lobbies l
             JOIN users u ON l.owner_id = u.id"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function create($title, $game, $owner, $max)
    {
        if ((!is_int($max) && !is_string($max))
            || !in_array((string) $max, array_map('strval', self::PLAYER_LIMITS), true)
        ) {
            throw new InvalidArgumentException(
                'Выберите допустимый лимит игроков: ' . implode(', ', self::PLAYER_LIMITS) . '.'
            );
        }

        $db = Database::connect();
        $db->beginTransaction();

        try {
            $q = $db->prepare("INSERT INTO lobbies (title, game, owner_id, max_players) VALUES (?, ?, ?, ?)");
            $q->execute([$title, $game, $owner, (int) $max]);
            $id = $db->lastInsertId();

            $q = $db->prepare("INSERT INTO members (lobby_id, user_id) VALUES (?, ?)");
            $q->execute([$id, $owner]);
            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    public static function join($lobby, $user)
    {
        $db = Database::connect();
        $db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
        $db->beginTransaction();

        try {
            $joined = self::joinInTransaction($db, $lobby, $user);
            $db->commit();
            return $joined;
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    public static function joinInTransaction(PDO $db, $lobby, $user): bool
    {
        // All joins lock the lobby row until the caller finishes its transaction.
        if (!$db->inTransaction()) {
            throw new LogicException('Joining a lobby requires an active transaction');
        }

        $q = $db->prepare("SELECT max_players FROM lobbies WHERE id = ? FOR UPDATE");
        $q->execute([$lobby]);
        $maxPlayers = $q->fetchColumn();
        if ($maxPlayers === false) {
            return false;
        }

        $q = $db->prepare("SELECT user_id FROM members WHERE lobby_id = ? FOR UPDATE");
        $q->execute([$lobby]);
        $memberIds = $q->fetchAll(PDO::FETCH_COLUMN);

        if (in_array((int) $user, array_map('intval', $memberIds), true)) {
            return true;
        }
        if (count($memberIds) >= $maxPlayers) {
            return false;
        }

        $q = $db->prepare("INSERT INTO members (lobby_id, user_id) VALUES (?, ?)");
        $q->execute([$lobby, $user]);

        return true;
    }

    public static function findOwner(int $id): ?int
    {
        $db = Database::connect();
        $q = $db->prepare("SELECT owner_id FROM lobbies WHERE id = ?");
        $q->execute([$id]);
        $owner = $q->fetchColumn();

        return $owner === false ? null : (int) $owner;
    }

    public static function deleteByOwner(int $id, int $owner): bool
    {
        $db = Database::connect();
        $q = $db->prepare("DELETE FROM lobbies WHERE id = ? AND owner_id = ?");
        $q->execute([$id, $owner]);

        return $q->rowCount() === 1;
    }

    public static function members($id)
    {
        $db = Database::connect();

        $q = $db->prepare(
            "SELECT users.id, users.username
             FROM members
             JOIN users ON members.user_id = users.id
             WHERE members.lobby_id = ?"
        );
        $q->execute([$id]);

        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function isMember($lobby, $user)
    {
        $db = Database::connect();

        $q = $db->prepare("SELECT id FROM members WHERE lobby_id = ? AND user_id = ?");
        $q->execute([$lobby, $user]);

        return $q->fetch() !== false;
    }
    
    public static function leave($lobby, $user)
    {
        $db = Database::connect();
        $q = $db->prepare("DELETE FROM members WHERE lobby_id = ? AND user_id = ?");
        $q->execute([$lobby, $user]);
    }
}
