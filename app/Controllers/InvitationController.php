<?php

require_once __DIR__ . '/../Models/Invitation.php';

class InvitationController
{
    public function index()
    {
        $invitations = Invitation::incoming($_SESSION['user']['id']);
        $error = $_SESSION['invitation_error'] ?? null;
        unset($_SESSION['invitation_error']);
        require __DIR__ . '/../Views/invitations.php';
    }

    public function send()
    {
        Invitation::send(
            $_POST['lobby_id'],
            $_SESSION['user']['id'],
            $_POST['receiver_id']
        );

        header('Location: /?page=lobby&id=' . $_POST['lobby_id']);
        exit;
    }

    public function accept()
    {
        if (!Invitation::accept($_POST['invitation_id'] ?? null, $_SESSION['user']['id'])) {
            $_SESSION['invitation_error'] = 'Не удалось принять приглашение. Проверьте его статус и наличие мест в лобби.';
        }

        header('Location: /?page=invitations');
        exit;
    }

    public function decline()
    {
        Invitation::decline($_POST['invitation_id'], $_SESSION['user']['id']);

        header('Location: /?page=invitations');
        exit;
    }
}
