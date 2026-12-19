<?php

require_once __DIR__ . '/../Models/Lobby.php';
require_once __DIR__ . '/../Models/User.php';

class LobbyController
{
    public function index()
    {
        $lobbies = Lobby::all();
        require __DIR__ . '/../Views/lobbies.php';
    }

    public function create()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                Lobby::create(
                    $_POST['title'] ?? '',
                    $_POST['game'] ?? '',
                    $_SESSION['user']['id'],
                    $_POST['max_players'] ?? null
                );

                header('Location: /?page=lobbies');
                exit;
            } catch (InvalidArgumentException $e) {
                http_response_code(422);
                $error = $e->getMessage();
            }
        }

        $playerLimits = Lobby::PLAYER_LIMITS;
        require __DIR__ . '/../Views/create.php';
    }

    public function show()
    {
        $id = (int) ($_GET['id'] ?? 0);
        $owner = Lobby::findOwner($id);
        if ($owner === null) {
            header('Location: /?page=lobbies');
            exit;
        }

        $isOwner = $owner === (int) $_SESSION['user']['id'];
        if ($isOwner) {
            $deleteToken = $_SESSION['delete_lobby_token'] ??= bin2hex(random_bytes(32));
        }
        $members = Lobby::members($id);
        $isMember = Lobby::isMember($id, $_SESSION['user']['id']);
        $users = User::allExcept($_SESSION['user']['id']);

        require __DIR__ . '/../Views/lobby.php';
    }

    public function join()
    {
        Lobby::join($_POST['lobby_id'], $_SESSION['user']['id']);

        header('Location: /?page=lobbies');
        exit;
    }
    
    public function leave()
    {
        Lobby::leave($_POST['lobby_id'], $_SESSION['user']['id']);
        header('Location: /?page=lobbies');
        exit;
    }

    public function delete()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Allow: POST');
            http_response_code(405);
            return;
        }

        $token = $_POST['token'] ?? null;
        if (!is_string($token) || !isset($_SESSION['delete_lobby_token'])
            || !hash_equals($_SESSION['delete_lobby_token'], $token)
        ) {
            http_response_code(403);
            echo 'Запрос на удаление отклонён';
            return;
        }

        $id = filter_var($_POST['lobby_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            http_response_code(400);
            echo 'Некорректный номер лобби';
            return;
        }

        if (!Lobby::deleteByOwner($id, (int) $_SESSION['user']['id'])) {
            http_response_code(403);
            echo 'Лобби уже удалено или у вас нет прав на удаление';
            return;
        }

        header('Location: /?page=lobbies', true, 303);
    }
}
