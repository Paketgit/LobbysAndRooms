<?php require __DIR__ . '/header.php'; ?>

<h1>Создание лобби</h1>

<?php if (isset($error)): ?>
    <p class="error"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>

<form method="post">
    <label>Название</label>
    <input name="title" required>

    <label>Игра</label>
    <input name="game" required>

    <label>Максимум игроков</label>
    <select name="max_players">
        <?php foreach ($playerLimits as $limit): ?>
            <option<?= $limit === 4 ? ' selected' : '' ?>><?= $limit ?></option>
        <?php endforeach; ?>
    </select>

    <button>Создать</button>
</form>

<a href="/?page=lobbies">Назад</a>

<?php require __DIR__ . '/footer.php'; ?>
